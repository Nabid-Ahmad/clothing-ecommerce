<?php

namespace App\Notifications;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class OrderLifecycleNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly Order $order,
        public readonly string $event,
        public readonly ?string $note = null,
    ) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'order_id' => $this->order->id,
            'order_number' => $this->order->order_number,
            'event' => $this->event,
            'status' => $this->order->status->value,
            'payment_status' => $this->order->payment_status->value,
            'grand_total' => (float) $this->order->grand_total,
            'title' => $this->title(),
            'message' => $this->message(),
            'note' => $this->note,
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject("{$this->title()} — {$this->order->order_number}")
            ->line($this->message())
            ->line('Order Total: BDT '.number_format((float) $this->order->grand_total, 2));
    }

    /**
     * Clean extension point for future Bangladesh SMS gateway providers (no credentials hardcoded).
     *
     * @return array{phone: string, message: string}
     */
    public function toSmsPayload(): array
    {
        return [
            'phone' => $this->order->customer_phone,
            'message' => "{$this->title()} ({$this->order->order_number}). Total: BDT ".number_format((float) $this->order->grand_total, 2),
        ];
    }

    private function title(): string
    {
        return match ($this->event) {
            'placed' => 'Order Placed',
            'confirmed' => 'Order Confirmed',
            'payment_verified' => 'Payment Verified',
            'processing' => 'Order Processing',
            'shipped' => 'Order Shipped',
            'delivered' => 'Order Delivered',
            'cancelled' => 'Order Cancelled',
            'refunded' => 'Refund Processed',
            default => 'Order Updated',
        };
    }

    private function message(): string
    {
        return match ($this->event) {
            'placed' => "Order {$this->order->order_number} has been placed successfully.",
            'confirmed' => "Order {$this->order->order_number} has been confirmed.",
            'payment_verified' => "Payment for order {$this->order->order_number} has been verified.",
            'processing' => "Order {$this->order->order_number} is now being prepared.",
            'shipped' => "Order {$this->order->order_number} has been handed over to the courier.",
            'delivered' => "Order {$this->order->order_number} has been delivered.",
            'cancelled' => "Order {$this->order->order_number} was cancelled.",
            'refunded' => "A refund has been processed for order {$this->order->order_number}.",
            default => "Order {$this->order->order_number} status updated to {$this->order->status->label()}.",
        };
    }
}
