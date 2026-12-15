<?php

namespace Database\Seeders;

use App\Models\Courier;
use Illuminate\Database\Seeder;

class CourierSeeder extends Seeder
{
    public function run(): void
    {
        $providers = [
            [
                'code' => 'manual',
                'name' => 'In-House / Manual Delivery',
                'is_active' => true,
                'is_configured' => true,
                'sandbox_mode' => false,
                'inside_dhaka_fee' => 70.00,
                'outside_dhaka_fee' => 130.00,
            ],
            [
                'code' => 'pathao',
                'name' => 'Pathao Courier',
                'is_active' => false,
                'is_configured' => false,
                'sandbox_mode' => true,
                'inside_dhaka_fee' => 70.00,
                'outside_dhaka_fee' => 130.00,
            ],
            [
                'code' => 'steadfast',
                'name' => 'Steadfast Courier',
                'is_active' => false,
                'is_configured' => false,
                'sandbox_mode' => true,
                'inside_dhaka_fee' => 70.00,
                'outside_dhaka_fee' => 120.00,
            ],
            [
                'code' => 'redx',
                'name' => 'RedX Delivery',
                'is_active' => false,
                'is_configured' => false,
                'sandbox_mode' => true,
                'inside_dhaka_fee' => 70.00,
                'outside_dhaka_fee' => 130.00,
            ],
        ];

        foreach ($providers as $provider) {
            Courier::query()->firstOrCreate(
                ['code' => $provider['code']],
                $provider,
            );
        }
    }
}
