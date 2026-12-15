<?php

namespace App\Services\Couriers;

use App\Models\Courier;
use App\Models\Order;
use App\Models\Shipment;

interface CourierDriverInterface
{
    public function code(): string;

    public function isConfigured(Courier $courier): bool;

    /**
     * @return array{
     *   success: bool,
     *   consignment_id: ?string,
     *   tracking_number: ?string,
     *   tracking_url: ?string,
     *   delivery_fee: ?float,
     *   endpoint: string,
     *   request: array<string, mixed>,
     *   response_status: ?int,
     *   response: array<string, mixed>,
     *   error: ?string
     * }
     */
    public function createConsignment(Courier $courier, Order $order, Shipment $shipment): array;
}
