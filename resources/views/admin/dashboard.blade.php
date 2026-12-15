@extends('layouts.admin')

@section('title', 'Dashboard')
@section('breadcrumb', 'Overview / Dashboard')

@php
    $money = fn ($v) => \App\Support\Money::format($v);
@endphp

@section('content')
    <x-admin.page-header title="Dashboard" subtitle="Your store at a glance." />

    @if ($canSeeSales)
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <x-admin.stat-card label="Sales Today" :value="$money($today['revenue'])" icon="banknote" :hint="$today['orders'].' order(s)'" />
            <x-admin.stat-card label="Sales (30 days)" :value="$money($month['revenue'])" icon="trending-up" :hint="$month['orders'].' orders · avg '.$money($month['average_order_value'])" />
            <x-admin.stat-card label="Customers (30 days)" :value="$month['unique_customers']" icon="users" hint="Unique buyers" />
            <x-admin.stat-card label="Cancelled / Returned" :value="$month['cancelled'].' / '.$month['returned']" icon="undo-2" hint="Last 30 days" />
        </div>
    @endif

    <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <a href="{{ route('admin.orders.index', ['status' => 'pending']) }}" class="block"><x-admin.stat-card label="Pending Orders" :value="$needsAttention['pending_orders']" icon="clock" hint="Waiting for confirmation" /></a>
        <a href="{{ route('admin.orders.index') }}" class="block"><x-admin.stat-card label="In Progress" :value="$needsAttention['processing_orders']" icon="package" hint="Confirmed, processing or packed" /></a>
        <x-admin.stat-card label="Low Stock" :value="$needsAttention['low_stock']" icon="alert-triangle" hint="At or below the alert level" />
        <x-admin.stat-card label="Out of Stock" :value="$needsAttention['out_of_stock']" icon="package-x" hint="Published but unavailable" />
    </div>

    @if ($canSeeSales)
        @php $maxRevenue = max(1, $daily->max('revenue')); @endphp
        <div class="mt-6 grid grid-cols-1 gap-6 lg:grid-cols-3">
            <x-admin.card title="Revenue — last 14 days" class="lg:col-span-2">
                <div class="flex h-48 items-end gap-1.5">
                    @foreach ($daily as $day)
                        <div class="group flex h-full flex-1 flex-col justify-end" title="{{ $day['date'] }}: {{ $money($day['revenue']) }} ({{ $day['orders'] }} orders)">
                            <div class="w-full rounded-t bg-zinc-900 transition-colors group-hover:bg-zinc-600 dark:bg-zinc-200" style="height: {{ max(2, round(($day['revenue'] / $maxRevenue) * 100)) }}%"></div>
                        </div>
                    @endforeach
                </div>
                <div class="mt-2 flex justify-between text-[10px] text-zinc-500">
                    <span>{{ $daily->first()['date'] }}</span>
                    <span>{{ $daily->last()['date'] }}</span>
                </div>
            </x-admin.card>

            <x-admin.card title="Top products (30 days)">
                <ul class="divide-y divide-zinc-100 text-sm dark:divide-zinc-800">
                    @forelse ($topProducts as $row)
                        <li class="flex items-center justify-between gap-3 py-2.5">
                            <div class="min-w-0">
                                <p class="truncate font-medium">{{ $row->product_name }}</p>
                                <p class="text-xs text-zinc-500">{{ (int) $row->quantity }} sold</p>
                            </div>
                            <span class="tabular-nums">{{ $money($row->revenue) }}</span>
                        </li>
                    @empty
                        <li class="py-6 text-center text-xs text-zinc-500">No sales in this period yet.</li>
                    @endforelse
                </ul>
                @can('reports.view', 'admin')
                    <a href="{{ route('admin.reports.index') }}" class="mt-3 inline-block text-xs font-medium text-zinc-600 underline">Full sales report</a>
                @endcan
            </x-admin.card>
        </div>

        <div class="mt-6 grid grid-cols-1 gap-6 lg:grid-cols-2">
            <x-admin.card title="Recent orders" :padded="false">
                <ul class="divide-y divide-zinc-100 text-sm dark:divide-zinc-800">
                    @forelse ($recentOrders as $order)
                        <li class="flex items-center justify-between gap-3 px-5 py-3">
                            <div>
                                <a href="{{ route('admin.orders.show', $order) }}" class="font-mono text-xs font-semibold hover:underline">{{ $order->order_number }}</a>
                                <p class="text-xs text-zinc-500">{{ $order->customer_name }} · {{ $order->placed_at?->diffForHumans() }}</p>
                            </div>
                            <div class="text-right">
                                <p class="tabular-nums">{{ $money($order->grand_total) }}</p>
                                <x-admin.badge>{{ $order->status->label() }}</x-admin.badge>
                            </div>
                        </li>
                    @empty
                        <li class="px-5 py-8 text-center text-xs text-zinc-500">No orders yet.</li>
                    @endforelse
                </ul>
            </x-admin.card>

            <x-admin.card title="Stock to refill" :padded="false">
                <ul class="divide-y divide-zinc-100 text-sm dark:divide-zinc-800">
                    @forelse ($lowStockProducts as $product)
                        <li class="flex items-center justify-between gap-3 px-5 py-3">
                            <div class="min-w-0">
                                <p class="truncate font-medium">{{ $product->name }}</p>
                                <p class="font-mono text-xs text-zinc-500">{{ $product->sku }}</p>
                            </div>
                            <x-admin.badge :variant="$product->stock_quantity <= 0 ? 'danger' : 'warning'">{{ $product->stock_quantity }} left</x-admin.badge>
                        </li>
                    @empty
                        <li class="px-5 py-8 text-center text-xs text-zinc-500">Everything is well stocked.</li>
                    @endforelse
                </ul>
            </x-admin.card>
        </div>
    @endif

    <div class="mt-6">
        <x-admin.card title="Recent System Activity" description="Latest audited administrative events" :padded="false">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-zinc-200 text-sm dark:divide-zinc-800">
                    <thead class="bg-zinc-50/70 text-left text-xs font-medium uppercase tracking-wider text-zinc-500 dark:bg-zinc-950/50 dark:text-zinc-400">
                        <tr>
                            <th class="px-5 py-3">Event</th>
                            <th class="px-5 py-3">Description</th>
                            <th class="px-5 py-3">Actor</th>
                            <th class="px-5 py-3">Timestamp</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-200/70 dark:divide-zinc-800/70">
                        @forelse ($recentActivities as $activity)
                            <tr>
                                <td class="whitespace-nowrap px-5 py-3.5"><x-admin.badge>{{ $activity->event }}</x-admin.badge></td>
                                <td class="px-5 py-3.5 text-zinc-700 dark:text-zinc-300">{{ $activity->description }}</td>
                                <td class="whitespace-nowrap px-5 py-3.5 text-zinc-500 dark:text-zinc-400">{{ $activity->causer?->name ?? 'System' }}</td>
                                <td class="whitespace-nowrap px-5 py-3.5 tabular-nums text-zinc-500 dark:text-zinc-400">{{ $activity->created_at?->format('Y-m-d H:i') }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="px-5 py-8 text-center text-sm text-zinc-500 dark:text-zinc-400">No activity logs recorded yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-admin.card>
    </div>
@endsection
