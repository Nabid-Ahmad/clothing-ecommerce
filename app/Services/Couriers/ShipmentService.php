<?php

namespace App\Services\Couriers;

use App\Enums\OrderStatus;
use App\Enums\ShipmentStatus;
use App\Models\Courier;
use App\Models\CourierApiLog;
use App\Models\Order;
use App\Models\Shipment;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Services\Orders\OrderFulfillmentService;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use RuntimeException;

class ShipmentService
{
    public function __construct(
        private readonly CourierManager $courierManager,
        private readonly OrderFulfillmentService $fulfillmentService,
        private readonly ActivityLogger $activityLogger,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function createShipment(Order $order, Courier $courier, array $data, ?User $actor = null): Shipment
    {
        if (! $courier->is_active) {
            throw new InvalidArgumentException("{$courier->name} is currently disabled.");
        }

        $isReturn = (bool) ($data['is_return'] ?? false);
        $idempotencyKey = (string) ($data['idempotency_key'] ?? "{$order->order_number}-{$courier->code}-".($isReturn ? 'ret' : 'fwd').'-'.now()->format('YmdH'));

        $existing = Shipment::query()->where('idempotency_key', $idempotencyKey)->first();
        if ($existing !== null) {
            return $existing;
        }

        $driver = $this->courierManager->driver($courier->code);

        $shipment = Shipment::query()->create([
            'order_id' => $order->id,
            'courier_id' => $courier->id,
            'idempotency_key' => $idempotencyKey,
            'tracking_number' => $data['tracking_number'] ?? null,
            'cod_amount' => isset($data['cod_amount']) ? (float) $data['cod_amount'] : (float) $order->due_amount,
            'delivery_fee' => isset($data['delivery_fee']) ? (float) $data['delivery_fee'] : (float) $order->shipping_cost,
            'status' => ShipmentStatus::Pending,
            'is_return' => $isReturn,
        ]);

        $result = $driver->createConsignment($courier, $order, $shipment);

        CourierApiLog::query()->create([
            'courier_id' => $courier->id,
            'shipment_id' => $shipment->id,
            'order_id' => $order->id,
            'action' => 'create_consignment',
            'endpoint' => $result['endpoint'],
            'request_payload' => $result['request'],
            'response_status' => $result['response_status'],
            'response_payload' => $result['response'],
            'is_success' => $result['success'],
            'error_message' => $result['error'],
            'created_at' => now(),
        ]);

        if (! $result['success']) {
            $shipment->update([
                'status' => ShipmentStatus::Failed,
                'failure_reason' => $result['error'],
                'courier_response_json' => $result['response'],
            ]);

            throw new RuntimeException($result['error'] ?? 'Courier booking failed.');
        }

        $shipment->update([
            'consignment_id' => $result['consignment_id'],
            'tracking_number' => $result['tracking_number'],
            'tracking_url' => $result['tracking_url'],
            'delivery_fee' => $result['delivery_fee'] ?? $shipment->delivery_fee,
            'status' => ShipmentStatus::Booked,
            'courier_response_json' => $result['response'],
            'shipped_at' => now(),
        ]);

        if (! $isReturn && $order->status->canTransitionTo(OrderStatus::Shipped)) {
            $this->fulfillmentService->transitionStatus(
                order: $order,
                newStatus: OrderStatus::Shipped,
                actor: $actor,
                comment: "Dispatched via {$courier->name} (Tracking: {$shipment->tracking_number}).",
            );
        }

        $this->activityLogger->log(
            logName: 'shipment',
            event: 'created',
            description: "Booked shipment {$shipment->tracking_number} via {$courier->name} for order {$order->order_number}.",
            causer: $actor,
            subject: $shipment,
        );

        return $shipment->fresh(['courier', 'order']);
    }

    public function updateStatus(Shipment $shipment, ShipmentStatus $status, ?string $failureReason = null, ?User $actor = null): Shipment
    {
        return DB::transaction(function () use ($shipment, $status, $failureReason, $actor): Shipment {
            $shipment->update([
                'status' => $status,
                'failure_reason' => $status === ShipmentStatus::Failed ? $failureReason : $shipment->failure_reason,
                'delivered_at' => $status === ShipmentStatus::Delivered ? now() : $shipment->delivered_at,
            ]);

            $order = $shipment->order;
            if ($status === ShipmentStatus::Delivered && $order->status->canTransitionTo(OrderStatus::Delivered)) {
                $this->fulfillmentService->transitionStatus($order, OrderStatus::Delivered, $actor, 'Marked delivered by courier shipment update.');
            } elseif ($status === ShipmentStatus::Returned && $order->status->canTransitionTo(OrderStatus::Returned)) {
                $this->fulfillmentService->transitionStatus($order, OrderStatus::Returned, $actor, 'Returned to merchant by courier.');
            }

            return $shipment->fresh();
        });
    }
}
