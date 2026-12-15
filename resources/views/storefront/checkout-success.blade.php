@extends('layouts.storefront')

@section('title', 'Order Confirmed')
@section('robots', 'noindex,nofollow')

@section('content')
    <div class="mx-auto max-w-2xl px-4 py-16 text-center sm:px-6">
        <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-emerald-100 text-emerald-700">
            <i data-lucide="check" class="h-7 w-7"></i>
        </div>
        <h1 class="mt-5 text-3xl font-semibold tracking-tight text-zinc-950">Thank you for your order!</h1>
        <p class="mt-2 text-sm text-zinc-600">
            Your order <strong class="font-mono text-zinc-950">{{ $order->order_number }}</strong> has been received via Cash on Delivery.
        </p>

        <div class="mt-8 rounded-2xl border border-zinc-200 bg-surface-subtle p-6 text-left text-sm">
            <div class="flex justify-between border-b border-zinc-200 pb-3">
                <span class="text-zinc-500">Total Payable (COD)</span>
                <span class="font-semibold tabular-nums text-zinc-950">৳{{ number_format((float) $order->grand_total, 2) }}</span>
            </div>
            <ul class="mt-3 divide-y divide-zinc-200/70">
                @foreach ($order->items as $item)
                    <li class="flex justify-between py-2.5">
                        <span>{{ $item->product_name }} @if($item->variant_name)({{ $item->variant_name }})@endif × {{ $item->quantity }}</span>
                        <span class="tabular-nums font-medium">৳{{ number_format((float) $item->line_total, 2) }}</span>
                    </li>
                @endforeach
            </ul>
        </div>

        <div class="mt-8 flex justify-center gap-3">
            <a href="{{ route('shop.index') }}" class="rounded-lg bg-zinc-950 px-6 py-3 text-xs font-semibold text-white">Continue Shopping</a>
            @auth('web')
                <a href="{{ route('customer.orders') }}" class="rounded-lg border border-zinc-300 px-6 py-3 text-xs font-semibold text-zinc-900">View Order History</a>
            @endauth
        </div>
    </div>
@endsection

