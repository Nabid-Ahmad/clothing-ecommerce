<?php

namespace App\Http\Requests\Storefront;

use App\Rules\BangladeshPhone;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CheckoutRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->filled('customer_phone')) {
            $this->merge([
                'customer_phone' => BangladeshPhone::normalize((string) $this->input('customer_phone')),
            ]);
        }
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'customer_name' => ['required', 'string', 'max:150'],
            'customer_email' => ['nullable', 'email', 'max:191'],
            'customer_phone' => ['required', 'string', new BangladeshPhone],
            'division' => ['required', 'string', 'max:80'],
            'district' => ['required', 'string', 'max:80'],
            'upazila_thana' => ['required', 'string', 'max:100'],
            'postal_code' => ['nullable', 'string', 'max:20'],
            'address_line' => ['required', 'string', 'max:500'],
            'shipping_zone' => ['required', Rule::in(['inside_dhaka', 'outside_dhaka'])],
            'payment_method' => ['required', Rule::in(['cod', 'bank_transfer'])],
            'customer_note' => ['nullable', 'string', 'max:500'],
        ];
    }
}
