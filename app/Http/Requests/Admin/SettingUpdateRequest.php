<?php

namespace App\Http\Requests\Admin;

use App\Enums\SettingType;
use App\Models\Setting;
use Illuminate\Foundation\Http\FormRequest;

class SettingUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Only existing, plainly editable settings are accepted; rules follow each setting's type.
     *
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        $rules = ['settings' => ['required', 'array']];

        foreach (Setting::query()->get() as $setting) {
            $field = "settings.{$setting->group}.{$setting->key}";

            $rules[$field] = match ($setting->type) {
                SettingType::Boolean => ['nullable', 'boolean'],
                SettingType::Integer => ['nullable', 'integer', 'min:0', 'max:10000000'],
                SettingType::String => ['nullable', 'string', 'max:500'],
                default => ['prohibited'],
            };
        }

        return $rules;
    }
}
