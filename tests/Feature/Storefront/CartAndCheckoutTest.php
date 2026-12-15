<?php

namespace Tests\Feature\Storefront;

use App\Enums\StockMovementType;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use Database\Seeders\SettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CartAndCheckoutTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(SettingsSeeder::class);
    }

    public function test_simple_product_cart_ajax_quantity_update_and_stock_validation(): void
    {
        $product = Product::factory()->published()->create([
            'name' => 'Classic Belt',
            'regular_price' => 1200,
            'sale_price' => 950,
            'stock_quantity' => 3,
        ]);

        // Add 2 units via AJAX (passing fake client price must be ignored by server)
        $response = $this->postJson(route('cart.items.store'), [
            'product_id' => $product->id,
            'quantity' => 2,
            'unit_price' => 1,
        ]);

        $response->assertOk()
            ->assertJsonPath('cart.item_count', 2)
            ->assertJsonPath('cart.subtotal', 1900);

        $itemId = $response->json('cart.items.0.id');

        // Attempt to exceed available stock (3)
        $this->patchJson(route('cart.items.update', $itemId), ['quantity' => 5])
            ->assertUnprocessable();

        // Valid update to 3
        $this->patchJson(route('cart.items.update', $itemId), ['quantity' => 3])
            ->assertOk()
            ->assertJsonPath('cart.item_count', 3)
            ->assertJsonPath('cart.subtotal', 2850)
            ->assertJsonPath('cart.shipping', 0); // Free shipping above 2500 BDT

        // Remove item
        $this->deleteJson(route('cart.items.destroy', $itemId))
            ->assertOk()
            ->assertJsonPath('cart.item_count', 0);
    }

    public function test_variable_product_requires_valid_active_variant(): void
    {
        $product = Product::factory()->published()->variable()->create([
            'regular_price' => 1500,
            'stock_quantity' => 5,
        ]);
        $activeVariant = ProductVariant::factory()->for($product)->create([
            'regular_price' => 1600,
            'stock_quantity' => 5,
            'is_active' => true,
        ]);
        $inactiveVariant = ProductVariant::factory()->for($product)->create([
            'stock_quantity' => 5,
            'is_active' => false,
        ]);

        // Missing variant rejected
        $this->postJson(route('cart.items.store'), [
            'product_id' => $product->id,
            'quantity' => 1,
        ])->assertUnprocessable();

        // Inactive variant rejected
        $this->postJson(route('cart.items.store'), [
            'product_id' => $product->id,
            'product_variant_id' => $inactiveVariant->id,
            'quantity' => 1,
        ])->assertUnprocessable();

        // Valid active variant succeeds
        $this->postJson(route('cart.items.store'), [
            'product_id' => $product->id,
            'product_variant_id' => $activeVariant->id,
            'quantity' => 2,
        ])
            ->assertOk()
            ->assertJsonPath('cart.subtotal', 3200);
    }

    public function test_guest_cart_merges_into_customer_cart_on_login(): void
    {
        $product = Product::factory()->published()->create([
            'regular_price' => 1000,
            'stock_quantity' => 10,
        ]);

        $customer = User::factory()->customer()->create([
            'email' => 'merge@example.com',
            'password' => 'secret123',
        ]);

        // Guest adds 2 units
        $this->postJson(route('cart.items.store'), [
            'product_id' => $product->id,
            'quantity' => 2,
        ])->assertOk();

        // Customer logs in — guest cart must merge automatically
        $this->post(route('login.store'), [
            'email' => 'merge@example.com',
            'password' => 'secret123',
        ])->assertRedirect(route('customer.account'));

        $this->getJson(route('cart.summary'))
            ->assertOk()
            ->assertJsonPath('item_count', 2)
            ->assertJsonPath('subtotal', 2000);

        $this->assertDatabaseHas('carts', ['user_id' => $customer->id]);
    }

    public function test_guest_checkout_validates_and_places_cod_order_deducting_stock(): void
    {
        $product = Product::factory()->published()->create([
            'name' => 'Premium Panjabi',
            'regular_price' => 2000,
            'stock_quantity' => 6,
        ]);

        $this->postJson(route('cart.items.store'), [
            'product_id' => $product->id,
            'quantity' => 1,
        ])->assertOk();

        // Invalid BD phone rejected
        $this->post(route('checkout.store'), [
            'customer_name' => 'Karim Ahmed',
            'customer_phone' => '99999',
            'division' => 'Dhaka',
            'district' => 'Dhaka',
            'upazila_thana' => 'Dhanmondi',
            'address_line' => 'House 12, Road 4',
            'shipping_zone' => 'inside_dhaka',
            'payment_method' => 'cod',
        ])->assertSessionHasErrors('customer_phone');

        // Valid COD order succeeds
        $response = $this->post(route('checkout.store'), [
            'customer_name' => 'Karim Ahmed',
            'customer_email' => 'karim@example.com',
            'customer_phone' => '+8801711223344',
            'division' => 'Dhaka',
            'district' => 'Dhaka',
            'upazila_thana' => 'Dhanmondi',
            'address_line' => 'House 12, Road 4',
            'shipping_zone' => 'inside_dhaka',
            'payment_method' => 'cod',
        ]);

        $order = Order::query()->firstOrFail();
        $response->assertRedirect(route('checkout.success', ['orderNumber' => $order->order_number]));

        $this->assertSame('01711223344', $order->customer_phone);
        $this->assertEquals(2070.00, (float) $order->grand_total); // 2000 + 70 inside Dhaka
        $this->assertSame(5, $product->fresh()->stock_quantity);

        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $product->id,
            'type' => StockMovementType::OrderDeduction->value,
            'quantity_change' => -1,
            'quantity_after' => 5,
        ]);

        // Success page renders for the session that placed the order
        $this->get(route('checkout.success', ['orderNumber' => $order->order_number]))
            ->assertOk()
            ->assertSee($order->order_number);
    }

    public function test_customer_cannot_modify_another_users_cart_item(): void
    {
        $owner = User::factory()->customer()->create();
        $intruder = User::factory()->customer()->create();
        $product = Product::factory()->published()->create(['stock_quantity' => 5]);

        $cart = Cart::query()->create(['user_id' => $owner->id]);
        $item = CartItem::query()->create([
            'cart_id' => $cart->id,
            'product_id' => $product->id,
            'quantity' => 1,
            'unit_price_snapshot' => 500,
        ]);

        $this->actingAs($intruder, 'web')
            ->deleteJson(route('cart.items.destroy', $item))
            ->assertForbidden();
    }
}
