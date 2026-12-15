@extends('layouts.storefront')

@section('title', 'Checkout')
@section('robots', 'noindex,nofollow')

@section('content')
    @php
        $insideFee = (float) ($storeSettings['shipping.inside_dhaka_fee'] ?? 70);
        $outsideFee = (float) ($storeSettings['shipping.outside_dhaka_fee'] ?? 130);
        $freeThreshold = (float) ($storeSettings['shipping.free_shipping_threshold'] ?? 2500);
    @endphp

    <div
        x-data="{
            locations: @js($locations),
            division: '{{ old('division', $defaultAddress?->division ?? 'Dhaka') }}',
            district: '{{ old('district', $defaultAddress?->district ?? 'Dhaka') }}',
            shippingZone: '{{ old('shipping_zone', 'inside_dhaka') }}',
            subtotal: {{ $cart['subtotal'] }},
            discount: {{ $cart['discount'] }},
            couponFreeShipping: @js((bool) ($cart['coupon']['free_shipping'] ?? false)),
            insideFee: {{ $insideFee }},
            outsideFee: {{ $outsideFee }},
            freeThreshold: {{ $freeThreshold }},
            get districts() {
                return this.locations[this.division] || [];
            },
            get shippingCost() {
                if (this.couponFreeShipping) return 0;
                if (this.freeThreshold > 0 && this.subtotal >= this.freeThreshold) return 0;
                return this.shippingZone === 'outside_dhaka' ? this.outsideFee : this.insideFee;
            },
            get grandTotal() {
                return Math.max(0, this.subtotal - this.discount) + this.shippingCost;
            }
        }"
        class="mx-auto max-w-[1360px] px-4 py-10 sm:px-6 lg:px-8"
    >
        <div class="flex items-center justify-between border-b border-zinc-200 pb-5">
            <h1 class="text-2xl font-semibold tracking-tight text-zinc-950 sm:text-3xl">Secure Checkout</h1>
            @guest('web')
                <p class="text-xs text-zinc-500">
                    Returning customer? <a href="{{ route('login') }}" class="font-semibold text-zinc-950 underline">Sign in</a>
                </p>
            @endguest
        </div>

        <form method="POST" action="{{ route('checkout.store') }}" class="mt-8 grid grid-cols-1 gap-10 lg:grid-cols-12">
            @csrf

            <div class="space-y-8 lg:col-span-7">
                {{-- Contact & Delivery Address --}}
                <section class="rounded-2xl border border-zinc-200 p-6">
                    <h2 class="text-base font-semibold text-zinc-950">1. Customer &amp; Delivery Information</h2>
                    <div class="mt-5 grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-medium uppercase tracking-wider text-zinc-500">Full Name *</label>
                            <input type="text" name="customer_name" value="{{ old('customer_name', $defaultAddress?->recipient_name ?? $customer?->name) }}" required class="mt-1.5 w-full rounded-lg border border-zinc-300 px-3.5 py-2.5 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-medium uppercase tracking-wider text-zinc-500">Mobile Number (BD) *</label>
                            <input type="text" name="customer_phone" value="{{ old('customer_phone', $defaultAddress?->phone ?? $customer?->phone) }}" placeholder="017XXXXXXXX" required class="mt-1.5 w-full rounded-lg border border-zinc-300 px-3.5 py-2.5 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-medium uppercase tracking-wider text-zinc-500">Email (Optional)</label>
                            <input type="email" name="customer_email" value="{{ old('customer_email', $customer?->email) }}" class="mt-1.5 w-full rounded-lg border border-zinc-300 px-3.5 py-2.5 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-medium uppercase tracking-wider text-zinc-500">Division *</label>
                            <select name="division" x-model="division" @change="district = districts[0] || ''" required class="mt-1.5 w-full rounded-lg border border-zinc-300 px-3.5 py-2.5 text-sm">
                                <template x-for="div in Object.keys(locations)" :key="div">
                                    <option :value="div" x-text="div"></option>
                                </template>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-medium uppercase tracking-wider text-zinc-500">District *</label>
                            <select name="district" x-model="district" required class="mt-1.5 w-full rounded-lg border border-zinc-300 px-3.5 py-2.5 text-sm">
                                <template x-for="dist in districts" :key="dist">
                                    <option :value="dist" x-text="dist"></option>
                                </template>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-medium uppercase tracking-wider text-zinc-500">Upazila / Thana *</label>
                            <input type="text" name="upazila_thana" value="{{ old('upazila_thana', $defaultAddress?->upazila_thana) }}" placeholder="e.g. Dhanmondi, Uttara" required class="mt-1.5 w-full rounded-lg border border-zinc-300 px-3.5 py-2.5 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-medium uppercase tracking-wider text-zinc-500">Postal Code</label>
                            <input type="text" name="postal_code" value="{{ old('postal_code', $defaultAddress?->postal_code) }}" class="mt-1.5 w-full rounded-lg border border-zinc-300 px-3.5 py-2.5 text-sm">
                        </div>
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-medium uppercase tracking-wider text-zinc-500">Full Delivery Address *</label>
                            <textarea name="address_line" rows="2" required placeholder="House, Road, Block, Flat, Landmark" class="mt-1.5 w-full rounded-lg border border-zinc-300 px-3.5 py-2.5 text-sm">{{ old('address_line', $defaultAddress?->address_line) }}</textarea>
                        </div>
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-medium uppercase tracking-wider text-zinc-500">Order Note (Optional)</label>
                            <input type="text" name="customer_note" value="{{ old('customer_note') }}" placeholder="Delivery timing or call instructions" class="mt-1.5 w-full rounded-lg border border-zinc-300 px-3.5 py-2.5 text-sm">
                        </div>
                    </div>
                </section>

                {{-- Shipping Zone --}}
                <section class="rounded-2xl border border-zinc-200 p-6">
                    <h2 class="text-base font-semibold text-zinc-950">2. Shipping Method</h2>
                    <div class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <label class="flex cursor-pointer items-center justify-between rounded-xl border border-zinc-200 p-4 has-[:checked]:border-zinc-950 has-[:checked]:bg-surface-subtle">
                            <span class="flex items-center gap-3">
                                <input type="radio" name="shipping_zone" value="inside_dhaka" x-model="shippingZone" class="h-4 w-4 text-zinc-950">
                                <span>
                                    <span class="block text-sm font-medium text-zinc-950">Inside Dhaka</span>
                                    <span class="block text-xs text-zinc-500">1–2 business days</span>
                                </span>
                            </span>
                            <span class="text-sm font-semibold tabular-nums">৳{{ number_format($insideFee, 0) }}</span>
                        </label>
                        <label class="flex cursor-pointer items-center justify-between rounded-xl border border-zinc-200 p-4 has-[:checked]:border-zinc-950 has-[:checked]:bg-surface-subtle">
                            <span class="flex items-center gap-3">
                                <input type="radio" name="shipping_zone" value="outside_dhaka" x-model="shippingZone" class="h-4 w-4 text-zinc-950">
                                <span>
                                    <span class="block text-sm font-medium text-zinc-950">Outside Dhaka</span>
                                    <span class="block text-xs text-zinc-500">2–4 business days</span>
                                </span>
                            </span>
                            <span class="text-sm font-semibold tabular-nums">৳{{ number_format($outsideFee, 0) }}</span>
                        </label>
                    </div>
                </section>

                {{-- Payment Method --}}
                <section class="rounded-2xl border border-zinc-200 p-6">
                    <h2 class="text-base font-semibold text-zinc-950">3. Payment Method</h2>
                    <div class="mt-4 space-y-3">
                        <label class="flex cursor-pointer items-center justify-between rounded-xl border border-zinc-200 p-4 has-[:checked]:border-zinc-950 has-[:checked]:bg-surface-subtle">
                            <span class="flex items-center gap-3">
                                <input type="radio" name="payment_method" value="cod" checked class="h-4 w-4 text-zinc-950">
                                <span>
                                    <span class="block text-sm font-semibold text-zinc-950">Cash on Delivery (COD)</span>
                                    <span class="block text-xs text-zinc-500">Pay in BDT cash when your parcel arrives.</span>
                                </span>
                            </span>
                            <span class="rounded-full bg-zinc-950 px-2.5 py-0.5 text-[10px] font-semibold uppercase text-white">Available</span>
                        </label>
                        <label class="flex cursor-pointer items-center justify-between rounded-xl border border-zinc-200 p-4 has-[:checked]:border-zinc-950 has-[:checked]:bg-surface-subtle">
                            <span class="flex items-center gap-3">
                                <input type="radio" name="payment_method" value="bank_transfer" class="h-4 w-4 text-zinc-950">
                                <span>
                                    <span class="block text-sm font-semibold text-zinc-950">Manual Bank Transfer</span>
                                    <span class="block text-xs text-zinc-500">Transfer directly and share your reference for verification.</span>
                                </span>
                            </span>
                            <span class="rounded-full bg-zinc-200 px-2.5 py-0.5 text-[10px] font-semibold uppercase text-zinc-800">Manual</span>
                        </label>
                        <p class="text-xs text-zinc-500">bKash, Nagad, Rocket &amp; SSLCommerz will appear once merchant API credentials are configured.</p>
                    </div>
                </section>
            </div>

            {{-- Order Summary --}}
            <div class="lg:col-span-5">
                <div class="sticky top-24 rounded-2xl border border-zinc-200 bg-surface-subtle p-6">
                    <h2 class="text-base font-semibold text-zinc-950">Order Summary</h2>
                    <ul class="mt-4 divide-y divide-zinc-200/80 text-sm">
                        @foreach ($cart['items'] as $item)
                            <li class="flex justify-between gap-3 py-3">
                                <div>
                                    <p class="font-medium text-zinc-900">{{ $item['product_name'] }} × {{ $item['quantity'] }}</p>
                                    @if ($item['variant_name'])
                                        <p class="text-xs text-zinc-500">{{ $item['variant_name'] }}</p>
                                    @endif
                                </div>
                                <span class="font-medium tabular-nums">৳{{ number_format($item['line_total'], 2) }}</span>
                            </li>
                        @endforeach
                    </ul>

                    <dl class="mt-4 space-y-2.5 border-t border-zinc-200 pt-4 text-sm">
                        <div class="flex justify-between">
                            <dt class="text-zinc-600">Subtotal</dt>
                            <dd class="font-medium tabular-nums">৳{{ number_format($cart['subtotal'], 2) }}</dd>
                        </div>
                        @if ($cart['discount'] > 0)
                            <div class="flex justify-between">
                                <dt class="text-zinc-600">Discount <span class="text-xs text-emerald-700">({{ $cart['coupon']['code'] }})</span></dt>
                                <dd class="font-medium tabular-nums text-emerald-700">−৳{{ number_format($cart['discount'], 2) }}</dd>
                            </div>
                        @endif
                        @if ($cart['coupon_error'])
                            <p class="text-xs text-rose-600">Coupon problem: {{ $cart['coupon_error'] }} <a href="{{ route('cart.index') }}" class="underline">Fix in your bag</a></p>
                        @endif
                        <div class="flex justify-between">
                            <dt class="text-zinc-600">Shipping</dt>
                            <dd class="font-medium tabular-nums" x-text="shippingCost > 0 ? $store.cart.formatMoney(shippingCost) : 'Free'"></dd>
                        </div>
                        <div class="flex justify-between border-t border-zinc-200 pt-3 text-base font-semibold text-zinc-950">
                            <dt>Total Payable</dt>
                            <dd class="tabular-nums" x-text="$store.cart.formatMoney(grandTotal)"></dd>
                        </div>
                    </dl>

                    <button type="submit" class="mt-6 w-full rounded-lg bg-zinc-950 py-3.5 text-sm font-semibold text-white transition hover:bg-zinc-800">
                        Place Order (Cash on Delivery)
                    </button>
                </div>
            </div>
        </form>
    </div>
@endsection

