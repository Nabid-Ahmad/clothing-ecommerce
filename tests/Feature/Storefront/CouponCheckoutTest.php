<?php

namespace Tests\Feature\Storefront;

use App\Enums\OrderStatus;
use App\Models\Coupon;
use App\Models\CustomerProfile;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Services\Orders\OrderFulfillmentService;
use Database\Seeders\CourierSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\SettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class CouponCheckoutTest extends TestCase
{
    use RefreshDatabase;

    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RolePermissionSeeder::class, SettingsSeeder::class, CourierSeeder::class]);
        $this->product = Product::factory()->published()->create(['regular_price' => 1000, 'stock_quantity' => 20]);
    }

    private function addToCart(int $quantity = 1): void
    {
        $this->postJson(route('cart.items.store'), [
            'product_id' => $this->product->id,
            'quantity' => $quantity,
        ])->assertOk();
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function checkout(string $phone = '01711000111', array $overrides = []): TestResponse
    {
        return $this->post(route('checkout.store'), array_merge([
            'customer_name' => 'Guest Buyer',
            'customer_phone' => $phone,
            'division' => 'Dhaka',
            'district' => 'Dhaka',
            'upazila_thana' => 'Gulshan',
            'address_line' => 'Road 1',
            'shipping_zone' => 'inside_dhaka',
            'payment_method' => 'cod',
        ], $overrides));
    }

    public function test_percentage_coupon_reduces_total_and_is_recorded_on_the_order(): void
    {
        $coupon = Coupon::factory()->create(['code' => 'SAVE10', 'discount_value' => 10]);
        $this->addToCart(2);

        $this->postJson(route('cart.coupon.apply'), ['code' => 'save10'])->assertOk();

        $summary = $this->getJson(route('cart.summary'))->assertOk()->json();
        $this->assertEquals(200, $summary['discount']);
        $this->assertSame('SAVE10', $summary['coupon']['code']);
        $this->assertEquals(1870, $summary['total']); // 2000 - 200 + 70 shipping

        $this->checkout()->assertRedirect();

        $order = Order::query()->firstOrFail();
        $this->assertSame('SAVE10', $order->coupon_code);
        $this->assertEquals(200, $order->discount_amount);
        $this->assertEquals(1870, $order->grand_total);
        $this->assertEquals(1870, $order->due_amount);
        $this->assertSame(1, $coupon->fresh()->used_count);
        $this->assertDatabaseHas('coupon_redemptions', ['coupon_id' => $coupon->id, 'order_id' => $order->id]);
    }

    public function test_client_cannot_forge_a_discount_during_checkout(): void
    {
        $this->addToCart();

        $this->checkout('01711000111', ['discount_amount' => 900, 'grand_total' => 1, 'coupon_code' => 'FREE'])->assertRedirect();

        $order = Order::query()->firstOrFail();
        $this->assertEquals(0, $order->discount_amount);
        $this->assertNull($order->coupon_code);
        $this->assertEquals(1070, $order->grand_total);
    }

    public function test_percentage_discount_respects_max_cap_and_fixed_never_exceeds_subtotal(): void
    {
        Coupon::factory()->create(['code' => 'CAPPED', 'discount_value' => 50, 'max_discount_amount' => 150]);
        Coupon::factory()->fixed(5000)->create(['code' => 'HUGE']);
        $this->addToCart();

        $this->postJson(route('cart.coupon.apply'), ['code' => 'CAPPED'])->assertOk();
        $this->assertEquals(150, $this->getJson(route('cart.summary'))->json('discount'));

        $this->postJson(route('cart.coupon.apply'), ['code' => 'HUGE'])->assertOk();
        $summary = $this->getJson(route('cart.summary'))->json();
        $this->assertEquals(1000, $summary['discount']);
        $this->assertEquals(70, $summary['total']);
    }

    public function test_free_shipping_coupon_removes_shipping_fee(): void
    {
        Coupon::factory()->create(['code' => 'SHIPFREE', 'discount_value' => 5, 'free_shipping' => true]);
        $this->addToCart();

        $this->postJson(route('cart.coupon.apply'), ['code' => 'SHIPFREE'])->assertOk();

        $summary = $this->getJson(route('cart.summary'))->json();
        $this->assertEquals(0, $summary['shipping']);
        $this->assertEquals(950, $summary['total']);
    }

    public function test_invalid_coupons_are_rejected_with_clear_messages(): void
    {
        Coupon::factory()->expired()->create(['code' => 'OLD']);
        Coupon::factory()->inactive()->create(['code' => 'OFF']);
        Coupon::factory()->create(['code' => 'BIGSPEND', 'min_order_amount' => 5000]);
        Coupon::factory()->create(['code' => 'USEDUP', 'usage_limit' => 3, 'used_count' => 3]);
        Coupon::factory()->create(['code' => 'LATER', 'starts_at' => now()->addDay()]);
        $this->addToCart();

        foreach (['NOPE' => 'not valid', 'OLD' => 'expired', 'OFF' => 'not active', 'BIGSPEND' => 'minimum order', 'USEDUP' => 'usage limit', 'LATER' => 'not valid yet'] as $code => $fragment) {
            $response = $this->postJson(route('cart.coupon.apply'), ['code' => $code])->assertStatus(422);

            $this->assertStringContainsString($fragment, $response->json('message'), "Unexpected message for {$code}");
        }

        $this->assertEquals(0, $this->getJson(route('cart.summary'))->json('discount'));
    }

    public function test_empty_cart_cannot_take_a_coupon(): void
    {
        Coupon::factory()->create(['code' => 'SAVE10']);

        $this->postJson(route('cart.coupon.apply'), ['code' => 'SAVE10'])
            ->assertStatus(422);
    }

    public function test_per_customer_limit_is_enforced_by_phone_for_guests(): void
    {
        $coupon = Coupon::factory()->create(['code' => 'ONCE', 'usage_limit_per_user' => 1]);

        $this->addToCart();
        $this->postJson(route('cart.coupon.apply'), ['code' => 'ONCE'])->assertOk();
        $this->checkout('01722000222')->assertRedirect();
        $this->assertSame(1, $coupon->fresh()->used_count);

        // New guest session, same phone number tries again
        $this->flushSession();
        $this->app['auth']->forgetGuards();
        $this->addToCart();
        $this->postJson(route('cart.coupon.apply'), ['code' => 'ONCE'])->assertOk();
        $this->checkout('01722000222')->assertSessionHasErrors('checkout');

        $this->assertDatabaseCount('orders', 1);
        $this->assertSame(1, $coupon->fresh()->used_count);
        $this->assertSame(19, $this->product->fresh()->stock_quantity);
    }

    public function test_coupon_that_stops_being_valid_blocks_checkout_without_side_effects(): void
    {
        $coupon = Coupon::factory()->create(['code' => 'FLASH']);
        $this->addToCart();
        $this->postJson(route('cart.coupon.apply'), ['code' => 'FLASH'])->assertOk();

        $coupon->update(['is_active' => false]);

        $this->checkout()->assertSessionHasErrors('checkout');

        $this->assertDatabaseCount('orders', 0);
        $this->assertSame(20, $this->product->fresh()->stock_quantity);
        $this->assertSame(0, $coupon->fresh()->used_count);
    }

    public function test_cancelling_an_order_gives_the_coupon_use_back_once(): void
    {
        $coupon = Coupon::factory()->create(['code' => 'SAVE10', 'usage_limit' => 1]);
        $customer = User::factory()->customer()->create(['phone' => '01733000333']);
        CustomerProfile::query()->create(['user_id' => $customer->id]);
        $admin = User::factory()->admin()->create();
        $admin->assignRole('Super Admin');

        $this->actingAs($customer, 'web');
        $this->addToCart();
        $this->postJson(route('cart.coupon.apply'), ['code' => 'SAVE10'])->assertOk();
        $this->checkout('01733000333')->assertRedirect();
        $this->assertSame(1, $coupon->fresh()->used_count);

        $order = Order::query()->firstOrFail();
        $service = app(OrderFulfillmentService::class);
        $service->transitionStatus($order, OrderStatus::Cancelled, $admin);

        $this->assertSame(0, $coupon->fresh()->used_count);
        $this->assertNotNull($order->coupon_code);
        $this->assertDatabaseMissing('coupon_redemptions', ['order_id' => $order->id, 'released_at' => null]);

        // A cancelled order can never release twice
        $service->transitionStatus($order->fresh(), OrderStatus::Refunded, $admin);
        $this->assertSame(0, $coupon->fresh()->used_count);
    }

    public function test_coupon_can_be_removed_and_apply_endpoint_is_rate_limited(): void
    {
        Coupon::factory()->create(['code' => 'SAVE10']);
        $this->addToCart();

        $this->postJson(route('cart.coupon.apply'), ['code' => 'SAVE10'])->assertOk();
        $this->deleteJson(route('cart.coupon.remove'))->assertOk();
        $this->assertEquals(0, $this->getJson(route('cart.summary'))->json('discount'));

        for ($attempt = 0; $attempt < 9; $attempt++) {
            $this->postJson(route('cart.coupon.apply'), ['code' => 'GUESS'.$attempt])->assertStatus(422);
        }

        $this->postJson(route('cart.coupon.apply'), ['code' => 'GUESSMORE'])->assertStatus(429);
    }

    public function test_coupon_code_input_is_validated(): void
    {
        $this->addToCart();

        $this->postJson(route('cart.coupon.apply'), ['code' => '<script>'])->assertStatus(422)->assertJsonValidationErrors('code');
        $this->postJson(route('cart.coupon.apply'), [])->assertStatus(422)->assertJsonValidationErrors('code');
    }
}
