@extends('layouts.admin')

@section('title', 'Stock Ledger')
@section('breadcrumb', 'Inventory / Stock Ledger')

@section('content')
    <x-admin.page-header title="Stock Ledger" subtitle="Track every stock increase, sale, and adjustment in one clear view.">
        <x-slot:actions>
            <a href="{{ route('admin.inventory.index') }}" class="inline-flex items-center gap-1.5 rounded-lg border border-zinc-200 px-3.5 py-2 text-sm font-medium hover:bg-zinc-50 dark:border-zinc-800 dark:hover:bg-zinc-800">
                <i data-lucide="chevron-left" class="h-4 w-4"></i>
                Back to Stock Overview
            </a>
        </x-slot:actions>
    </x-admin.page-header>

    {{-- Quick Summary --}}
    <div class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-3">
        <div class="rounded-xl border border-zinc-200/80 bg-white p-4 dark:border-zinc-800 dark:bg-zinc-900">
            <p class="text-xs font-medium text-zinc-500 dark:text-zinc-400">Total Stock Updates</p>
            <p class="mt-1 text-2xl font-semibold tabular-nums text-zinc-950 dark:text-white">{{ number_format($summary['total_entries']) }}</p>
        </div>
        <div class="rounded-xl border border-zinc-200/80 bg-white p-4 dark:border-zinc-800 dark:bg-zinc-900">
            <p class="text-xs font-medium text-zinc-500 dark:text-zinc-400">Total Stock Added</p>
            <p class="mt-1 text-2xl font-semibold tabular-nums text-emerald-600 dark:text-emerald-400">+{{ number_format($summary['units_added']) }}</p>
        </div>
        <div class="rounded-xl border border-zinc-200/80 bg-white p-4 dark:border-zinc-800 dark:bg-zinc-900">
            <p class="text-xs font-medium text-zinc-500 dark:text-zinc-400">Total Sold / Removed</p>
            <p class="mt-1 text-2xl font-semibold tabular-nums text-rose-600 dark:text-rose-400">−{{ number_format($summary['units_deducted']) }}</p>
        </div>
    </div>

    <x-admin.card :padded="false">
        <form method="GET" action="{{ route('admin.inventory.movements') }}" class="flex flex-wrap items-center gap-2.5 border-b border-zinc-200/80 px-5 py-3.5 dark:border-zinc-800">
            <div class="relative min-w-[220px] flex-1">
                <i data-lucide="search" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-zinc-400"></i>
                <input
                    type="search"
                    name="search"
                    value="{{ $search }}"
                    placeholder="Search product name, SKU, or order number..."
                    class="w-full rounded-lg border border-zinc-200 py-2 pl-9 pr-3 text-sm dark:border-zinc-800 dark:bg-zinc-950"
                >
            </div>
            <select name="type" class="rounded-lg border border-zinc-200 bg-white px-3 py-2 text-sm dark:border-zinc-800 dark:bg-zinc-950">
                <option value="">All Activity Types</option>
                @foreach ($types as $t)
                    <option value="{{ $t->value }}" @selected($type === $t->value)>{{ $t->label() }}</option>
                @endforeach
            </select>
            <button type="submit" class="rounded-lg bg-zinc-950 px-4 py-2 text-sm font-medium text-white hover:bg-zinc-800 dark:bg-white dark:text-zinc-950 dark:hover:bg-zinc-200">Filter</button>
            @if ($search !== '' || $type !== '')
                <a href="{{ route('admin.inventory.movements') }}" class="rounded-lg border border-zinc-200 px-3 py-2 text-sm font-medium text-zinc-600 hover:bg-zinc-50 dark:border-zinc-800 dark:text-zinc-300 dark:hover:bg-zinc-800">Clear</a>
            @endif
        </form>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-zinc-200 text-sm dark:divide-zinc-800">
                <thead class="bg-zinc-50/70 text-left text-xs font-medium uppercase tracking-wider text-zinc-500 dark:bg-zinc-950/50">
                    <tr>
                        <th class="w-12 px-4 py-3 text-center">#</th>
                        <th class="px-5 py-3">Product</th>
                        <th class="px-5 py-3">Action &amp; Reason</th>
                        <th class="px-5 py-3">Qty Change</th>
                        <th class="px-5 py-3">Old → New Stock</th>
                        <th class="px-5 py-3">Date &amp; Done By</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-200/70 dark:divide-zinc-800/70">
                    @forelse ($movements as $m)
                        @php
                            $isPositive = $m->quantity_change > 0;
                        @endphp
                        <tr class="hover:bg-zinc-50/70 dark:hover:bg-zinc-900/40">
                            <td class="w-12 px-4 py-4 text-center text-xs font-medium tabular-nums text-zinc-400">
                                {{ ($movements->firstItem() ?? 1) + $loop->index }}
                            </td>
                            <td class="px-5 py-4">
                                <div class="font-semibold text-zinc-950 dark:text-white">
                                    {{ $m->product?->name ?? 'Deleted Product' }}
                                </div>
                                <div class="mt-1 flex flex-wrap items-center gap-1.5 text-xs">
                                    @if ($m->variant)
                                        <span class="rounded-md bg-zinc-100 px-2 py-0.5 font-medium text-zinc-700 dark:bg-zinc-800 dark:text-zinc-300">
                                            {{ $m->variant->name }}
                                        </span>
                                    @endif
                                    <span class="font-mono text-[11px] text-zinc-400">
                                        {{ $m->variant?->sku ?? $m->product?->sku }}
                                    </span>
                                </div>
                            </td>
                            <td class="px-5 py-4">
                                <x-admin.badge :variant="$isPositive ? 'success' : 'danger'">
                                    {{ $m->type->label() }}
                                </x-admin.badge>
                                @if ($m->reason)
                                    <p class="mt-1 text-xs text-zinc-600 dark:text-zinc-300">{{ $m->reason }}</p>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-5 py-4">
                                <span class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-bold tabular-nums {{ $isPositive ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300' : 'bg-rose-50 text-rose-700 dark:bg-rose-950/60 dark:text-rose-300' }}">
                                    {{ $isPositive ? '+'.$m->quantity_change : $m->quantity_change }} pcs
                                </span>
                            </td>
                            <td class="whitespace-nowrap px-5 py-4 tabular-nums">
                                <div class="flex items-center gap-1.5 text-sm">
                                    <span class="text-zinc-400">{{ $m->quantity_before }}</span>
                                    <span class="text-zinc-400">→</span>
                                    <span class="font-bold text-zinc-950 dark:text-white">{{ $m->quantity_after }}</span>
                                </div>
                                <p class="text-[11px] text-zinc-400">Current stock</p>
                            </td>
                            <td class="whitespace-nowrap px-5 py-4">
                                <div class="text-xs font-medium text-zinc-700 dark:text-zinc-200">
                                    {{ $m->created_at?->format('M d, h:i A') }}
                                </div>
                                <div class="mt-0.5 text-[11px] text-zinc-400">
                                    {{ $m->created_at?->diffForHumans() }} · By {{ $m->creator?->name ?? 'System' }}
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-12 text-center text-sm text-zinc-500">No stock movements recorded yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($movements->hasPages())
            <div class="border-t border-zinc-200/80 px-5 py-3 dark:border-zinc-800">{{ $movements->links() }}</div>
        @endif
    </x-admin.card>
@endsection
