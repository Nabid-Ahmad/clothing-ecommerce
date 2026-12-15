<?php

namespace App\Services\Payments;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\PaymentTransactionStatus;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use App\Models\WebhookLog;
use App\Services\ActivityLogger;
use App\Services\Orders\OrderFulfillmentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

class PaymentService
{
    public function __construct(
        private readonly PaymentGatewayManager $gatewayManager,
        private readonly OrderFulfillmentService $fulfillmentService,
        private readonly ActivityLogger $activityLogger,
    ) {}

    public function createInitialPayment(Order $order, PaymentMethod $method): Payment
    {
        return Payment::query()->create([
            'order_id' => $order->id,
            'gateway' => $method,
            'merchant_reference' => 'PAY-'.$order->order_number.'-'.strtoupper(Str::random(4)),
            'amount' => $order->grand_total,
            'currency' => $order->currency,
            'status' => PaymentTransactionStatus::Pending,
        ]);
    }

    public function verifyManualPayment(
        Payment $payment,
        ?string $transactionId,
        ?float $verifiedAmount,
        ?User $actor,
        ?string $note = null,
    ): Payment {
        return DB::transaction(function () use ($payment, $transactionId, $verifiedAmount, $actor, $note): Payment {
            /** @var Payment $lockedPayment */
            $lockedPayment = Payment::query()->whereKey($payment->id)->lockForUpdate()->firstOrFail();

            if ($lockedPayment->status === PaymentTransactionStatus::Completed) {
                throw new InvalidArgumentException('This payment transaction has already been verified.');
            }

            /** @var Order $lockedOrder */
            $lockedOrder = Order::query()->whereKey($lockedPayment->order_id)->lockForUpdate()->firstOrFail();
            $amount = $verifiedAmount !== null && $verifiedAmount > 0 ? $verifiedAmount : (float) $lockedPayment->amount;

            $lockedPayment->update([
                'transaction_id' => $transactionId ?: $lockedPayment->transaction_id,
                'amount' => $amount,
                'status' => PaymentTransactionStatus::Completed,
                'verified_by' => $actor?->id,
                'admin_note' => $note,
                'paid_at' => now(),
            ]);

            $this->recalculateOrderPaymentTotals($lockedOrder);

            $this->activityLogger->log(
                logName: 'payment',
                event: 'verified',
                description: "Verified payment {$lockedPayment->merchant_reference} (BDT {$amount}) for order {$lockedOrder->order_number}.",
                causer: $actor,
                subject: $lockedPayment,
            );

            $this->fulfillmentService->notifyStakeholders($lockedOrder->fresh(), 'payment_verified', $note);

            return $lockedPayment->fresh();
        });
    }

    public function markFailed(Payment $payment, ?User $actor = null, ?string $reason = null): Payment
    {
        return DB::transaction(function () use ($payment, $actor, $reason): Payment {
            /** @var Payment $lockedPayment */
            $lockedPayment = Payment::query()->whereKey($payment->id)->lockForUpdate()->firstOrFail();

            if ($lockedPayment->status === PaymentTransactionStatus::Completed) {
                throw new InvalidArgumentException('Cannot mark a completed payment as failed.');
            }

            /** @var Order $lockedOrder */
            $lockedOrder = Order::query()->whereKey($lockedPayment->order_id)->lockForUpdate()->firstOrFail();

            $lockedPayment->update([
                'status' => PaymentTransactionStatus::Failed,
                'admin_note' => $reason,
            ]);

            $this->recalculateOrderPaymentTotals($lockedOrder);

            $this->activityLogger->log(
                logName: 'payment',
                event: 'failed',
                description: "Marked payment {$lockedPayment->merchant_reference} as failed.",
                causer: $actor,
                subject: $lockedPayment,
            );

            return $lockedPayment->fresh();
        });
    }

    public function markRefunded(Payment $payment, ?User $actor = null, ?string $note = null): Payment
    {
        return DB::transaction(function () use ($payment, $actor, $note): Payment {
            /** @var Payment $lockedPayment */
            $lockedPayment = Payment::query()->whereKey($payment->id)->lockForUpdate()->firstOrFail();

            if ($lockedPayment->status !== PaymentTransactionStatus::Completed) {
                throw new InvalidArgumentException('Only completed payments can be refunded.');
            }

            /** @var Order $lockedOrder */
            $lockedOrder = Order::query()->whereKey($lockedPayment->order_id)->lockForUpdate()->firstOrFail();

            $lockedPayment->update([
                'status' => PaymentTransactionStatus::Refunded,
                'admin_note' => $note,
                'refunded_at' => now(),
            ]);

            $this->recalculateOrderPaymentTotals($lockedOrder);

            $this->activityLogger->log(
                logName: 'payment',
                event: 'refunded',
                description: "Refunded payment {$lockedPayment->merchant_reference} for order {$lockedOrder->order_number}.",
                causer: $actor,
                subject: $lockedPayment,
            );

            $this->fulfillmentService->notifyStakeholders($lockedOrder->fresh(), 'refunded', $note);

            return $lockedPayment->fresh();
        });
    }

