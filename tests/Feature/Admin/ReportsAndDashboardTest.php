<?php

namespace Tests\Feature\Admin;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use App\Services\Reports\SalesReportService;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\SettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportsAndDashboardTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RolePermissionSeeder::class, SettingsSeeder::class]);
        $this->admin = User::factory()->admin()->create();
        $this->admin->assignRole('Super Admin');
    }

    private function makeOrder(string $number, OrderStatus $status, float $total, ?\DateTimeInterface $placedAt = null, float $discount = 0): Order
    {
        $order = Order::query()->forceCreate([
            'order_number' => $number,
            'customer_name' => 'Buyer '.$number,
            'customer_phone' => '0171100'.substr($number, -4),
            'status' => $status,
            'payment_status' => 'unpaid',
            'payment_method' => 'cod',
            'currency' => 'BDT',
            'subtotal' => $total + $discount,
            'discount_amount' => $discount,
            'shipping_cost' => 0,
            'tax_amount' => 0,
            'grand_total' => $total,
            'paid_amount' => 0,
            'due_amount' => $total,
            'shipping_address_json' => ['address_line' => 'x'],
            'placed_at' => $placedAt ?? now(),
        ]);

        $product = Product::factory()->published()->create(['name' => 'Tee '.$number]);
        OrderItem::query()->forceCreate([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'product_name' => $product->name,
            'sku' => $product->sku,
            'quantity' => 2,
            'unit_price' => $total / 2,
            'line_total' => $total,
        ]);

        return $order;
    }

    public function test_revenue_excludes_cancelled_returned_and_refunded_orders(): void
    {
        $this->makeOrder('ORD-0001', OrderStatus::Delivered, 1000, discount: 100);
        $this->makeOrder('ORD-0002', OrderStatus::Pending, 500);
        $this->makeOrder('ORD-0003', OrderStatus::Cancelled, 9999);
        $this->makeOrder('ORD-0004', OrderStatus::Returned, 7777);
        $this->makeOrder('ORD-0005', OrderStatus::Delivered, 400, now()->subDays(60));

        $summary = app(SalesReportService::class)->summary(now()->subDays(29)->startOfDay(), now());

        $this->assertSame(2, $summary['orders']);
        $this->assertEquals(1500, $summary['revenue']);
        $this->assertEquals(750, $summary['average_order_value']);
        $this->assertEquals(100, $summary['discounts']);
        $this->assertSame(1, $summary['cancelled']);
        $this->assertSame(1, $summary['returned']);
    }

    public function test_daily_series_fills_empty_days_and_top_products_rank_by_revenue(): void
    {
        $this->makeOrder('ORD-0001', OrderStatus::Delivered, 1000);
        $this->makeOrder('ORD-0002', OrderStatus::Delivered, 3000, now()->subDays(2));
        $service = app(SalesReportService::class);

        $daily = $service->daily(now()->subDays(4)->startOfDay(), now());
        $this->assertCount(5, $daily);
        $this->assertSame(0, $daily->get(now()->subDay()->format('Y-m-d'))['orders']);

        $top = $service->topProducts(now()->subDays(29)->startOfDay(), now());
        $this->assertSame('Tee ORD-0002', $top->first()->product_name);
    }

    public function test_dashboard_and_report_pages_render_for_permitted_admin(): void
    {
        $this->makeOrder('ORD-0001', OrderStatus::Delivered, 1200);

        $this->actingAs($this->admin, 'admin')->get(route('admin.dashboard'))
            ->assertOk()->assertSee('Sales Today')->assertSee('ORD-0001')->assertSee('Revenue — last 14 days');

        $this->actingAs($this->admin, 'admin')->get(route('admin.reports.index', ['from' => now()->subDays(7)->format('Y-m-d'), 'to' => now()->format('Y-m-d')]))
            ->assertOk()->assertSee('৳1,200.00')->assertSee('Tee ORD-0001');

        // reversed and absurd ranges are tolerated
        $this->actingAs($this->admin, 'admin')->get(route('admin.reports.index', ['from' => '2030-01-01', 'to' => '2020-01-01']))->assertOk();
        $this->actingAs($this->admin, 'admin')->get(route('admin.reports.index', ['from' => 'garbage']))->assertOk();
    }

    public function test_csv_export_works_and_roles_without_permission_are_blocked(): void
    {
        $this->makeOrder('ORD-0001', OrderStatus::Delivered, 1200);

        $response = $this->actingAs($this->admin, 'admin')->get(route('admin.reports.export'));
        $response->assertOk()->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
        $this->assertStringContainsString('Date,Orders,Revenue', $response->streamedContent());
        $this->assertStringContainsString('1200.00', $response->streamedContent());

        $executive = User::factory()->admin()->create();
        $executive->assignRole('Order & Fulfillment Executive');

        $this->actingAs($executive, 'admin')->get(route('admin.reports.index'))->assertForbidden();
        $this->actingAs($executive, 'admin')->get(route('admin.dashboard'))->assertOk()->assertDontSee('Sales Today')->assertSee('Pending Orders');
    }
}
