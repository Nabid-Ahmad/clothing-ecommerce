@extends('layouts.storefront')

@section('title', 'Shopping Bag')
@section('robots', 'noindex,nofollow')

@section('content')
    <div class="mx-auto max-w-[1360px] px-4 py-10 sm:px-6 lg:px-8">
        <h1 class="text-3xl font-semibold tracking-tight text-zinc-950">Shopping Bag</h1>

        @if ($cart['items'] === [])
            <div class="mt-10 rounded-2xl border border-dashed border-zinc-300 bg-surface-subtle p-14 text-center">
                <p class="text-base font-medium text-zinc-900">Your shopping bag is currently empty.</p>
                <a href="{{ route('shop.index') }}" class="mt-5 inline-block rounded-lg bg-zinc-950 px-6 py-3 text-xs font-semibold text-white">Continue Shopping</a>
            </div>
        @else
            <div class="mt-8 grid grid-cols-1 gap-10 lg:grid-cols-12">
                <div class="lg:col-span-8">
                    <div class="divide-y divide-zinc-200 border-t border-b border-zinc-200">
                        @foreach ($cart['items'] as $item)
                            <div class="flex gap-5 py-6">
                                <div class="h-28 w-22 shrink-0 overflow-hidden rounded-lg bg-surface-subtle">
                                    @if ($item['image_url'])
                                        <img src="{{ $item['image_url'] }}" alt="{{ $item['product_name'] }}" class="h-full w-full object-cover">
                                    @endif
                                </div>
                                <div class="flex flex-1 flex-col">
                                    <div class="flex items-start justify-between gap-4">
                                        <div>
                                            <a href="{{ route('product.show', $item['product_slug']) }}" class="text-sm font-semibold text-zinc-950 hover:underline">{{ $item['product_name'] }}</a>
                                            @if ($item['variant_name'])
                                                <p class="mt-0.5 text-xs text-zinc-500">{{ $item['variant_name'] }}</p>
                                            @endif
                                            <p class="mt-0.5 font-mono text-[11px] text-zinc-400">SKU: {{ $item['sku'] }}</p>
                                        </div>
                                        <span class="text-sm font-semibold tabular-nums text-zinc-950">৳{{ number_format($item['line_total'], 2) }}</span>
                                    </div>

                                    <div class="mt-auto flex items-center justify-between pt-4">
                                        <form method="POST" action="{{ route('cart.items.update', $item['id']) }}" class="inline-flex items-center gap-2">
                                            @csrf
                                            @method('PATCH')
                                            <input type="number" name="quantity" min="1" max="99" value="{{ $item['quantity'] }}" class="w-16 rounded-md border border-zinc-300 px-2 py-1 text-center text-xs tabular-nums">
                                            <button type="submit" class="rounded-md border border-zinc-300 px-2.5 py-1 text-xs font-medium hover:bg-zinc-50">Update</button>
                                        </form>

                                        <form method="POST" action="{{ route('cart.items.destroy', $item['id']) }}">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-xs text-zinc-500 hover:text-rose-600">Remove</button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <div class="mt-4 flex justify-between">
                        <a href="{{ route('shop.index') }}" class="text-xs font-semibold text-zinc-700 hover:underline">← Continue Shopping</a>
                        <form method="POST" action="{{ route('cart.clear') }}">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="text-xs font-medium text-rose-600 hover:underline">Clear Bag</button>
                        </form>
                    </div>
                </div>

                <div class="lg:col-span-4">
                    <div class="rounded-2xl border border-zinc-200 bg-surface-subtle p-6">
                        <h2 class="text-base font-semibold text-zinc-950">Order Summary</h2>
                        <dl class="mt-5 space-y-3 text-sm">
                            <div class="flex justify-between">
                                <dt class="text-zinc-600">Subtotal</dt>
                                <dd class="font-medium tabular-nums">৳{{ number_format($cart['subtotal'], 2) }}</dd>
                            </div>
                            <div class="flex justify-between">
                                <dt class="text-zinc-600">Discount @if ($cart['coupon'])<span class="text-xs text-emerald-700">({{ $cart['coupon']['code'] }})</span>@endif</dt>
                                <dd class="font-medium tabular-nums {{ $cart['discount'] > 0 ? 'text-emerald-700' : '' }}">{{ $cart['discount'] > 0 ? '−' : '' }}৳{{ number_format($cart['discount'], 2) }}</dd>
                            </div>
                            <div class="flex justify-between">
                                <dt class="text-zinc-600">Estimated Shipping (Dhaka)</dt>
                                <dd class="font-medium tabular-nums">{{ $cart['shipping'] > 0 ? '৳'.number_format($cart['shipping'], 2) : 'Free' }}</dd>
                            </div>
                            <div class="flex justify-between border-t border-zinc-200 pt-3 text-base font-semibold text-zinc-950">
                                <dt>Total</dt>
                                <dd class="tabular-nums">৳{{ number_format($cart['total'], 2) }}</dd>
                            </div>
                        </dl>

                        <div class="mt-5 border-t border-zinc-200 pt-4">
                            @if ($cart['coupon'])
                                <form method="POST" action="{{ route('cart.coupon.remove') }}" class="flex items-center justify-between text-sm">
                                    @csrf
                                    @method('DELETE')
                                    <span class="font-medium text-emerald-700">Coupon {{ $cart['coupon']['code'] }} applied{{ $cart['coupon']['free_shipping'] ? ' (free shipping)' : '' }}</span>
                                    <button type="submit" class="text-xs font-medium text-rose-600 hover:underline">Remove</button>
                                </form>
                            @else
                                <form method="POST" action="{{ route('cart.coupon.apply') }}" class="flex gap-2">
                                    @csrf
                                    <input type="text" name="code" value="{{ old('code') }}" maxlength="50" placeholder="Coupon code" class="min-w-0 flex-1 rounded-lg border border-zinc-300 px-3 py-2 text-sm uppercase">
                                    <button type="submit" class="rounded-lg border border-zinc-950 px-4 py-2 text-xs font-semibold text-zinc-950 hover:bg-zinc-950 hover:text-white">Apply</button>
                                </form>
                            @endif

                            @error('coupon')
                                <p class="mt-2 text-xs text-rose-600">{{ $message }}</p>
                            @enderror
                            @if ($cart['coupon_error'])
                                <div class="mt-2 text-xs text-rose-600">
                                    {{ $cart['coupon_error'] }}
                                    <form method="POST" action="{{ route('cart.coupon.remove') }}" class="inline">@csrf @method('DELETE')<button type="submit" class="underline">Remove coupon</button></form>
                                </div>
                            @endif
                        </div>

                        <a href="{{ route('checkout.index') }}" class="mt-6 block w-full rounded-lg bg-zinc-950 py-3.5 text-center text-sm font-semibold text-white hover:bg-zinc-800">
                            Proceed to Checkout
                        </a>
                    </div>
                </div>
            </div>
        @endif
    </div>
@endsection

