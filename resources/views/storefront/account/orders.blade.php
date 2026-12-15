@extends('layouts.storefront')

@section('title', 'Order History')
@section('robots', 'noindex,nofollow')

@section('content')
    <div class="mx-auto max-w-[1360px] px-4 py-10 sm:px-6 lg:px-8">
        <h1 class="text-2xl font-semibold tracking-tight text-zinc-950">Order History</h1>

        <div class="mt-8 grid grid-cols-1 gap-8 lg:grid-cols-4">
            <x-storefront.account-nav />

            <div class="lg:col-span-3 space-y-4">
                @forelse ($orders as $order)
                    <div class="rounded-2xl border border-zinc-200 p-5 text-sm">
                        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-zinc-100 pb-3">
                            <div>
                                <a href="{{ route('customer.orders.show', $order) }}" class="font-mono font-semibold text-zinc-950 hover:underline">{{ $order->order_number }}</a>
                                <span class="ml-2 text-xs text-zinc-500">{{ $order->placed_at?->format('M d, Y h:i A') }}</span>
                            </div>
                            <div class="flex items-center gap-3">
                                <span class="rounded-full bg-zinc-100 px-2.5 py-0.5 text-xs font-medium text-zinc-800">{{ $order->status->label() }}</span>
                                <span class="font-semibold tabular-nums">৳{{ number_format((float) $order->grand_total, 2) }}</span>
                                <a href="{{ route('customer.orders.show', $order) }}" class="text-xs font-semibold text-zinc-900 underline">Details</a>
                                <a href="{{ route('customer.orders.invoice', $order) }}" target="_blank" class="text-xs text-zinc-500 hover:text-zinc-950">Invoice</a>
                            </div>
                        </div>
                        <ul class="mt-3 space-y-1.5 text-xs text-zinc-600">
                            @foreach ($order->items as $item)
                                <li class="flex justify-between">
                                    <span>{{ $item->product_name }} @if($item->variant_name)({{ $item->variant_name }})@endif × {{ $item->quantity }}</span>
                                    <span class="tabular-nums">৳{{ number_format((float) $item->line_total, 2) }}</span>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @empty
                    <div class="rounded-2xl border border-dashed border-zinc-300 bg-surface-subtle p-12 text-center text-sm text-zinc-500">
                        You have not placed any orders yet.
                    </div>
                @endforelse

                {{ $orders->links() }}
            </div>
        </div>
    </div>
@endsection

