<?php

namespace App\Http\Requests\Auth;

use App\Rules\BangladeshPhone;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

class CustomerRegisterRequest extends FormRequest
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
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:191', 'unique:users,email'],
            'phone' => ['nullable', 'string', new BangladeshPhone, 'unique:users,phone'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ];
    }
}
