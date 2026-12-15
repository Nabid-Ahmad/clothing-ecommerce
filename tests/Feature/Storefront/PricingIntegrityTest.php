<?php

namespace Tests\Feature\Storefront;

use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Services\Catalog\ProductFilterService;
use App\Support\Money;
use Database\Seeders\CourierSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\SettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PricingIntegrityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RolePermissionSeeder::class, SettingsSeeder::class, CourierSeeder::class]);
    }

    public function test_sale_price_applies_only_inside_its_schedule(): void
    {
        $product = Product::factory()->published()->create(['regular_price' => 1000, 'sale_price' => 800]);
        $this->assertEquals(800, $product->effectivePrice());

        $product->update(['sale_starts_at' => now()->addDay()]);
        $this->assertEquals(1000, $product->fresh()->effectivePrice());

        $product->update(['sale_starts_at' => now()->subDay(), 'sale_ends_at' => now()->subHour()]);
        $this->assertEquals(1000, $product->fresh()->effectivePrice());

        $product->update(['sale_starts_at' => now()->subDay(), 'sale_ends_at' => now()->addDay()]);
        $this->assertEquals(800, $product->fresh()->effectivePrice());
        $this->assertSame(20, $product->fresh()->discountPercentage());
    }

    public function test_sale_price_not_below_regular_is_ignored(): void
    {
        $product = Product::factory()->published()->create(['regular_price' => 1000, 'sale_price' => 1000]);

        $this->assertEquals(1000, $product->effectivePrice());
        $this->assertSame(0, $product->discountPercentage());
    }

    public function test_variable_product_summary_uses_cheapest_active_variant(): void
    {
        $product = Product::factory()->variable()->published()->create(['regular_price' => 1500]);
        ProductVariant::factory()->create(['product_id' => $product->id, 'regular_price' => 1500, 'sale_price' => 1200]);
        ProductVariant::factory()->create(['product_id' => $product->id, 'regular_price' => 1800]);
        ProductVariant::factory()->create(['product_id' => $product->id, 'regular_price' => 100, 'is_active' => false]);

        $summary = $product->fresh()->priceSummary();

        $this->assertEquals(1200, $summary['price']);
        $this->assertEquals(1500, $summary['compare_at']);
        $this->assertTrue($summary['is_range']);
        $this->assertSame(20, $summary['discount_percent']);
    }

    public function test_shop_filter_and_sort_use_the_real_selling_price(): void
    {
        $sale = Product::factory()->published()->create(['name' => 'Sale Tee', 'regular_price' => 2000, 'sale_price' => 500]);
        $expiredSale = Product::factory()->published()->create(['name' => 'Expired Tee', 'regular_price' => 900, 'sale_price' => 100, 'sale_ends_at' => now()->subDay()]);
        $plain = Product::factory()->published()->create(['name' => 'Plain Tee', 'regular_price' => 700]);

        $service = app(ProductFilterService::class);

        $cheap = $service->filter(['max_price' => 800, 'sort' => 'price_asc']);
        $this->assertSame([$sale->id, $plain->id], $cheap->pluck('id')->all());

        $desc = $service->filter(['sort' => 'price_desc']);
        $this->assertSame([$expiredSale->id, $plain->id, $sale->id], $desc->pluck('id')->all());
    }

    public function test_admin_price_change_is_what_customer_pays_at_checkout(): void
    {
        $product = Product::factory()->published()->create(['regular_price' => 1000, 'stock_quantity' => 10]);

        $this->postJson(route('cart.items.store'), ['product_id' => $product->id, 'quantity' => 2])->assertOk();

        // Admin raises the price after the item is in the cart
        $product->update(['regular_price' => 1250]);

        $this->assertEquals(2500, $this->getJson(route('cart.summary'))->json('subtotal'));

        $this->post(route('checkout.store'), [
            'customer_name' => 'Buyer', 'customer_phone' => '01711000999', 'division' => 'Dhaka', 'district' => 'Dhaka',
            'upazila_thana' => 'Gulshan', 'address_line' => 'Road 1', 'shipping_zone' => 'inside_dhaka', 'payment_method' => 'cod',
        ])->assertRedirect();

        $order = Order::query()->with('items')->firstOrFail();
        $this->assertEquals(1250, $order->items->first()->unit_price);
        $this->assertEquals(2500, $order->subtotal);
        $this->assertEquals(2500 + (float) $order->shipping_amount, (float) $order->grand_total);
    }

    public function test_money_helper_rounds_and_formats(): void
    {
        $this->assertSame(10.35, Money::round('10.345'));
        $this->assertSame('৳1,299', Money::catalog(1299));
        $this->assertSame('৳1,299.50', Money::catalog(1299.5));
        $this->assertSame('৳1,299.00', Money::format(1299));
    }

    public function test_product_pages_render_prices_for_simple_and_variable_products(): void
    {
        $simple = Product::factory()->published()->create(['regular_price' => 1000, 'sale_price' => 750]);
        $variable = Product::factory()->variable()->published()->create();
        ProductVariant::factory()->create(['product_id' => $variable->id, 'regular_price' => 1500, 'sale_price' => 1000]);
        ProductVariant::factory()->create(['product_id' => $variable->id, 'regular_price' => 1800]);

        $this->get(route('product.show', $simple->slug))->assertOk();
        $this->get(route('product.show', $variable->slug))->assertOk();
        $this->get(route('shop.index'))->assertOk()->assertSee('৳750')->assertSee('From');
        $this->get(route('home'))->assertOk();
    }
}
