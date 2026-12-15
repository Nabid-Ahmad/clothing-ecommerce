<?php

namespace App\Http\Requests\Storefront;

use App\Rules\BangladeshPhone;
use Illuminate\Foundation\Http\FormRequest;

class CustomerAddressRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->filled('phone')) {
            $this->merge([
                'phone' => BangladeshPhone::normalize((string) $this->input('phone')),
            ]);
        }
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'label' => ['required', 'string', 'max:50'],
            'recipient_name' => ['required', 'string', 'max:150'],
            'phone' => ['required', 'string', new BangladeshPhone],
            'division' => ['required', 'string', 'max:80'],
            'district' => ['required', 'string', 'max:80'],
            'upazila_thana' => ['required', 'string', 'max:100'],
            'postal_code' => ['nullable', 'string', 'max:20'],
            'address_line' => ['required', 'string', 'max:500'],
            'is_default_shipping' => ['nullable', 'boolean'],
        ];
    }
}
