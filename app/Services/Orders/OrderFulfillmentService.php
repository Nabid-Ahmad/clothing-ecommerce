<?php

namespace App\Services\Orders;

use App\Actions\Inventory\AdjustStockAction;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\PaymentTransactionStatus;
use App\Enums\StockMovementType;
use App\Enums\UserStatus;
use App\Enums\UserType;
use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Models\Product;
use App\Models\User;
use App\Notifications\OrderLifecycleNotification;
use App\Services\ActivityLogger;
use App\Services\Cart\CouponService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use InvalidArgumentException;

class OrderFulfillmentService
{
    public function __construct(
        private readonly AdjustStockAction $adjustStock,
        private readonly ActivityLogger $activityLogger,
        private readonly CouponService $couponService,
    ) {}

    public function transitionStatus(
        Order $order,
        OrderStatus $newStatus,
        ?User $actor = null,
        ?string $comment = null,
        bool $customerVisible = true,
        bool $restoreStockOnCancelOrReturn = true,
    ): Order {
        return DB::transaction(function () use (
            $order,
            $newStatus,
            $actor,
            $comment,
            $customerVisible,
            $restoreStockOnCancelOrReturn,
        ): Order {
            /** @var Order $locked */
            $locked = Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();
            $fromStatus = $locked->status;

            if ($fromStatus === $newStatus) {
                throw new InvalidArgumentException("Order is already in {$newStatus->label()} status.");
            }

            if (! $fromStatus->canTransitionTo($newStatus)) {
                throw new InvalidArgumentException(
                    "Invalid status transition from {$fromStatus->label()} to {$newStatus->label()}."
                );
            }

            $updates = ['status' => $newStatus];
            match ($newStatus) {
                OrderStatus::Confirmed => $updates['confirmed_at'] = $locked->confirmed_at ?? now(),
                OrderStatus::Shipped => $updates['shipped_at'] = $locked->shipped_at ?? now(),
                OrderStatus::Delivered => $updates['delivered_at'] = $locked->delivered_at ?? now(),
                OrderStatus::Cancelled => $updates['cancelled_at'] = $locked->cancelled_at ?? now(),
                default => null,
            };

            $locked->forceFill($updates)->save();

            if (
                $restoreStockOnCancelOrReturn
                && in_array($newStatus, [OrderStatus::Cancelled, OrderStatus::Returned], true)
            ) {
                $this->restoreStockIdempotently(
                    $locked,
                    $newStatus === OrderStatus::Returned ? StockMovementType::ReturnRestock : StockMovementType::OrderRestock,
                    $actor,
                );
            }

            if ($newStatus === OrderStatus::Delivered) {
                $this->settleCashOnDeliveryPayment($locked);
            }

            if (in_array($newStatus, [OrderStatus::Cancelled, OrderStatus::Returned], true)) {
                $this->reverseOrderStatistics($locked);
            }

            if ($newStatus === OrderStatus::Cancelled) {
                $this->couponService->release($locked);
            }

            if ($newStatus === OrderStatus::Cancelled && (float) $locked->paid_amount > 0) {
                $comment = trim(($comment ?? '').' [Refund required: customer already paid '.number_format((float) $locked->paid_amount, 2).']');
            }

            OrderStatusHistory::query()->create([
                'order_id' => $locked->id,
                'from_status' => $fromStatus->value,
                'to_status' => $newStatus->value,
                'comment' => $comment,
                'is_customer_visible' => $customerVisible,
                'changed_by' => $actor?->id,
                'created_at' => now(),
            ]);

            $this->activityLogger->log(
                logName: 'order',
                event: 'status_changed',
                description: "Order {$locked->order_number} changed from {$fromStatus->label()} to {$newStatus->label()}.",
                causer: $actor,
                subject: $locked,
                properties: [
                    'from' => $fromStatus->value,
                    'to' => $newStatus->value,
                    'comment' => $comment,
                ],
            );

            $eventName = match ($newStatus) {
                OrderStatus::Confirmed => 'confirmed',
                OrderStatus::Processing => 'processing',
                OrderStatus::Shipped => 'shipped',
                OrderStatus::Delivered => 'delivered',
                OrderStatus::Cancelled => 'cancelled',
                OrderStatus::Refunded => 'refunded',
                default => null,
            };

            if ($eventName !== null) {
                $this->notifyStakeholders($locked, $eventName, $comment);
            }

            return $locked->fresh(['items', 'statusHistories', 'payments', 'shipments.courier']);
        });
    }

    public function requestCustomerCancellation(Order $order, User $customer, string $reason): Order
    {
        if ($order->user_id !== $customer->id) {
            abort(403, 'Unauthorized order access.');
        }

        if (! $order->status->isCustomerCancellable()) {
            throw new InvalidArgumentException('This order can no longer be cancelled online. Please contact support.');
        }

        if ((float) $order->paid_amount > 0) {
            throw new InvalidArgumentException('This order has already been paid. Please contact support to cancel and request a refund.');
        }

        return $this->transitionStatus(
            order: $order,
            newStatus: OrderStatus::Cancelled,
            actor: $customer,
            comment: 'Customer cancellation: '.$reason,
            customerVisible: true,
            restoreStockOnCancelOrReturn: true,
        );
    }

