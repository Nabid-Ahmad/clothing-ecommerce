<?php

namespace App\Http\Requests\Admin;

use App\Enums\CouponType;
use App\Models\Coupon;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class CouponRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'code' => strtoupper(trim((string) $this->input('code', ''))),
            'is_active' => $this->boolean('is_active'),
            'free_shipping' => $this->boolean('free_shipping'),
        ]);
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        /** @var Coupon|null $coupon */
        $coupon = $this->route('coupon');

        return [
            'code' => [
                'required', 'string', 'max:50', 'regex:/^[A-Z0-9_\-]+$/',
                Rule::unique('coupons', 'code')->ignore($coupon?->id),
            ],
            'name' => ['nullable', 'string', 'max:150'],
            'discount_type' => ['required', Rule::enum(CouponType::class)],
            'discount_value' => ['required', 'numeric', 'gt:0', 'max:10000000'],
            'max_discount_amount' => ['nullable', 'numeric', 'gt:0', 'max:10000000'],
            'min_order_amount' => ['nullable', 'numeric', 'min:0', 'max:10000000'],
            'free_shipping' => ['boolean'],
            'usage_limit' => ['nullable', 'integer', 'min:1', 'max:10000000'],
            'usage_limit_per_user' => ['nullable', 'integer', 'min:1', 'max:1000'],
            'starts_at' => ['nullable', 'date'],
            'expires_at' => ['nullable', 'date', 'after:starts_at'],
            'is_active' => ['boolean'],
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($this->input('discount_type') === CouponType::Percentage->value && (float) $this->input('discount_value') > 100) {
                    $validator->errors()->add('discount_value', 'A percentage discount cannot be more than 100.');
                }

                if ($this->input('discount_type') === CouponType::Fixed->value && $this->filled('max_discount_amount')) {
                    $validator->errors()->add('max_discount_amount', 'A maximum discount cap only applies to percentage coupons.');
                }
            },
        ];
    }
}
