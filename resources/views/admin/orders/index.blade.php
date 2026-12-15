@extends('layouts.admin')

@section('title', 'Orders')
@section('breadcrumb', 'Sales & Fulfillment / Orders')

@section('content')
    <x-admin.page-header title="Order Management" subtitle="Review incoming orders, verify payments, book couriers, and track fulfillment." />

    <div class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
        <x-admin.stat-card label="Total Orders" :value="number_format($summary['total'])" icon="shopping-cart" />
        <x-admin.stat-card label="Pending Orders" :value="number_format($summary['pending'])" icon="alert-circle" />
        <x-admin.stat-card label="Processing / Ready" :value="number_format($summary['processing'])" icon="truck" />
        <x-admin.stat-card label="Delivered Orders" :value="number_format($summary['delivered'])" icon="check-circle-2" />
        <x-admin.stat-card label="Cancelled Orders" :value="number_format($summary['cancelled'])" icon="alert-triangle" />
        <x-admin.stat-card
            label="Payment Summary"
            :value="'৳'.number_format($summary['paid_total'], 2)"
            icon="credit-card"
            :hint="'Due: ৳'.number_format($summary['due_total'], 2).' · Gross: ৳'.number_format($summary['revenue'], 2)"
        />
    </div>

    <x-admin.card :padded="false" x-data="{ selected: [], toggleAll(e) { this.selected = e.target.checked ? @js($orders->pluck('id')->all()) : []; } }">
        <form method="GET" action="{{ route('admin.orders.index') }}" class="flex flex-wrap items-center gap-2.5 border-b border-zinc-200/80 px-5 py-3.5 dark:border-zinc-800">
            <input type="search" name="search" value="{{ $filters['search'] }}" placeholder="Order #, customer name or phone..." class="flex-1 min-w-[200px] rounded-lg border border-zinc-200 px-3 py-2 text-sm dark:border-zinc-800 dark:bg-zinc-950">
            <select name="status" class="rounded-lg border border-zinc-200 bg-white px-3 py-2 text-sm dark:border-zinc-800 dark:bg-zinc-950">
                <option value="">All Statuses</option>
                @foreach ($statuses as $s)
                    <option value="{{ $s->value }}" @selected($filters['status'] === $s->value)>{{ $s->label() }}</option>
                @endforeach
            </select>
            <select name="payment_status" class="rounded-lg border border-zinc-200 bg-white px-3 py-2 text-sm dark:border-zinc-800 dark:bg-zinc-950">
                <option value="">All Payments</option>
                @foreach ($paymentStatuses as $ps)
                    <option value="{{ $ps->value }}" @selected($filters['payment_status'] === $ps->value)>{{ $ps->label() }}</option>
                @endforeach
            </select>
            <select name="payment_method" class="rounded-lg border border-zinc-200 bg-white px-3 py-2 text-sm dark:border-zinc-800 dark:bg-zinc-950">
                <option value="">All Methods</option>
                @foreach ($paymentMethods as $pm)
                    <option value="{{ $pm->value }}" @selected($filters['payment_method'] === $pm->value)>{{ $pm->label() }}</option>
                @endforeach
            </select>
            <button type="submit" class="rounded-lg border border-zinc-200 px-3.5 py-2 text-sm font-medium hover:bg-zinc-50 dark:border-zinc-800 dark:hover:bg-zinc-800">Filter</button>
        </form>

        @can('orders.manage', 'admin')
            <form method="POST" action="{{ route('admin.orders.bulk-status') }}" x-show="selected.length > 0" x-cloak onsubmit="return confirm('Apply bulk status update to selected orders?')" class="flex items-center justify-between gap-3 border-b border-zinc-200 bg-zinc-50 px-5 py-2.5 text-xs dark:border-zinc-800 dark:bg-zinc-800/60">
                @csrf
                <template x-for="id in selected" :key="id">
                    <input type="hidden" name="ids[]" :value="id">
                </template>
                <span class="font-medium"><span x-text="selected.length"></span> selected</span>
                <div class="flex items-center gap-2">
                    <select name="status" required class="rounded-md border border-zinc-300 bg-white px-2.5 py-1 text-xs dark:border-zinc-700 dark:bg-zinc-900">
                        <option value="">Move status to...</option>
                        <option value="confirmed">Confirmed</option>
                        <option value="processing">Processing</option>
                        <option value="packed">Ready to Ship</option>
                        <option value="shipped">Shipped</option>
                        <option value="delivered">Delivered</option>
                    </select>
                    <button type="submit" class="rounded-md bg-zinc-950 px-3 py-1 font-medium text-white dark:bg-white dark:text-zinc-950">Update</button>
                </div>
            </form>
        @endcan

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-zinc-200 text-sm dark:divide-zinc-800">
                <thead class="bg-zinc-50/70 text-left text-xs font-medium uppercase tracking-wider text-zinc-500 dark:bg-zinc-950/50">
                    <tr>
                        <th class="w-10 px-5 py-3"><input type="checkbox" @change="toggleAll($event)" class="h-4 w-4 rounded border-zinc-300"></th>
                        <th class="px-5 py-3">Order</th>
                        <th class="px-5 py-3">Customer</th>
                        <th class="px-5 py-3">Payment</th>
                        <th class="px-5 py-3">Status</th>
                        <th class="px-5 py-3 text-right">Total (BDT)</th>
                        <th class="px-5 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-200/70 dark:divide-zinc-800/70">
                    @forelse ($orders as $order)
                        <tr class="hover:bg-zinc-50/70 dark:hover:bg-zinc-800/30">
                            <td class="px-5 py-3.5"><input type="checkbox" :value="{{ $order->id }}" x-model.number="selected" class="h-4 w-4 rounded border-zinc-300"></td>
                            <td class="px-5 py-3.5">
                                <a href="{{ route('admin.orders.show', $order) }}" class="font-mono font-semibold text-zinc-950 hover:underline dark:text-white">{{ $order->order_number }}</a>
                                <div class="text-xs text-zinc-500">{{ $order->placed_at?->format('M d, Y H:i') }} · {{ $order->items_count }} items</div>
                            </td>
                            <td class="px-5 py-3.5">
                                <div class="font-medium text-zinc-900 dark:text-zinc-100">{{ $order->customer_name }}</div>
                                <div class="text-xs text-zinc-500">{{ $order->customer_phone }}</div>
                            </td>
                            <td class="px-5 py-3.5">
                                <div class="text-xs font-medium text-zinc-700 dark:text-zinc-300">{{ $order->payment_method->label() }}</div>
                                <x-admin.badge :variant="$order->payment_status === \App\Enums\PaymentStatus::Paid ? 'success' : ($order->payment_status === \App\Enums\PaymentStatus::Failed ? 'danger' : 'warning')" class="mt-1">
                                    {{ $order->payment_status->label() }}
                                </x-admin.badge>
                            </td>
                            <td class="px-5 py-3.5">
                                <x-admin.badge :variant="$order->status === \App\Enums\OrderStatus::Delivered ? 'success' : (in_array($order->status, [\App\Enums\OrderStatus::Cancelled, \App\Enums\OrderStatus::Returned, \App\Enums\OrderStatus::Refunded]) ? 'danger' : 'neutral')">
                                    {{ $order->status->label() }}
                                </x-admin.badge>
                            </td>
                            <td class="px-5 py-3.5 text-right font-semibold tabular-nums">৳{{ number_format((float) $order->grand_total, 2) }}</td>
                            <td class="px-5 py-3.5 text-right">
                                <div class="inline-flex items-center gap-2 text-xs">
                                    <a href="{{ route('admin.orders.show', $order) }}" class="font-medium text-zinc-900 hover:underline dark:text-white">Manage</a>
                                    <a href="{{ route('admin.orders.invoice', $order) }}" target="_blank" class="text-zinc-500 hover:text-zinc-900 dark:hover:text-white" title="Print Invoice">
                                        <i data-lucide="printer" class="h-4 w-4"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-5 py-12 text-center text-sm text-zinc-500">No orders found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($orders->hasPages())
            <div class="border-t border-zinc-200/80 px-5 py-3 dark:border-zinc-800">{{ $orders->links() }}</div>
        @endif
    </x-admin.card>
@endsection

