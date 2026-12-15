<?php

namespace App\Http\Requests\Admin;

use App\Enums\AttributeDisplayType;
use App\Models\Attribute;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AttributeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        /** @var Attribute|null $attribute */
        $attribute = $this->route('attribute');

        return [
            'name' => ['required', 'string', 'max:100'],
            'slug' => [
                'nullable',
                'string',
                'max:100',
                Rule::unique('attributes', 'slug')->ignore($attribute?->id),
            ],
            'display_type' => ['required', Rule::enum(AttributeDisplayType::class)],
            'is_variation' => ['nullable', 'boolean'],
            'is_filterable' => ['nullable', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
        ];
    }
}
