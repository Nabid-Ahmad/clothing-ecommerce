<?php

namespace Tests\Feature\Admin;

use App\Enums\ProductStatus;
use App\Enums\ProductType;
use App\Models\Attribute;
use App\Models\AttributeValue;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProductManagementTest extends TestCase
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

    public function test_admin_can_create_simple_product_with_initial_stock_images_and_seo(): void
    {
        Storage::fake('public');

        $category = Category::factory()->create();
        $brand = Brand::factory()->create();

        $response = $this->actingAs($this->admin, 'admin')
            ->post(route('admin.products.store'), [
                'product_type' => ProductType::Simple->value,
                'name' => 'Minimal Linen Cap',
                'sku' => 'CAP-LIN-01',
                'category_id' => $category->id,
                'brand_id' => $brand->id,
                'regular_price' => 890,
                'sale_price' => 750,
                'cost_price' => 420,
                'initial_stock' => 25,
                'low_stock_threshold' => 5,
                'track_inventory' => 1,
                'status' => ProductStatus::Published->value,
                'meta_title' => 'Minimal Linen Cap — Buy Online',
                'images' => [
                    UploadedFile::fake()->image('front.jpg', 900, 1125),
                    UploadedFile::fake()->image('side.jpg', 900, 1125),
                ],
                'image_alts' => ['Front view cap', 'Side view cap'],
            ]);

        $product = Product::query()->where('sku', 'CAP-LIN-01')->firstOrFail();
        $response->assertRedirect(route('admin.products.edit', $product));

        $this->assertSame(25, $product->stock_quantity);
        $this->assertCount(2, $product->images);
        $this->assertTrue($product->images->first()->is_primary);
        $this->assertStringEndsWith('.webp', $product->images->first()->path);
        $this->assertSame('Minimal Linen Cap — Buy Online', $product->seoMeta->meta_title);

        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $product->id,
            'quantity_before' => 0,
            'quantity_after' => 25,
            'quantity_change' => 25,
        ]);

        // Set second image as primary & delete first
        $secondImage = $product->images->last();
        $firstImage = $product->images->first();

        $this->actingAs($this->admin, 'admin')
            ->post(route('admin.products.images.primary', [$product, $secondImage]))
            ->assertRedirect();

        $this->assertTrue($secondImage->fresh()->is_primary);

        $this->actingAs($this->admin, 'admin')
            ->delete(route('admin.products.images.destroy', [$product, $firstImage]))
            ->assertRedirect();

        $this->assertCount(1, $product->fresh()->images);
    }

    public function test_admin_can_create_variable_product_and_enforce_variant_sku_uniqueness(): void
    {
        $size = Attribute::factory()->create(['name' => 'Size', 'slug' => 'size']);
        $color = Attribute::factory()->create(['name' => 'Color', 'slug' => 'color']);
        $sizeM = AttributeValue::factory()->for($size)->create(['value' => 'M', 'slug' => 'm']);
        $sizeL = AttributeValue::factory()->for($size)->create(['value' => 'L', 'slug' => 'l']);
        $black = AttributeValue::factory()->for($color)->create(['value' => 'Black', 'slug' => 'black']);

        $this->actingAs($this->admin, 'admin')
            ->post(route('admin.products.store'), [
                'product_type' => ProductType::Variable->value,
                'name' => 'Heavyweight Cotton Tee',
                'sku' => 'TEE-HW-01',
                'regular_price' => 1290,
                'status' => ProductStatus::Published->value,
                'variants' => [
                    [
                        'name' => 'Black / M',
                        'sku' => 'TEE-HW-BLK-M',
                        'regular_price' => 1290,
                        'initial_stock' => 10,
                        'is_active' => 1,
                        'attribute_value_ids' => [$black->id, $sizeM->id],
                    ],
                    [
                        'name' => 'Black / L',
                        'sku' => 'TEE-HW-BLK-L',
                        'regular_price' => 1350,
                        'initial_stock' => 15,
                        'is_active' => 1,
                        'attribute_value_ids' => [$black->id, $sizeL->id],
                    ],
                ],
            ])
            ->assertRedirect();

        $product = Product::query()->where('sku', 'TEE-HW-01')->firstOrFail();
        $this->assertCount(2, $product->variants);
        $this->assertSame(25, $product->stock_quantity);

        // Attempt to create another product reusing an existing variant SKU
        $this->actingAs($this->admin, 'admin')
            ->post(route('admin.products.store'), [
                'product_type' => ProductType::Variable->value,
                'name' => 'Duplicate Variant SKU Tee',
                'sku' => 'TEE-HW-02',
                'regular_price' => 1290,
                'status' => ProductStatus::Draft->value,
                'variants' => [
                    [
                        'name' => 'Black / M',
                        'sku' => 'TEE-HW-BLK-M',
                        'regular_price' => 1290,
                    ],
                ],
            ])
            ->assertSessionHasErrors('variants.0.sku');
    }

    public function test_admin_can_set_and_edit_stock_per_size_and_colour(): void
    {
        $size = Attribute::factory()->create(['name' => 'Size', 'slug' => 'size']);
        $color = Attribute::factory()->create(['name' => 'Color', 'slug' => 'color']);
        $sizeXl = AttributeValue::factory()->for($size)->create(['value' => 'XL', 'slug' => 'xl']);
        $sizeL = AttributeValue::factory()->for($size)->create(['value' => 'L', 'slug' => 'l']);
        $black = AttributeValue::factory()->for($color)->create(['value' => 'Black', 'slug' => 'black']);

        $payload = fn (array $variants): array => [
            'product_type' => ProductType::Variable->value,
            'name' => 'Oxford Shirt',
            'sku' => 'OXF-01',
            'regular_price' => 2190,
            'status' => ProductStatus::Published->value,
            'variants' => $variants,
        ];

        $this->actingAs($this->admin, 'admin')
            ->post(route('admin.products.store'), $payload([
                ['name' => 'XL / Black', 'sku' => 'OXF-XL-BLK', 'stock' => 10, 'is_active' => 1, 'attribute_value_ids' => [$sizeXl->id, $black->id]],
                ['name' => 'L / Black', 'sku' => 'OXF-L-BLK', 'stock' => 4, 'is_active' => 1, 'attribute_value_ids' => [$sizeL->id, $black->id]],
            ]))
            ->assertRedirect();

        $product = Product::query()->where('sku', 'OXF-01')->firstOrFail();
        $xlBlack = $product->variants()->where('sku', 'OXF-XL-BLK')->firstOrFail();
        $lBlack = $product->variants()->where('sku', 'OXF-L-BLK')->firstOrFail();
        $this->assertSame(10, $xlBlack->stock_quantity);
        $this->assertSame(14, $product->stock_quantity);

        // Edit XL / Black from 10 to 15; L / Black is left unchanged.
        $this->actingAs($this->admin, 'admin')
            ->put(route('admin.products.update', $product), $payload([
                ['id' => $xlBlack->id, 'name' => 'XL / Black', 'sku' => 'OXF-XL-BLK', 'stock' => 15, 'stock_original' => 10, 'is_active' => 1, 'attribute_value_ids' => [$sizeXl->id, $black->id]],
                ['id' => $lBlack->id, 'name' => 'L / Black', 'sku' => 'OXF-L-BLK', 'stock' => 4, 'stock_original' => 4, 'is_active' => 1, 'attribute_value_ids' => [$sizeL->id, $black->id]],
            ]))
            ->assertSessionHasNoErrors();

        $this->assertSame(15, $xlBlack->fresh()->stock_quantity);
        $this->assertSame(19, $product->fresh()->stock_quantity);
        $this->assertDatabaseHas('stock_movements', [
            'product_variant_id' => $xlBlack->id,
            'type' => 'adjustment',
            'quantity_before' => 10,
            'quantity_after' => 15,
        ]);
        $this->assertSame(1, $lBlack->stockMovements()->count());
    }

    public function test_stock_edit_applies_only_the_change_when_orders_arrive_while_editing(): void
    {
        $product = Product::factory()->create(['product_type' => ProductType::Variable, 'sku' => 'TEE-RACE', 'regular_price' => 990]);
        $variant = $product->variants()->create(['sku' => 'TEE-RACE-M', 'name' => 'M', 'stock_quantity' => 10, 'is_active' => true]);

        // Admin opened the form at 10; meanwhile 2 were sold.
        $variant->forceFill(['stock_quantity' => 8])->save();

        $this->actingAs($this->admin, 'admin')
            ->put(route('admin.products.update', $product), [
                'product_type' => ProductType::Variable->value,
                'name' => $product->name,
                'sku' => 'TEE-RACE',
                'regular_price' => 990,
                'status' => ProductStatus::Published->value,
                'variants' => [
                    ['id' => $variant->id, 'name' => 'M', 'sku' => 'TEE-RACE-M', 'stock' => 12, 'stock_original' => 10, 'is_active' => 1],
                ],
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame(10, $variant->fresh()->stock_quantity);
    }

    public function test_product_permissions_are_strictly_enforced(): void
    {
        $editor = User::factory()->admin()->create();
        $editor->assignRole('Content & SEO Editor'); // has products.view & products.edit, NOT create/delete/publish

        $product = Product::factory()->create();

        $this->actingAs($editor, 'admin')
            ->get(route('admin.products.index'))
            ->assertOk();

        $this->actingAs($editor, 'admin')
            ->get(route('admin.products.create'))
            ->assertForbidden();

        // Editor cannot publish a product
        $this->actingAs($editor, 'admin')
            ->put(route('admin.products.update', $product), [
                'product_type' => ProductType::Simple->value,
                'name' => $product->name,
                'sku' => $product->sku,
                'regular_price' => 1000,
                'status' => ProductStatus::Published->value,
            ])
            ->assertSessionHasErrors('status');

        $this->actingAs($editor, 'admin')
            ->delete(route('admin.products.destroy', $product))
            ->assertForbidden();
    }

    public function test_soft_deleting_product_preserves_inventory_ledger_integrity(): void
    {
        $this->actingAs($this->admin, 'admin')
            ->post(route('admin.products.store'), [
                'product_type' => ProductType::Simple->value,
                'name' => 'Archive Test Shirt',
                'sku' => 'SHIRT-ARC-01',
                'regular_price' => 1500,
                'initial_stock' => 12,
                'status' => ProductStatus::Draft->value,
            ]);

        $product = Product::query()->where('sku', 'SHIRT-ARC-01')->firstOrFail();

        $this->actingAs($this->admin, 'admin')
            ->delete(route('admin.products.destroy', $product))
            ->assertRedirect(route('admin.products.index'));

        $this->assertSoftDeleted('products', ['id' => $product->id]);
        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $product->id,
            'quantity_after' => 12,
        ]);
    }
}
