<?php

namespace App\Services\Couriers;

use App\Models\Courier;
use App\Models\Order;
use App\Models\Shipment;
use Illuminate\Support\Str;

class ManualCourierDriver implements CourierDriverInterface
{
    public function code(): string
    {
        return 'manual';
    }

    public function isConfigured(Courier $courier): bool
    {
        return true;
    }

    public function createConsignment(Courier $courier, Order $order, Shipment $shipment): array
    {
        $tracking = $shipment->tracking_number ?: 'MAN-'.strtoupper(Str::random(8));

        return [
            'success' => true,
            'consignment_id' => $tracking,
            'tracking_number' => $tracking,
            'tracking_url' => null,
            'delivery_fee' => (float) $shipment->delivery_fee,
            'endpoint' => 'internal://manual-dispatch',
            'request' => ['order_number' => $order->order_number],
            'response_status' => 200,
            'response' => ['mode' => 'manual', 'tracking' => $tracking],
            'error' => null,
        ];
    }
}
