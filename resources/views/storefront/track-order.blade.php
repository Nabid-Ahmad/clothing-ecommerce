@extends('layouts.storefront')

@section('title', 'Track Your Order')
@section('robots', 'noindex,nofollow')

@section('content')
    <div class="mx-auto max-w-4xl px-4 py-12 sm:px-6">
        <h1 class="text-3xl font-semibold tracking-tight text-zinc-950">Track Your Order</h1>
        <p class="mt-2 text-sm text-zinc-500">Enter your order number and mobile number to view live fulfillment progress.</p>

        <form method="GET" action="{{ route('order.track') }}" class="mt-6 grid grid-cols-1 gap-3 rounded-2xl border border-zinc-200 bg-surface-subtle p-6 sm:grid-cols-3">
            <input type="text" name="order_number" value="{{ request('order_number') }}" placeholder="ORD-261213-XXXX" required class="rounded-lg border border-zinc-300 bg-white px-3.5 py-2.5 font-mono text-sm uppercase">
            <input type="text" name="phone" value="{{ request('phone') }}" placeholder="017XXXXXXXX" required class="rounded-lg border border-zinc-300 bg-white px-3.5 py-2.5 text-sm">
            <button type="submit" class="rounded-lg bg-zinc-950 px-5 py-2.5 text-sm font-semibold text-white hover:bg-zinc-800">Track Order</button>
        </form>

        @if ($notFound)
            <div class="mt-6 rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-700">
                No order matched that order number and phone number. Please double-check your details.
            </div>
        @endif

        @if ($order)
            <div class="mt-8 space-y-6 rounded-2xl border border-zinc-200 p-6">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-zinc-200 pb-4">
                    <div>
                        <p class="font-mono text-lg font-semibold text-zinc-950">{{ $order->order_number }}</p>
                        <p class="text-xs text-zinc-500">Placed {{ $order->placed_at?->format('M d, Y h:i A') }}</p>
                    </div>
                    <div class="text-right">
                        <span class="rounded-full bg-zinc-950 px-3 py-1 text-xs font-semibold text-white">{{ $order->status->label() }}</span>
                        <p class="mt-1 text-xs text-zinc-500">Payment: {{ $order->payment_status->label() }}</p>
                    </div>
                </div>

                @if ($order->shipments->isNotEmpty())
                    <div class="rounded-xl bg-surface-subtle p-4 text-sm">
                        @foreach ($order->shipments as $shipment)
                            <p class="font-medium text-zinc-950">Courier: {{ $shipment->courier->name }} · Tracking: <span class="font-mono">{{ $shipment->tracking_number }}</span></p>
                            @if ($shipment->tracking_url)
                                <a href="{{ $shipment->tracking_url }}" target="_blank" class="mt-1 inline-block text-xs font-semibold underline">Open Live Courier Tracking →</a>
                            @endif
                        @endforeach
                    </div>
                @endif

                <x-storefront.order-progress :order="$order" />

                <div>
                    <h2 class="text-xs font-semibold uppercase tracking-wider text-zinc-500">Status Timeline</h2>
                    <ol class="mt-3 space-y-3 border-l border-zinc-200 pl-4 text-sm">
                        @foreach ($order->statusHistories as $h)
                            <li>
                                <div class="flex justify-between">
                                    <span class="font-semibold text-zinc-900">{{ ucfirst(str_replace('_', ' ', $h->to_status)) }}</span>
                                    <span class="text-xs text-zinc-500">{{ $h->created_at?->format('M d, Y H:i') }}</span>
                                </div>
                                @if ($h->comment)
                                    <p class="text-xs text-zinc-600">{{ $h->comment }}</p>
                                @endif
                            </li>
                        @endforeach
                    </ol>
                </div>
            </div>
        @endif
    </div>
@endsection