    public function requestCustomerReturn(Order $order, User $customer, string $reason): Order
    {
        if ($order->user_id !== $customer->id) {
            abort(403, 'Unauthorized order access.');
        }

        if (! $order->status->isCustomerReturnable()) {
            throw new InvalidArgumentException('Only delivered orders are eligible for a return request.');
        }

        return $this->transitionStatus(
            order: $order,
            newStatus: OrderStatus::Returned,
            actor: $customer,
            comment: 'Customer return request: '.$reason,
            customerVisible: true,
            restoreStockOnCancelOrReturn: false,
        );
    }

    /**
     * Restore stock at most once per order using `stock_deducted_at` and `stock_restored_at` guards.
     */
    public function restoreStockIdempotently(Order $lockedOrder, StockMovementType $movementType, ?User $actor = null): bool
    {
        if ($lockedOrder->stock_deducted_at === null || $lockedOrder->stock_restored_at !== null) {
            return false;
        }

        $lockedOrder->load(['items.product', 'items.variant']);

        foreach ($lockedOrder->items as $item) {
            $product = $item->product;
            if ($product === null || ! $product->track_inventory) {
                continue;
            }

            $this->adjustStock->execute(
                product: $product,
                type: $movementType,
                quantity: $item->quantity,
                variant: $item->variant,
                actor: $actor,
                reason: "Restock from order {$lockedOrder->order_number}",
                referenceType: Order::class,
                referenceId: $lockedOrder->id,
            );
        }

        $lockedOrder->forceFill(['stock_restored_at' => now()])->save();

        return true;
    }

    /**
     * Restock a returned order after the admin has inspected the goods (idempotent).
     */
    public function restockReturnedOrder(Order $order, ?User $actor = null): bool
    {
        return DB::transaction(function () use ($order, $actor): bool {
            /** @var Order $locked */
            $locked = Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();

            if (! in_array($locked->status, [OrderStatus::Returned, OrderStatus::Refunded], true)) {
                throw new InvalidArgumentException('Only returned orders can be restocked.');
            }

            $restocked = $this->restoreStockIdempotently($locked, StockMovementType::ReturnRestock, $actor);

            if ($restocked) {
                OrderStatusHistory::query()->create([
                    'order_id' => $locked->id,
                    'from_status' => $locked->status->value,
                    'to_status' => $locked->status->value,
                    'comment' => 'Returned items inspected and restocked.',
                    'is_customer_visible' => false,
                    'changed_by' => $actor?->id,
                    'created_at' => now(),
                ]);
            }

            return $restocked;
        });
    }

    /**
     * Cash on Delivery is collected by the courier, so a delivered COD order counts as paid.
     */
    private function settleCashOnDeliveryPayment(Order $lockedOrder): void
    {
        if ($lockedOrder->payment_method !== PaymentMethod::Cod || $lockedOrder->payment_status === PaymentStatus::Paid) {
            return;
        }

        $lockedOrder->payments()
            ->where('gateway', PaymentMethod::Cod)
            ->whereIn('status', [PaymentTransactionStatus::Pending, PaymentTransactionStatus::Processing])
            ->get()
            ->each(fn ($payment) => $payment->update([
                'status' => PaymentTransactionStatus::Completed,
                'paid_at' => now(),
                'admin_note' => 'Cash collected on delivery.',
            ]));

        $lockedOrder->forceFill([
            'paid_amount' => $lockedOrder->grand_total,
            'due_amount' => 0,
            'payment_status' => PaymentStatus::Paid,
        ])->save();
    }

    /**
     * Cancelled and returned orders must not keep inflating sales and customer spending figures.
     */
    private function reverseOrderStatistics(Order $lockedOrder): void
    {
        $lockedOrder->loadMissing('items');

        foreach ($lockedOrder->items as $item) {
            $product = Product::query()->whereKey($item->product_id)->lockForUpdate()->first();
            $product?->forceFill(['sales_count' => max(0, (int) $product->sales_count - $item->quantity)])->save();
        }

        $profile = $lockedOrder->user?->customerProfile;
        if ($profile !== null) {
            $profile->forceFill([
                'total_orders_count' => max(0, (int) $profile->total_orders_count - 1),
                'total_spent' => max(0, round((float) $profile->total_spent - (float) $lockedOrder->grand_total, 2)),
            ])->save();
        }
    }

    public function notifyStakeholders(Order $order, string $event, ?string $note = null): void
    {
        $notification = new OrderLifecycleNotification($order, $event, $note);

        if ($order->user !== null) {
            $order->user->notify($notification);
        }

        if (in_array($event, ['placed', 'cancelled'], true)) {
            $admins = User::query()
                ->where('user_type', UserType::Admin)
                ->where('status', UserStatus::Active)
                ->get();

            if ($admins->isNotEmpty()) {
                Notification::send($admins, $notification);
            }
        }
    }
}
