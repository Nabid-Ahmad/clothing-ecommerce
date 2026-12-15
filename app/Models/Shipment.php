<?php

namespace App\Models;

use App\Enums\ShipmentStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'order_id',
    'courier_id',
    'idempotency_key',
    'consignment_id',
    'tracking_number',
    'tracking_url',
    'cod_amount',
    'delivery_fee',
    'status',
    'is_return',
    'failure_reason',
    'courier_response_json',
    'shipped_at',
    'delivered_at',
])]
class Shipment extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => ShipmentStatus::class,
            'cod_amount' => 'decimal:2',
            'delivery_fee' => 'decimal:2',
            'is_return' => 'boolean',
            'courier_response_json' => 'array',
            'shipped_at' => 'datetime',
            'delivered_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Order, $this>
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /**
     * @return BelongsTo<Courier, $this>
     */
    public function courier(): BelongsTo
    {
        return $this->belongsTo(Courier::class);
    }
}
