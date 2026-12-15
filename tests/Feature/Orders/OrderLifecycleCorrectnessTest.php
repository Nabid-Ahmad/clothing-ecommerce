<?php

namespace Tests\Feature\Orders;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\PaymentTransactionStatus;
use App\Models\CustomerProfile;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Services\Orders\OrderFulfillmentService;
use Database\Seeders\CourierSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\SettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderLifecycleCorrectnessTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $customer;

    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RolePermissionSeeder::class, SettingsSeeder::class, CourierSeeder::class]);

        $this->admin = User::factory()->admin()->create();
        $this->admin->assignRole('Super Admin');

        $this->customer = User::factory()->customer()->create(['phone' => '01755667788']);
        CustomerProfile::query()->firstOrCreate(['user_id' => $this->customer->id]);
        $this->product = Product::factory()->published()->create(['regular_price' => 1000, 'stock_quantity' => 10]);
    }

    private function placeCodOrder(int $quantity = 2): Order
    {
        $this->actingAs($this->customer, 'web')->postJson(route('cart.items.store'), [
            'product_id' => $this->product->id,
            'quantity' => $quantity,
        ])->assertOk();

        $this->actingAs($this->customer, 'web')->post(route('checkout.store'), [
            'customer_name' => $this->customer->name,
            'customer_phone' => '01755667788',
            'division' => 'Dhaka',
            'district' => 'Dhaka',
            'upazila_thana' => 'Gulshan',
            'address_line' => 'Road 1',
            'shipping_zone' => 'inside_dhaka',
            'payment_method' => 'cod',
        ])->assertRedirect();

        return Order::query()->latest('id')->firstOrFail();
    }

    public function test_delivered_cod_order_is_marked_paid(): void
    {
        $order = $this->placeCodOrder();
        $service = app(OrderFulfillmentService::class);

        foreach ([OrderStatus::Confirmed, OrderStatus::Processing, OrderStatus::Shipped, OrderStatus::Delivered] as $status) {
            $service->transitionStatus($order, $status, $this->admin);
        }

        $order->refresh();
        $this->assertSame(PaymentStatus::Paid, $order->payment_status);
        $this->assertEquals($order->grand_total, $order->paid_amount);
        $this->assertEquals(0, $order->due_amount);
        $this->assertSame(PaymentTransactionStatus::Completed, $order->payments()->firstOrFail()->status);
    }

    public function test_cancelled_order_reverses_sales_count_and_customer_totals(): void
    {
        $order = $this->placeCodOrder(3);

        $this->assertSame(3, $this->product->fresh()->sales_count);
        $this->assertSame(1, $this->customer->customerProfile->fresh()->total_orders_count);

        app(OrderFulfillmentService::class)->transitionStatus($order, OrderStatus::Cancelled, $this->admin);

        $this->assertSame(0, $this->product->fresh()->sales_count);
        $this->assertSame(0, $this->customer->customerProfile->fresh()->total_orders_count);
        $this->assertEquals(0, $this->customer->customerProfile->fresh()->total_spent);
        $this->assertSame(10, $this->product->fresh()->stock_quantity);
    }

    public function test_customer_cannot_cancel_an_already_paid_order_and_admin_cancel_flags_refund(): void
    {
        $order = $this->placeCodOrder();
        $order->forceFill(['paid_amount' => $order->grand_total, 'payment_status' => PaymentStatus::Paid])->save();

        $this->actingAs($this->customer, 'web')
            ->post(route('customer.orders.cancel', $order), ['reason' => 'Changed my mind'])
            ->assertSessionHasErrors('order');
        $this->assertSame(OrderStatus::Pending, $order->fresh()->status);

        app(OrderFulfillmentService::class)->transitionStatus($order, OrderStatus::Cancelled, $this->admin, 'Out of stock');

        $history = $order->statusHistories()->latest('id')->firstOrFail();
        $this->assertStringContainsString('Refund required', (string) $history->comment);
    }

    public function test_only_returned_orders_can_be_restocked(): void
    {
        $order = $this->placeCodOrder();

        $this->actingAs($this->admin, 'admin')
            ->post(route('admin.orders.restock', $order))
            ->assertSessionHasErrors('status');

        $this->assertSame(8, $this->product->fresh()->stock_quantity);
    }

    public function test_track_order_endpoint_is_rate_limited(): void
    {
        for ($attempt = 0; $attempt < 10; $attempt++) {
            $this->get(route('order.track', ['order_number' => 'ORD-NOPE', 'phone' => '01700000000']))->assertOk();
        }

        $this->get(route('order.track', ['order_number' => 'ORD-NOPE', 'phone' => '01700000000']))
            ->assertStatus(429);
    }
}
