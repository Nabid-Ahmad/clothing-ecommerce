@extends('layouts.admin')

@section('title', 'Stock Ledger')
@section('breadcrumb', 'Inventory / Stock Ledger')

@section('content')
    <x-admin.page-header title="Stock Movement Ledger" subtitle="Immutable audit history of every stock change across all products and variants.">
        <x-slot:actions>
            <a href="{{ route('admin.inventory.index') }}" class="rounded-lg border border-zinc-200 px-3.5 py-2 text-sm font-medium hover:bg-zinc-50 dark:border-zinc-800 dark:hover:bg-zinc-800">Back to Stock Overview</a>
        </x-slot:actions>
    </x-admin.page-header>

    <x-admin.card :padded="false">
        <form method="GET" action="{{ route('admin.inventory.movements') }}" class="flex flex-wrap items-center gap-2.5 border-b border-zinc-200/80 px-5 py-3.5 dark:border-zinc-800">
            <input type="search" name="search" value="{{ $search }}" placeholder="Search SKU, product, or reason..." class="flex-1 min-w-[200px] rounded-lg border border-zinc-200 px-3 py-2 text-sm dark:border-zinc-800 dark:bg-zinc-950">
            <select name="type" class="rounded-lg border border-zinc-200 bg-white px-3 py-2 text-sm dark:border-zinc-800 dark:bg-zinc-950">
                <option value="">All Movement Types</option>
                @foreach ($types as $t)
                    <option value="{{ $t->value }}" @selected($type === $t->value)>{{ $t->label() }}</option>
                @endforeach
            </select>
            <button type="submit" class="rounded-lg border border-zinc-200 px-3.5 py-2 text-sm font-medium hover:bg-zinc-50 dark:border-zinc-800 dark:hover:bg-zinc-800">Filter</button>
        </form>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-zinc-200 text-sm dark:divide-zinc-800">
                <thead class="bg-zinc-50/70 text-left text-xs font-medium uppercase tracking-wider text-zinc-500 dark:bg-zinc-950/50">
                    <tr>
                        <th class="px-5 py-3">Timestamp</th>
                        <th class="px-5 py-3">Product / Variant</th>
                        <th class="px-5 py-3">Type</th>
                        <th class="px-5 py-3">Change</th>
                        <th class="px-5 py-3">Before → After</th>
                        <th class="px-5 py-3">Reason</th>
                        <th class="px-5 py-3">Actor</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-200/70 dark:divide-zinc-800/70">
                    @forelse ($movements as $m)
                        <tr>
                            <td class="whitespace-nowrap px-5 py-3.5 tabular-nums text-xs text-zinc-500">{{ $m->created_at?->format('Y-m-d H:i:s') }}</td>
                            <td class="px-5 py-3.5">
                                <div class="font-medium text-zinc-950 dark:text-white">{{ $m->product?->name ?? 'Deleted Product' }}</div>
                                <div class="font-mono text-xs text-zinc-500">
                                    {{ $m->variant ? $m->variant->name.' ('.$m->variant->sku.')' : $m->product?->sku }}
                                </div>
                            </td>
                            <td class="whitespace-nowrap px-5 py-3.5">
                                <x-admin.badge :variant="$m->quantity_change > 0 ? 'success' : 'danger'">{{ $m->type->label() }}</x-admin.badge>
                            </td>
                            <td class="whitespace-nowrap px-5 py-3.5 font-semibold tabular-nums {{ $m->quantity_change > 0 ? 'text-emerald-600' : 'text-rose-600' }}">
                                {{ $m->quantity_change > 0 ? '+'.$m->quantity_change : $m->quantity_change }}
                            </td>
                            <td class="whitespace-nowrap px-5 py-3.5 tabular-nums text-zinc-600 dark:text-zinc-300">
                                {{ $m->quantity_before }} → {{ $m->quantity_after }}
                            </td>
                            <td class="px-5 py-3.5 text-zinc-600 dark:text-zinc-300">{{ $m->reason ?? '—' }}</td>
                            <td class="whitespace-nowrap px-5 py-3.5 text-xs text-zinc-500">{{ $m->creator?->name ?? 'System' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-5 py-10 text-center text-sm text-zinc-500">No stock movements recorded yet.</td>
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

