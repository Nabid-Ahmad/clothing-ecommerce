@extends('layouts.storefront')

@section('title', 'Order '.$order->order_number)
@section('robots', 'noindex,nofollow')

@section('content')
    <div class="mx-auto max-w-[1360px] px-4 py-10 sm:px-6 lg:px-8">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="font-mono text-2xl font-semibold text-zinc-950">{{ $order->order_number }}</h1>
                <p class="mt-1 text-xs text-zinc-500">Placed {{ $order->placed_at?->format('M d, Y h:i A') }} · {{ $order->payment_method->label() }} ({{ $order->payment_status->label() }})</p>
            </div>
            <div class="flex items-center gap-2">
                <a href="{{ route('customer.orders.invoice', $order) }}" target="_blank" class="rounded-lg border border-zinc-300 px-4 py-2 text-xs font-semibold text-zinc-900 hover:bg-zinc-50">Download / Print Invoice</a>
                <a href="{{ route('customer.orders') }}" class="rounded-lg bg-zinc-950 px-4 py-2 text-xs font-semibold text-white">All Orders</a>
            </div>
        </div>

        <div class="mt-8 grid grid-cols-1 gap-8 lg:grid-cols-4">
            <x-storefront.account-nav />

            <div class="space-y-6 lg:col-span-3">
                <x-storefront.order-progress :order="$order" />

                <div class="rounded-2xl border border-zinc-200 p-6">
                    <h2 class="text-sm font-semibold text-zinc-950">Items</h2>
                    <ul class="mt-4 divide-y divide-zinc-100 text-sm">
                        @foreach ($order->items as $item)
                            <li class="flex justify-between py-3">
                                <div>
                                    <p class="font-medium text-zinc-950">{{ $item->product_name }}</p>
                                    <p class="text-xs text-zinc-500">@if($item->variant_name){{ $item->variant_name }} · @endif Qty: {{ $item->quantity }}</p>
                                </div>
                                <span class="font-semibold tabular-nums">৳{{ number_format((float) $item->line_total, 2) }}</span>
                            </li>
                        @endforeach
                    </ul>
                    @if ((float) $order->discount_amount > 0)
                        <div class="mt-4 text-right text-sm text-emerald-700">
                            Discount{{ $order->coupon_code ? ' ('.$order->coupon_code.')' : '' }}: −৳{{ number_format((float) $order->discount_amount, 2) }}
                        </div>
                    @endif
                    <div class="mt-2 border-t border-zinc-200 pt-3 text-right text-sm">
                        <span class="text-zinc-500">Grand Total:</span>
                        <strong class="ml-2 text-base tabular-nums">৳{{ number_format((float) $order->grand_total, 2) }}</strong>
                    </div>
                </div>

                <div class="rounded-2xl border border-zinc-200 p-6">
                    <h2 class="text-sm font-semibold text-zinc-950">Order Timeline</h2>
                    <ol class="mt-4 space-y-3 border-l border-zinc-200 pl-4 text-sm">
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

                @if ($order->status->isCustomerCancellable())
                    <form method="POST" action="{{ route('customer.orders.cancel', $order) }}" onsubmit="return confirm('Are you sure you want to cancel this order?')" class="rounded-2xl border border-rose-200 bg-rose-50/40 p-6 space-y-3">
                        @csrf
                        <h2 class="text-sm font-semibold text-rose-800">Cancel Order</h2>
                        <input type="text" name="reason" required placeholder="Reason for cancellation..." class="w-full rounded-lg border border-rose-200 bg-white px-3.5 py-2 text-sm">
                        <button type="submit" class="rounded-lg bg-rose-600 px-4 py-2 text-xs font-semibold text-white hover:bg-rose-700">Request Cancellation</button>
                    </form>
                @endif

                @if ($order->status->isCustomerReturnable())
                    <form method="POST" action="{{ route('customer.orders.return', $order) }}" onsubmit="return confirm('Submit a return request for this delivered order?')" class="rounded-2xl border border-amber-200 bg-amber-50/40 p-6 space-y-3">
                        @csrf
                        <h2 class="text-sm font-semibold text-amber-900">Request Return</h2>
                        <input type="text" name="reason" required placeholder="Reason for return (e.g. size exchange, defect)..." class="w-full rounded-lg border border-amber-200 bg-white px-3.5 py-2 text-sm">
                        <button type="submit" class="rounded-lg bg-zinc-950 px-4 py-2 text-xs font-semibold text-white hover:bg-zinc-800">Submit Return Request</button>
                    </form>
                @endif
            </div>
        </div>
    </div>
@endsection

