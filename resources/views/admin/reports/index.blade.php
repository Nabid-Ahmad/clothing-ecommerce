@extends('layouts.admin')

@section('title', 'Sales Report')
@section('breadcrumb', 'Insights / Sales Report')

@php $money = fn ($v) => \App\Support\Money::format($v); @endphp

@section('content')
    <x-admin.page-header title="Sales Report" subtitle="Cancelled, returned and refunded orders are not counted as revenue.">
        <x-slot:actions>
            @can('reports.export', 'admin')
                <a href="{{ route('admin.reports.export', ['from' => $from->format('Y-m-d'), 'to' => $to->format('Y-m-d')]) }}" class="inline-flex items-center gap-2 rounded-lg border border-zinc-200 px-3.5 py-2 text-sm font-medium hover:bg-zinc-50 dark:border-zinc-800 dark:hover:bg-zinc-800">
                    <i data-lucide="download" class="h-4 w-4"></i> Export CSV
                </a>
            @endcan
        </x-slot:actions>
    </x-admin.page-header>

    <form method="GET" class="mb-5 flex flex-wrap items-end gap-3">
        <div>
            <label class="block text-xs font-medium uppercase tracking-wider text-zinc-500">From</label>
            <input type="date" name="from" value="{{ $from->format('Y-m-d') }}" class="mt-1 rounded-lg border border-zinc-200 px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950">
        </div>
        <div>
            <label class="block text-xs font-medium uppercase tracking-wider text-zinc-500">To</label>
            <input type="date" name="to" value="{{ $to->format('Y-m-d') }}" class="mt-1 rounded-lg border border-zinc-200 px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950">
        </div>
        <button type="submit" class="rounded-lg bg-zinc-950 px-4 py-2 text-sm font-medium text-white dark:bg-white dark:text-zinc-950">Apply</button>
    </form>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <x-admin.stat-card label="Revenue" :value="$money($summary['revenue'])" icon="banknote" />
        <x-admin.stat-card label="Orders" :value="$summary['orders']" icon="shopping-cart" :hint="'Avg '.$money($summary['average_order_value'])" />
        <x-admin.stat-card label="Discounts Given" :value="$money($summary['discounts'])" icon="ticket" />
        <x-admin.stat-card label="Shipping Charged" :value="$money($summary['shipping'])" icon="truck" />
    </div>

    <div class="mt-6 grid grid-cols-1 gap-6 lg:grid-cols-3">
        <x-admin.card title="Daily sales" :padded="false" class="lg:col-span-2">
            <div class="max-h-96 overflow-y-auto">
                <table class="min-w-full divide-y divide-zinc-200 text-sm dark:divide-zinc-800">
                    <thead class="sticky top-0 bg-zinc-50 text-left text-xs font-medium uppercase tracking-wider text-zinc-500 dark:bg-zinc-950">
                        <tr><th class="px-5 py-3">Date</th><th class="px-5 py-3 text-right">Orders</th><th class="px-5 py-3 text-right">Revenue</th></tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-100 dark:divide-zinc-800">
                        @foreach ($daily->reverse() as $day)
                            <tr>
                                <td class="px-5 py-2.5 tabular-nums">{{ $day['date'] }}</td>
                                <td class="px-5 py-2.5 text-right tabular-nums">{{ $day['orders'] }}</td>
                                <td class="px-5 py-2.5 text-right tabular-nums">{{ $money($day['revenue']) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-admin.card>

        <div class="space-y-6">
            <x-admin.card title="Orders by status">
                <ul class="space-y-2 text-sm">
                    @forelse ($statuses as $status => $total)
                        <li class="flex justify-between"><span>{{ \App\Enums\OrderStatus::from($status)->label() }}</span><span class="tabular-nums">{{ $total }}</span></li>
                    @empty
                        <li class="text-xs text-zinc-500">No orders in this period.</li>
                    @endforelse
                </ul>
            </x-admin.card>
            <x-admin.card title="By payment method">
                <ul class="space-y-2 text-sm">
                    @forelse ($payments as $method => $row)
                        <li class="flex justify-between"><span>{{ \App\Enums\PaymentMethod::from($method)->label() }} ({{ $row['orders'] }})</span><span class="tabular-nums">{{ $money($row['revenue']) }}</span></li>
                    @empty
                        <li class="text-xs text-zinc-500">No sales in this period.</li>
                    @endforelse
                </ul>
            </x-admin.card>
        </div>
    </div>

    <x-admin.card title="Top products" class="mt-6" :padded="false">
        <table class="min-w-full divide-y divide-zinc-200 text-sm dark:divide-zinc-800">
            <thead class="bg-zinc-50/70 text-left text-xs font-medium uppercase tracking-wider text-zinc-500 dark:bg-zinc-950/50">
                <tr><th class="px-5 py-3">Product</th><th class="px-5 py-3">SKU</th><th class="px-5 py-3 text-right">Sold</th><th class="px-5 py-3 text-right">Revenue</th></tr>
            </thead>
            <tbody class="divide-y divide-zinc-100 dark:divide-zinc-800">
                @forelse ($topProducts as $row)
                    <tr>
                        <td class="px-5 py-2.5">{{ $row->product_name }}</td>
                        <td class="px-5 py-2.5 font-mono text-xs text-zinc-500">{{ $row->sku }}</td>
                        <td class="px-5 py-2.5 text-right tabular-nums">{{ (int) $row->quantity }}</td>
                        <td class="px-5 py-2.5 text-right tabular-nums">{{ $money($row->revenue) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="px-5 py-8 text-center text-xs text-zinc-500">No sales in this period.</td></tr>
                @endforelse
            </tbody>
        </table>
    </x-admin.card>
@endsection
