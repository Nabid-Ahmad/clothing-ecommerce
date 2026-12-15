<?php

namespace Database\Seeders;

use App\Enums\SettingType;
use App\Models\Setting;
use Illuminate\Database\Seeder;

class SettingsSeeder extends Seeder
{
    public function run(): void
    {
        $defaults = [
            ['group' => 'general', 'key' => 'site_name', 'value' => config('app.name', 'Clothing E-Commerce'), 'type' => SettingType::String],
            ['group' => 'general', 'key' => 'support_email', 'value' => 'support@example.com', 'type' => SettingType::String],
            ['group' => 'general', 'key' => 'support_phone', 'value' => '01700000000', 'type' => SettingType::String],
            ['group' => 'store', 'key' => 'currency_code', 'value' => 'BDT', 'type' => SettingType::String],
            ['group' => 'store', 'key' => 'currency_symbol', 'value' => '৳', 'type' => SettingType::String],
            ['group' => 'store', 'key' => 'guest_checkout_enabled', 'value' => '1', 'type' => SettingType::Boolean],
            ['group' => 'store', 'key' => 'tax_inclusive', 'value' => '1', 'type' => SettingType::Boolean],
            ['group' => 'shipping', 'key' => 'inside_dhaka_fee', 'value' => '70', 'type' => SettingType::Integer],
            ['group' => 'shipping', 'key' => 'outside_dhaka_fee', 'value' => '130', 'type' => SettingType::Integer],
            ['group' => 'shipping', 'key' => 'free_shipping_threshold', 'value' => '2500', 'type' => SettingType::Integer],
            ['group' => 'seo', 'key' => 'default_meta_title', 'value' => 'Premium Clothing Store Bangladesh', 'type' => SettingType::String],
            ['group' => 'seo', 'key' => 'default_meta_description', 'value' => 'Shop modern minimal apparel online with fast delivery across Bangladesh.', 'type' => SettingType::String],
        ];

        foreach ($defaults as $setting) {
            Setting::query()->firstOrCreate(
                ['group' => $setting['group'], 'key' => $setting['key']],
                ['value' => $setting['value'], 'type' => $setting['type']],
            );
        }
    }
}
