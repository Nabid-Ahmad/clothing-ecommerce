<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'name',
    'code',
    'is_active',
    'is_configured',
    'sandbox_mode',
    'settings_json',
    'inside_dhaka_fee',
    'outside_dhaka_fee',
])]
class Courier extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'is_configured' => 'boolean',
            'sandbox_mode' => 'boolean',
            'settings_json' => 'encrypted:array',
            'inside_dhaka_fee' => 'decimal:2',
            'outside_dhaka_fee' => 'decimal:2',
        ];
    }

    /**
     * @return HasMany<Shipment, $this>
     */
    public function shipments(): HasMany
    {
        return $this->hasMany(Shipment::class);
    }

    /**
     * @return HasMany<CourierApiLog, $this>
     */
    public function apiLogs(): HasMany
    {
        return $this->hasMany(CourierApiLog::class)->latest('created_at');
    }
}
