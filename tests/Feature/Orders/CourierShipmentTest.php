<?php

namespace Tests\Feature\Orders;

use App\Enums\OrderStatus;
use App\Enums\ShipmentStatus;
use App\Models\Courier;
use App\Models\Order;
use App\Models\Product;
use App\Models\Shipment;
use App\Models\User;
use App\Services\Couriers\ShipmentService;
use Database\Seeders\CourierSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\SettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CourierShipmentTest extends TestCase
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

    public function test_mocked_steadfast_courier_booking_success_and_failure_are_logged(): void
    {
        $order = $this->createReadyOrder();
        $steadfast = Courier::query()->where('code', 'steadfast')->firstOrFail();
        $steadfast->update([
            'is_active' => true,
            'is_configured' => true,
            'settings_json' => ['api_key' => 'test-key', 'api_secret' => 'test-secret'],
        ]);

        Http::fake([
            'portal.packzy.com/*' => Http::sequence()
                ->push(['message' => 'Invalid merchant balance'], 422)
                ->push(['message' => 'Invalid merchant balance'], 422)
                ->push(['message' => 'Invalid merchant balance'], 422)
                ->push([
                    'consignment_id' => 'SF-998877',
                    'tracking_code' => 'TRK-SF-998877',
                    'delivery_fee' => 70,
                ], 200),
        ]);

        // 1. Mocked failure logs error and marks shipment Failed
        $this->actingAs($this->admin, 'admin')
            ->post(route('admin.orders.shipments.store', $order), [
                'courier_id' => $steadfast->id,
                'cod_amount' => $order->due_amount,
            ])
            ->assertSessionHasErrors('courier_id');

        $this->assertDatabaseHas('courier_api_logs', [
            'courier_id' => $steadfast->id,
            'order_id' => $order->id,
            'is_success' => false,
        ]);

        // Clean failed shipment so a fresh booking can be tested
        Shipment::query()->where('order_id', $order->id)->delete();

        // 2. Mocked success books consignment, sets tracking URL, and transitions order to Shipped
        $this->actingAs($this->admin, 'admin')
            ->post(route('admin.orders.shipments.store', $order), [
                'courier_id' => $steadfast->id,
                'cod_amount' => $order->due_amount,
            ])
            ->assertRedirect();

        $shipment = Shipment::query()->where('order_id', $order->id)->firstOrFail();
        $this->assertSame('SF-998877', $shipment->consignment_id);
        $this->assertSame(ShipmentStatus::Booked, $shipment->status);
        $this->assertStringContainsString('TRK-SF-998877', (string) $shipment->tracking_url);
        $this->assertSame(OrderStatus::Shipped, $order->fresh()->status);

        // 3. Updating shipment to Delivered syncs Order to Delivered
        $this->actingAs($this->admin, 'admin')
            ->post(route('admin.orders.shipments.status', [$order, $shipment]), [
                'status' => ShipmentStatus::Delivered->value,
            ])
            ->assertRedirect();

        $this->assertSame(OrderStatus::Delivered, $order->fresh()->status);
    }

    public function test_duplicate_shipment_creation_is_prevented_by_idempotency_key(): void
    {
        $order = $this->createReadyOrder();
        $manual = Courier::query()->where('code', 'manual')->firstOrFail();

        $service = app(ShipmentService::class);
        $first = $service->createShipment($order, $manual, ['idempotency_key' => 'SHIP-IDEMP-001'], $this->admin);
        $second = $service->createShipment($order, $manual, ['idempotency_key' => 'SHIP-IDEMP-001'], $this->admin);

        $this->assertSame($first->id, $second->id);
        $this->assertSame(1, Shipment::query()->where('order_id', $order->id)->count());
    }

    private function createReadyOrder(): Order
    {
        $product = Product::factory()->published()->create(['regular_price' => 1500, 'stock_quantity' => 5]);
        $this->postJson(route('cart.items.store'), ['product_id' => $product->id, 'quantity' => 1]);
        $this->post(route('checkout.store'), [
            'customer_name' => 'Buyer',
            'customer_phone' => '01733445566',
            'division' => 'Dhaka',
            'district' => 'Dhaka',
            'upazila_thana' => 'Dhanmondi',
            'address_line' => 'House 1',
            'shipping_zone' => 'inside_dhaka',
            'payment_method' => 'cod',
        ]);

        $order = Order::query()->latest('id')->firstOrFail();
        $order->update(['status' => OrderStatus::Packed]);

        return $order;
    }
}
