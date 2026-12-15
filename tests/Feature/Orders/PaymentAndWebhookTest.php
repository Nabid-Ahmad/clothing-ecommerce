<?php

namespace Tests\Feature\Orders;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\PaymentTransactionStatus;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\SettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PaymentAndWebhookTest extends TestCase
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

    public function test_manual_payment_verification_and_refund_update_order_totals(): void
    {
        $order = $this->createSampleOrder();
        $payment = $order->payments()->firstOrFail();

        $this->actingAs($this->admin, 'admin')
            ->post(route('admin.payments.verify', $payment), [
                'transaction_id' => 'BANK-TRX-9001',
                'amount' => $order->grand_total,
                'admin_note' => 'Verified on bank statement.',
            ])
            ->assertRedirect();

        $this->assertSame(PaymentTransactionStatus::Completed, $payment->fresh()->status);
        $this->assertSame(PaymentStatus::Paid, $order->fresh()->payment_status);
        $this->assertEquals(0.00, (float) $order->fresh()->due_amount);

        // Refund
        $this->actingAs($this->admin, 'admin')
            ->post(route('admin.payments.refund', $payment), ['admin_note' => 'Customer returned item'])
            ->assertRedirect();

        $this->assertSame(PaymentTransactionStatus::Refunded, $payment->fresh()->status);
        $this->assertSame(PaymentStatus::Refunded, $order->fresh()->payment_status);
    }

    public function test_payment_webhook_verifies_signature_checks_amount_and_prevents_duplicates(): void
    {
        config(['services.payment_gateways.bkash.webhook_secret' => 'test-webhook-secret']);

        $order = $this->createSampleOrder();
        $payment = Payment::query()->create([
            'order_id' => $order->id,
            'gateway' => PaymentMethod::Bkash,
            'merchant_reference' => 'BKASH-REF-1001',
            'amount' => $order->grand_total,
            'currency' => 'BDT',
            'status' => PaymentTransactionStatus::Pending,
        ]);

        $payload = [
            'merchant_reference' => $payment->merchant_reference,
            'transaction_id' => 'BKX-884422',
            'amount' => (float) $order->grand_total,
            'status' => 'completed',
        ];
        $raw = json_encode($payload, JSON_THROW_ON_ERROR);
        $validSig = hash_hmac('sha256', $raw, 'test-webhook-secret');

        // 1. Invalid signature rejected (401)
        $this->postJson(route('webhooks.payments', ['provider' => 'bkash']), $payload, [
            'X-Webhook-Signature' => 'invalid-signature',
        ])->assertUnauthorized();

        // 2. Amount mismatch rejected (422)
        $badPayload = array_merge($payload, ['amount' => 1.00]);
        $badSig = hash_hmac('sha256', json_encode($badPayload, JSON_THROW_ON_ERROR), 'test-webhook-secret');
        $this->postJson(route('webhooks.payments', ['provider' => 'bkash']), $badPayload, [
            'X-Webhook-Signature' => $badSig,
        ])->assertUnprocessable();

        // 3. Valid signed webhook completes payment
        $this->postJson(route('webhooks.payments', ['provider' => 'bkash']), $payload, [
            'X-Webhook-Signature' => $validSig,
        ])->assertOk()->assertJsonPath('status', 'processed');

        $this->assertSame(PaymentStatus::Paid, $order->fresh()->payment_status);

        // 4. Duplicate webhook is safely ignored (idempotent)
        $this->postJson(route('webhooks.payments', ['provider' => 'bkash']), $payload, [
            'X-Webhook-Signature' => $validSig,
        ])->assertOk()->assertJsonPath('status', 'duplicate_ignored');

        config(['services.payment_gateways.bkash.webhook_secret' => null]);
    }

    public function test_admin_can_mark_pending_payment_as_failed(): void
    {
        $order = $this->createSampleOrder();
        $payment = $order->payments()->firstOrFail();

        $this->actingAs($this->admin, 'admin')
            ->post(route('admin.payments.fail', $payment), ['admin_note' => 'Bank transfer bounced'])
            ->assertRedirect();

        $this->assertSame(PaymentTransactionStatus::Failed, $payment->fresh()->status);
        $this->assertSame(PaymentStatus::Failed, $order->fresh()->payment_status);
    }

    private function createSampleOrder(): Order
    {
        $product = Product::factory()->published()->create(['regular_price' => 1200, 'stock_quantity' => 5]);
        $this->postJson(route('cart.items.store'), ['product_id' => $product->id, 'quantity' => 1]);
        $this->post(route('checkout.store'), [
            'customer_name' => 'Buyer',
            'customer_phone' => '01755667788',
            'division' => 'Dhaka',
            'district' => 'Dhaka',
            'upazila_thana' => 'Banani',
            'address_line' => 'Road 12',
            'shipping_zone' => 'inside_dhaka',
            'payment_method' => 'bank_transfer',
        ]);

        return Order::query()->latest('id')->firstOrFail();
    }
}
