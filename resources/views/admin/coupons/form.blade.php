@extends('layouts.admin')

@section('title', $coupon->exists ? 'Edit Coupon' : 'New Coupon')
@section('breadcrumb', 'Sales / Coupons / '.($coupon->exists ? 'Edit' : 'Create'))

@php
    $input = 'mt-1.5 w-full rounded-lg border border-zinc-200 px-3.5 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950';
    $label = 'block text-xs font-medium uppercase tracking-wider text-zinc-500';
@endphp

@section('content')
    <x-admin.page-header :title="$coupon->exists ? 'Edit Coupon' : 'Create Coupon'" subtitle="Set the discount, limits and validity window.">
        <x-slot:actions>
            <a href="{{ route('admin.coupons.index') }}" class="rounded-lg border border-zinc-200 px-3.5 py-2 text-sm font-medium hover:bg-zinc-50 dark:border-zinc-800 dark:hover:bg-zinc-800">Back to Coupons</a>
        </x-slot:actions>
    </x-admin.page-header>

    <form method="POST" action="{{ $coupon->exists ? route('admin.coupons.update', $coupon) : route('admin.coupons.store') }}" class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        @csrf
        @if ($coupon->exists)
            @method('PUT')
        @endif

        <div class="space-y-6 lg:col-span-2">
            <x-admin.card title="Discount">
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label class="{{ $label }}">Code *</label>
                        <input type="text" name="code" value="{{ old('code', $coupon->code) }}" required maxlength="50" class="{{ $input }} font-mono uppercase">
                    </div>
                    <div>
                        <label class="{{ $label }}">Internal Name</label>
                        <input type="text" name="name" value="{{ old('name', $coupon->name) }}" maxlength="150" class="{{ $input }}">
                    </div>
                    <div>
                        <label class="{{ $label }}">Type *</label>
                        <select name="discount_type" class="{{ $input }}">
                            @foreach ($types as $type)
                                <option value="{{ $type->value }}" @selected(old('discount_type', $coupon->discount_type?->value) === $type->value)>{{ $type->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="{{ $label }}">Value *</label>
                        <input type="number" step="0.01" min="0.01" name="discount_value" value="{{ old('discount_value', $coupon->discount_value) }}" required class="{{ $input }}">
                    </div>
                    <div>
                        <label class="{{ $label }}">Max Discount (percentage only)</label>
                        <input type="number" step="0.01" min="0.01" name="max_discount_amount" value="{{ old('max_discount_amount', $coupon->max_discount_amount) }}" class="{{ $input }}">
                    </div>
                    <div>
                        <label class="{{ $label }}">Minimum Order Amount</label>
                        <input type="number" step="0.01" min="0" name="min_order_amount" value="{{ old('min_order_amount', $coupon->min_order_amount ?? 0) }}" class="{{ $input }}">
                    </div>
                </div>
                <label class="mt-4 flex items-center gap-2 text-sm">
                    <input type="checkbox" name="free_shipping" value="1" @checked(old('free_shipping', $coupon->free_shipping)) class="h-4 w-4 rounded">
                    <span>Also give free shipping</span>
                </label>
            </x-admin.card>

            <x-admin.card title="Limits & Validity">
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label class="{{ $label }}">Total Usage Limit</label>
                        <input type="number" min="1" name="usage_limit" value="{{ old('usage_limit', $coupon->usage_limit) }}" placeholder="Unlimited" class="{{ $input }}">
                    </div>
                    <div>
                        <label class="{{ $label }}">Limit Per Customer</label>
                        <input type="number" min="1" name="usage_limit_per_user" value="{{ old('usage_limit_per_user', $coupon->usage_limit_per_user) }}" placeholder="Unlimited" class="{{ $input }}">
                    </div>
                    <div>
                        <label class="{{ $label }}">Starts At</label>
                        <input type="datetime-local" name="starts_at" value="{{ old('starts_at', $coupon->starts_at?->format('Y-m-d\TH:i')) }}" class="{{ $input }}">
                    </div>
                    <div>
                        <label class="{{ $label }}">Expires At</label>
                        <input type="datetime-local" name="expires_at" value="{{ old('expires_at', $coupon->expires_at?->format('Y-m-d\TH:i')) }}" class="{{ $input }}">
                    </div>
                </div>
            </x-admin.card>
        </div>

        <div class="space-y-6">
            <x-admin.card title="Status">
                <label class="flex items-center gap-2 text-sm">
                    <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $coupon->is_active)) class="h-4 w-4 rounded">
                    <span>Coupon is active</span>
                </label>
                @if ($coupon->exists)
                    <p class="mt-3 text-xs text-zinc-500">Used {{ $coupon->used_count }} time(s).</p>
                @endif
                <button type="submit" class="mt-4 w-full rounded-lg bg-zinc-950 py-2.5 text-sm font-semibold text-white dark:bg-white dark:text-zinc-950">{{ $coupon->exists ? 'Save Coupon' : 'Create Coupon' }}</button>
            </x-admin.card>
        </div>
    </form>
@endsection
