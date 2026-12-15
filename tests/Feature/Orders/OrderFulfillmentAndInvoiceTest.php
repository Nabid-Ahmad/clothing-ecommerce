<?php

namespace Tests\Feature\Orders;

use App\Enums\OrderStatus;
use App\Enums\StockMovementType;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Services\Orders\OrderFulfillmentService;
use Database\Seeders\CourierSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\SettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderFulfillmentAndInvoiceTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RolePermissionSeeder::class, SettingsSeeder::class, CourierSeeder::class]);
        $this->admin = User::factory()->admin()->create();
        $this->admin->assignRole('Super Admin');
    }

    public function test_order_lifecycle_transitions_invoice_tracking_and_idempotent_stock_restore(): void
    {
        $customer = User::factory()->customer()->create(['phone' => '01722334455']);
        $intruder = User::factory()->customer()->create();
        $product = Product::factory()->published()->create(['regular_price' => 1500, 'stock_quantity' => 10]);

        // Customer places COD order (stock 10 -> 8)
        $this->actingAs($customer, 'web')->postJson(route('cart.items.store'), [
            'product_id' => $product->id,
            'quantity' => 2,
        ])->assertOk();

        $this->actingAs($customer, 'web')->post(route('checkout.store'), [
            'customer_name' => $customer->name,
            'customer_phone' => '01722334455',
            'division' => 'Dhaka',
            'district' => 'Dhaka',
            'upazila_thana' => 'Gulshan',
            'address_line' => 'Road 11, House 5',
            'shipping_zone' => 'inside_dhaka',
            'payment_method' => 'cod',
        ])->assertRedirect();

        $order = Order::query()->firstOrFail();
        $this->assertSame(8, $product->fresh()->stock_quantity);
        $this->assertNotNull($order->stock_deducted_at);
        $this->assertCount(1, $order->payments);

        // Unauthorized customer cannot view order or invoice
        $this->actingAs($intruder, 'web')->get(route('customer.orders.show', $order))->assertForbidden();
        $this->actingAs($intruder, 'web')->get(route('customer.orders.invoice', $order))->assertForbidden();

        // Owner can view order details and invoice
        $this->actingAs($customer, 'web')->get(route('customer.orders.show', $order))->assertOk()->assertSee($order->order_number);
        $this->actingAs($customer, 'web')->get(route('customer.orders.invoice', $order))->assertOk()->assertSee('Tax Invoice');

        // Public order tracking works with matching order_number + phone
        $this->get(route('order.track', ['order_number' => $order->order_number, 'phone' => '01722334455']))
            ->assertOk()
            ->assertSee($order->order_number);

        // Invalid transition (Pending -> Delivered directly) rejected
        $this->actingAs($this->admin, 'admin')
            ->post(route('admin.orders.status', $order), ['status' => OrderStatus::Delivered->value])
            ->assertSessionHasErrors('status');

        // Valid transition Pending -> Confirmed
        $this->actingAs($this->admin, 'admin')
            ->post(route('admin.orders.status', $order), [
                'status' => OrderStatus::Confirmed->value,
                'comment' => 'Verified via phone call.',
            ])
            ->assertRedirect();

        $this->assertSame(OrderStatus::Confirmed, $order->fresh()->status);

        // Customer cancels eligible Confirmed order -> stock restored 8 -> 10
        $this->actingAs($customer, 'web')
            ->post(route('customer.orders.cancel', $order), ['reason' => 'Changed my mind'])
            ->assertRedirect();

        $order->refresh();
        $this->assertSame(OrderStatus::Cancelled, $order->status);
        $this->assertSame(10, $product->fresh()->stock_quantity);
        $this->assertNotNull($order->stock_restored_at);

        // Calling restoreStockIdempotently again must NOT double-restore stock
        $restoredAgain = app(OrderFulfillmentService::class)
            ->restoreStockIdempotently($order, StockMovementType::OrderRestock, $this->admin);

        $this->assertFalse($restoredAgain);
        $this->assertSame(10, $product->fresh()->stock_quantity);
    }

    public function test_admin_permissions_protect_order_payment_and_courier_mutations(): void
    {
        $viewer = User::factory()->admin()->create();
        $viewer->assignRole('Finance & Reports Viewer');

        $product = Product::factory()->published()->create(['stock_quantity' => 5]);
        $this->postJson(route('cart.items.store'), ['product_id' => $product->id, 'quantity' => 1]);
        $this->post(route('checkout.store'), [
            'customer_name' => 'Guest',
            'customer_phone' => '01799887766',
            'division' => 'Dhaka',
            'district' => 'Dhaka',
            'upazila_thana' => 'Mirpur',
            'address_line' => 'Block C',
            'shipping_zone' => 'inside_dhaka',
            'payment_method' => 'bank_transfer',
        ]);

        $order = Order::query()->firstOrFail();
        $payment = $order->payments()->firstOrFail();

        $this->actingAs($viewer, 'admin')->get(route('admin.orders.index'))->assertOk();
        $this->actingAs($viewer, 'admin')->get(route('admin.orders.show', $order))->assertOk();
        $this->actingAs($viewer, 'admin')->get(route('admin.payments.index'))->assertOk();

        // Viewer cannot mutate order status or verify payments
        $this->actingAs($viewer, 'admin')
            ->post(route('admin.orders.status', $order), ['status' => OrderStatus::Confirmed->value])
            ->assertForbidden();

        $this->actingAs($viewer, 'admin')
            ->post(route('admin.payments.verify', $payment))
            ->assertForbidden();
    }

    public function test_unique_order_numbers_and_customer_return_request_waits_for_admin_restock(): void
    {
        $customer = User::factory()->customer()->create(['phone' => '01744556677']);
        $product = Product::factory()->published()->create(['regular_price' => 1400, 'stock_quantity' => 10]);

        // Place two orders to verify unique order numbers
        foreach ([1, 2] as $qty) {
            $this->actingAs($customer, 'web')->postJson(route('cart.items.store'), [
                'product_id' => $product->id,
                'quantity' => $qty,
            ])->assertOk();

            $this->actingAs($customer, 'web')->post(route('checkout.store'), [
                'customer_name' => $customer->name,
                'customer_phone' => '01744556677',
                'division' => 'Dhaka',
                'district' => 'Dhaka',
                'upazila_thana' => 'Banani',
                'address_line' => 'House 9',
                'shipping_zone' => 'inside_dhaka',
                'payment_method' => 'cod',
            ])->assertRedirect();
        }

        $orders = Order::query()->orderBy('id')->get();
        $this->assertCount(2, $orders);
        $this->assertNotSame($orders[0]->order_number, $orders[1]->order_number);
        $this->assertSame(7, $product->fresh()->stock_quantity);

        // Move first order to Delivered, then customer requests Return -> restores 1 unit (7 -> 8)
        $orders[0]->update(['status' => OrderStatus::Delivered]);

        $this->actingAs($customer, 'web')
            ->post(route('customer.orders.return', $orders[0]), ['reason' => 'Size too small'])
            ->assertRedirect();

        // Returned goods are not sellable until an admin inspects and restocks them
        $this->assertSame(OrderStatus::Returned, $orders[0]->fresh()->status);
        $this->assertSame(7, $product->fresh()->stock_quantity);

        $this->actingAs($this->admin, 'admin')
            ->post(route('admin.orders.restock', $orders[0]))
            ->assertRedirect();
        $this->assertSame(8, $product->fresh()->stock_quantity);

        // Restocking again never double counts
        $this->actingAs($this->admin, 'admin')
            ->post(route('admin.orders.restock', $orders[0]));
        $this->assertSame(8, $product->fresh()->stock_quantity);
    }
}
