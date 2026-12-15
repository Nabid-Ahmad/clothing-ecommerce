<?php

namespace App\Services;

use App\Enums\SettingType;
use App\Models\Setting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;

class SettingsService
{
    public const CACHE_KEY = 'settings:all';

    /**
     * @return array<string, mixed>
     */
    public function all(): array
    {
        /** @var array<string, mixed> $settings */
        $settings = Cache::remember(self::CACHE_KEY, now()->addHours(24), function (): array {
            $result = [];

            foreach (Setting::query()->get() as $setting) {
                $result["{$setting->group}.{$setting->key}"] = $this->castValue($setting);
            }

            return $result;
        });

        return $settings;
    }

    public function get(string $key, mixed $default = null): mixed
    {
        $all = $this->all();

        return array_key_exists($key, $all) ? $all[$key] : $default;
    }

    public function set(string $group, string $key, mixed $value, SettingType $type = SettingType::String): Setting
    {
        $storedValue = match ($type) {
            SettingType::Boolean => $value ? '1' : '0',
            SettingType::Integer => (string) (int) $value,
            SettingType::Json => json_encode($value, JSON_THROW_ON_ERROR),
            SettingType::Encrypted => $value !== null ? Crypt::encryptString((string) $value) : null,
            SettingType::String => $value !== null ? (string) $value : null,
        };

        $setting = Setting::query()->updateOrCreate(
            ['group' => $group, 'key' => $key],
            ['value' => $storedValue, 'type' => $type],
        );

        $this->clearCache();

        return $setting;
    }

    public function clearCache(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    private function castValue(Setting $setting): mixed
    {
        if ($setting->value === null) {
            return null;
        }

        return match ($setting->type) {
            SettingType::Boolean => in_array(strtolower($setting->value), ['1', 'true', 'yes'], true),
            SettingType::Integer => (int) $setting->value,
            SettingType::Json => json_decode($setting->value, true),
            SettingType::Encrypted => Crypt::decryptString($setting->value),
            SettingType::String => $setting->value,
        };
    }
}
