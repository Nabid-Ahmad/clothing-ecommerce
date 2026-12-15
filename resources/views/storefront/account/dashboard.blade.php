@extends('layouts.storefront')

@section('title', 'My Account')
@section('robots', 'noindex,nofollow')

@section('content')
    <div class="mx-auto max-w-[1360px] px-4 py-10 sm:px-6 lg:px-8">
        <h1 class="text-2xl font-semibold tracking-tight text-zinc-950">Welcome, {{ $customer->name }}</h1>

        <div class="mt-8 grid grid-cols-1 gap-8 lg:grid-cols-4">
            <x-storefront.account-nav />

            <div class="space-y-6 lg:col-span-3">
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                    <div class="rounded-xl border border-zinc-200 p-5">
                        <p class="text-xs uppercase tracking-wider text-zinc-500">Total Orders</p>
                        <p class="mt-2 text-2xl font-semibold tabular-nums">{{ $customer->customerProfile?->total_orders_count ?? $recentOrders->count() }}</p>
                    </div>
                    <div class="rounded-xl border border-zinc-200 p-5">
                        <p class="text-xs uppercase tracking-wider text-zinc-500">Saved Addresses</p>
                        <p class="mt-2 text-2xl font-semibold tabular-nums">{{ $customer->addresses->count() }}</p>
                    </div>
                    <div class="rounded-xl border border-zinc-200 p-5">
                        <p class="text-xs uppercase tracking-wider text-zinc-500">Wishlist Items</p>
                        <p class="mt-2 text-2xl font-semibold tabular-nums">{{ $wishlistCount }}</p>
                    </div>
                </div>

                <div class="rounded-2xl border border-zinc-200">
                    <div class="flex items-center justify-between border-b border-zinc-200 px-6 py-4">
                        <h2 class="text-sm font-semibold text-zinc-950">Recent Orders</h2>
                        <a href="{{ route('customer.orders') }}" class="text-xs font-medium text-zinc-600 hover:text-zinc-950">View All</a>
                    </div>
                    <div class="divide-y divide-zinc-100 text-sm">
                        @forelse ($recentOrders as $order)
                            <div class="flex items-center justify-between px-6 py-4">
                                <div>
                                    <p class="font-mono font-semibold text-zinc-950">{{ $order->order_number }}</p>
                                    <p class="text-xs text-zinc-500">{{ $order->placed_at?->format('M d, Y') }} · {{ $order->items->count() }} items</p>
                                </div>
                                <div class="text-right">
                                    <p class="font-semibold tabular-nums">৳{{ number_format((float) $order->grand_total, 2) }}</p>
                                    <span class="inline-block rounded-full bg-zinc-100 px-2.5 py-0.5 text-[11px] font-medium text-zinc-700">{{ $order->status->label() }}</span>
                                </div>
                            </div>
                        @empty
                            <p class="px-6 py-8 text-center text-sm text-zinc-500">You have not placed any orders yet.</p>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