    /**
     * Idempotent, signature-verified webhook processor.
     *
     * @return array{http_status: int, status: string, message: string}
     */
    public function handleWebhook(string $provider, Request $request): array
    {
        try {
            $driver = $this->gatewayManager->driver($provider);
        } catch (InvalidArgumentException) {
            return ['http_status' => 404, 'status' => 'ignored', 'message' => 'Unknown provider.'];
        }

        $verification = $driver->verifyCallback($request);

        $log = WebhookLog::query()->create([
            'provider' => $provider,
            'event_type' => (string) $request->input('event', 'payment_callback'),
            'external_id' => $verification['transaction_id'] ?? $verification['merchant_reference'],
            'signature_valid' => $verification['valid'],
            'payload_json' => $request->all(),
            'status' => $verification['valid'] ? 'processing' : 'rejected',
            'error_message' => $verification['error'],
            'created_at' => now(),
        ]);

        if (! $verification['valid']) {
            return ['http_status' => 401, 'status' => 'rejected', 'message' => (string) ($verification['error'] ?? 'Invalid signature.')];
        }

        return DB::transaction(function () use ($verification, $log, $request): array {
            $payment = Payment::query()
                ->where('merchant_reference', $verification['merchant_reference'])
                ->lockForUpdate()
                ->first();

            if ($payment === null) {
                $log->update(['status' => 'not_found', 'error_message' => 'Payment reference not found.', 'processed_at' => now()]);

                return ['http_status' => 404, 'status' => 'not_found', 'message' => 'Payment reference not found.'];
            }

            // Idempotency guard: prevent duplicate completion
            if ($payment->status === PaymentTransactionStatus::Completed) {
                $log->update(['status' => 'duplicate_ignored', 'processed_at' => now()]);

                return ['http_status' => 200, 'status' => 'duplicate_ignored', 'message' => 'Payment already processed.'];
            }

            /** @var Order $order */
            $order = Order::query()->whereKey($payment->order_id)->lockForUpdate()->firstOrFail();

            if ($verification['status'] === 'completed' || $verification['status'] === 'success') {
                // Server-side amount integrity check
                if ($verification['amount'] === null || abs($verification['amount'] - (float) $payment->amount) > 0.01) {
                    $log->update(['status' => 'amount_mismatch', 'error_message' => 'Callback amount mismatch.', 'processed_at' => now()]);

                    return ['http_status' => 422, 'status' => 'amount_mismatch', 'message' => 'Payment amount mismatch.'];
                }

                $payment->update([
                    'transaction_id' => $verification['transaction_id'],
                    'status' => PaymentTransactionStatus::Completed,
                    'gateway_payload' => $request->all(),
                    'paid_at' => now(),
                ]);

                $this->recalculateOrderPaymentTotals($order);
                $this->fulfillmentService->notifyStakeholders($order->fresh(), 'payment_verified');
            } elseif ($verification['status'] === 'failed' || $verification['status'] === 'cancelled') {
                $payment->update([
                    'status' => $verification['status'] === 'cancelled'
                        ? PaymentTransactionStatus::Cancelled
                        : PaymentTransactionStatus::Failed,
                    'gateway_payload' => $request->all(),
                ]);

                $this->recalculateOrderPaymentTotals($order);
            }

            $log->update(['status' => 'processed', 'processed_at' => now()]);

            return ['http_status' => 200, 'status' => 'processed', 'message' => 'Webhook processed.'];
        });
    }

    private function recalculateOrderPaymentTotals(Order $lockedOrder): void
    {
        $paidAmount = (float) Payment::query()
            ->where('order_id', $lockedOrder->id)
            ->where('status', PaymentTransactionStatus::Completed)
            ->sum('amount');

        $hasRefunded = Payment::query()
            ->where('order_id', $lockedOrder->id)
            ->where('status', PaymentTransactionStatus::Refunded)
            ->exists();

        $hasFailed = Payment::query()
            ->where('order_id', $lockedOrder->id)
            ->where('status', PaymentTransactionStatus::Failed)
            ->exists();

        $grandTotal = (float) $lockedOrder->grand_total;
        $due = max(0.0, round($grandTotal - $paidAmount, 2));

        $paymentStatus = match (true) {
            $paidAmount >= $grandTotal && $grandTotal > 0 => PaymentStatus::Paid,
            $paidAmount > 0 => PaymentStatus::PartiallyPaid,
            $hasRefunded => PaymentStatus::Refunded,
            $hasFailed => PaymentStatus::Failed,
            default => PaymentStatus::Unpaid,
        };

        $lockedOrder->forceFill([
            'paid_amount' => round($paidAmount, 2),
            'due_amount' => $due,
            'payment_status' => $paymentStatus,
        ])->save();

        if ($paymentStatus === PaymentStatus::Refunded && $lockedOrder->status->canTransitionTo(OrderStatus::Refunded)) {
            $lockedOrder->forceFill(['status' => OrderStatus::Refunded])->save();
        }
    }
}
