<?php

namespace Tests\Feature\Admin;

use App\Actions\Inventory\AdjustStockAction;
use App\Enums\StockMovementType;
use App\Exceptions\InsufficientStockException;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InventoryManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
        $this->admin = User::factory()->admin()->create();
        $this->admin->assignRole('Super Admin');
    }

    public function test_stock_in_stock_out_and_adjustment_record_immutable_ledger(): void
    {
        $product = Product::factory()->create(['stock_quantity' => 0]);

        // Stock In +30
        $this->actingAs($this->admin, 'admin')
            ->post(route('admin.inventory.adjust'), [
                'product_id' => $product->id,
                'type' => StockMovementType::StockIn->value,
                'quantity' => 30,
                'unit_cost' => 500,
                'reason' => 'Supplier PO #1001',
            ])
            ->assertRedirect(route('admin.inventory.index'));

        $this->assertSame(30, $product->fresh()->stock_quantity);

        // Stock Out -8
        $this->actingAs($this->admin, 'admin')
            ->post(route('admin.inventory.adjust'), [
                'product_id' => $product->id,
                'type' => StockMovementType::StockOut->value,
                'quantity' => 8,
                'reason' => 'Showroom dispatch',
            ])
            ->assertRedirect(route('admin.inventory.index'));

        $this->assertSame(22, $product->fresh()->stock_quantity);

        // Manual exact target adjustment -> 18
        $this->actingAs($this->admin, 'admin')
            ->post(route('admin.inventory.adjust'), [
                'product_id' => $product->id,
                'type' => StockMovementType::Adjustment->value,
                'quantity' => 18,
                'is_absolute_target' => 1,
                'reason' => 'Cycle count reconciliation',
            ])
            ->assertRedirect(route('admin.inventory.index'));

        $this->assertSame(18, $product->fresh()->stock_quantity);
        $this->assertDatabaseCount('stock_movements', 3);
        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $product->id,
            'type' => StockMovementType::Adjustment->value,
            'quantity_before' => 22,
            'quantity_after' => 18,
            'quantity_change' => -4,
            'created_by' => $this->admin->id,
        ]);
    }

    public function test_negative_stock_is_prevented_unless_backorder_is_explicitly_enabled(): void
    {
        $product = Product::factory()->create([
            'stock_quantity' => 5,
            'allow_backorder' => false,
        ]);

        // HTTP attempt to deduct 10 when only 5 available
        $this->actingAs($this->admin, 'admin')
            ->post(route('admin.inventory.adjust'), [
                'product_id' => $product->id,
                'type' => StockMovementType::Damage->value,
                'quantity' => 10,
                'reason' => 'Water damage',
            ])
            ->assertSessionHasErrors('quantity');

        $this->assertSame(5, $product->fresh()->stock_quantity);
        $this->assertDatabaseCount('stock_movements', 0);

        // Direct action throws InsufficientStockException
        $action = app(AdjustStockAction::class);
        $this->expectException(InsufficientStockException::class);
        $action->execute($product, StockMovementType::StockOut, 6, actor: $this->admin, reason: 'Over-deduct');
    }

    public function test_variant_stock_movements_sync_parent_product_total_and_lock_atomically(): void
    {
        $product = Product::factory()->variable()->create(['stock_quantity' => 0]);
        $v1 = ProductVariant::factory()->for($product)->create(['stock_quantity' => 0]);
        $v2 = ProductVariant::factory()->for($product)->create(['stock_quantity' => 0]);

        $action = app(AdjustStockAction::class);

        $action->execute($product, StockMovementType::StockIn, 20, variant: $v1, actor: $this->admin, reason: 'Batch 1');
        $action->execute($product, StockMovementType::StockIn, 15, variant: $v2, actor: $this->admin, reason: 'Batch 1');

        // Simulate rapid sequential deductions under row lock
        for ($i = 0; $i < 5; $i++) {
            $action->execute($product, StockMovementType::StockOut, 2, variant: $v1, actor: $this->admin, reason: "Deduct #{$i}");
        }

        $this->assertSame(10, $v1->fresh()->stock_quantity);
        $this->assertSame(15, $v2->fresh()->stock_quantity);
        $this->assertSame(25, $product->fresh()->stock_quantity);
        $this->assertDatabaseCount('stock_movements', 7);
    }

    public function test_inventory_pages_and_csv_export_work_with_permissions(): void
    {
        Product::factory()->create(['name' => 'Export Polo', 'sku' => 'POLO-EXP-1', 'stock_quantity' => 10]);

        $this->actingAs($this->admin, 'admin')
            ->get(route('admin.inventory.index'))
            ->assertOk()
            ->assertSee('Export Polo');

        $this->actingAs($this->admin, 'admin')
            ->get(route('admin.inventory.movements'))
            ->assertOk();

        $this->actingAs($this->admin, 'admin')
            ->get(route('admin.inventory.export'))
            ->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8');

        $viewer = User::factory()->admin()->create();
        $viewer->assignRole('Finance & Reports Viewer'); // has inventory.view, NOT inventory.adjust/manage

        $this->actingAs($viewer, 'admin')
            ->get(route('admin.inventory.export'))
            ->assertForbidden();
    }

    public function test_variant_level_low_stock_out_of_stock_filters_and_valuation_are_accurate(): void
    {
        $variable = Product::factory()->variable()->create([
            'name' => 'Oxford Shirt',
            'stock_quantity' => 23,
            'cost_price' => 500,
        ]);
        ProductVariant::factory()->for($variable)->create(['name' => 'M', 'stock_quantity' => 20, 'low_stock_threshold' => 5, 'cost_price' => 600]);
        ProductVariant::factory()->for($variable)->create(['name' => 'L', 'stock_quantity' => 3, 'low_stock_threshold' => 5, 'cost_price' => 600]);
        ProductVariant::factory()->for($variable)->create(['name' => 'XL', 'stock_quantity' => 0, 'low_stock_threshold' => 5, 'cost_price' => 600]);

        // Even though parent total is 23, XL is out of stock and L is low stock
        $this->actingAs($this->admin, 'admin')
            ->get(route('admin.inventory.index', ['stock_status' => 'out']))
            ->assertOk()
            ->assertSee('Oxford Shirt');

        $this->actingAs($this->admin, 'admin')
            ->get(route('admin.inventory.index', ['stock_status' => 'low']))
            ->assertOk()
            ->assertSee('Oxford Shirt')
            ->assertSee('৳13,800.00'); // (20 + 3 + 0) * 600
    }
}
