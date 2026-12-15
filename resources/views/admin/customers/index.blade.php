@extends('layouts.admin')

@section('title', 'Customers')
@section('breadcrumb', 'Customers / All Customers')

@section('content')
    <x-admin.page-header title="Customers" subtitle="Registered shoppers, their orders and account status." />

    <div class="mb-6 grid grid-cols-2 gap-4 lg:grid-cols-4">
        <x-admin.stat-card label="Total Customers" :value="number_format($summary['total'])" icon="users" />
        <x-admin.stat-card label="Active" :value="number_format($summary['active'])" icon="check-circle-2" />
        <x-admin.stat-card label="Inactive / Banned" :value="number_format($summary['blocked'])" icon="alert-triangle" />
        <x-admin.stat-card label="New (30 days)" :value="number_format($summary['new_30_days'])" icon="plus" />
    </div>

    <x-admin.card :padded="false">
        <form method="GET" action="{{ route('admin.customers.index') }}" class="flex flex-wrap items-center gap-3 border-b border-zinc-200/80 px-5 py-3.5 dark:border-zinc-800">
            <div class="relative min-w-[220px] flex-1">
                <i data-lucide="search" class="pointer-events-none absolute left-3 top-2.5 h-4 w-4 text-zinc-400"></i>
                <input type="search" name="search" value="{{ $search }}" placeholder="Search name, email or phone..." class="w-full rounded-lg border border-zinc-200 bg-zinc-50/50 py-2 pl-9 pr-3 text-sm dark:border-zinc-800 dark:bg-zinc-950 dark:text-white">
            </div>
            <select name="status" class="rounded-lg border border-zinc-200 bg-white px-3 py-2 text-sm dark:border-zinc-800 dark:bg-zinc-950 dark:text-white">
                <option value="">All Statuses</option>
                @foreach ($statuses as $option)
                    <option value="{{ $option->value }}" @selected($status === $option->value)>{{ $option->label() }}</option>
                @endforeach
            </select>
            <select name="sort" class="rounded-lg border border-zinc-200 bg-white px-3 py-2 text-sm dark:border-zinc-800 dark:bg-zinc-950 dark:text-white">
                <option value="newest" @selected($sort === 'newest')>Newest</option>
                <option value="top_spenders" @selected($sort === 'top_spenders')>Top spenders</option>
                <option value="most_orders" @selected($sort === 'most_orders')>Most orders</option>
                <option value="recent_login" @selected($sort === 'recent_login')>Recent login</option>
            </select>
            <button type="submit" class="rounded-lg border border-zinc-200 px-3.5 py-2 text-sm font-medium hover:bg-zinc-50 dark:border-zinc-800 dark:hover:bg-zinc-800">Filter</button>
        </form>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-zinc-200 text-sm dark:divide-zinc-800">
                <thead class="bg-zinc-50/70 text-left text-xs font-medium uppercase tracking-wider text-zinc-500 dark:bg-zinc-950/50 dark:text-zinc-400">
                    <tr>
                        <th class="px-5 py-3">Customer</th>
                        <th class="px-5 py-3">Phone</th>
                        <th class="px-5 py-3">Orders</th>
                        <th class="px-5 py-3">Total Spent</th>
                        <th class="px-5 py-3">Last Login</th>
                        <th class="px-5 py-3">Status</th>
                        <th class="px-5 py-3 text-right">View</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-200/70 dark:divide-zinc-800/70">
                    @forelse ($customers as $customer)
                        <tr class="hover:bg-zinc-50/70 dark:hover:bg-zinc-800/30">
                            <td class="px-5 py-3.5">
                                <p class="font-medium text-zinc-950 dark:text-white">{{ $customer->name }}</p>
                                <p class="text-xs text-zinc-500">{{ $customer->email }}</p>
                            </td>
                            <td class="px-5 py-3.5 tabular-nums text-zinc-600 dark:text-zinc-300">{{ $customer->phone ?? '—' }}</td>
                            <td class="px-5 py-3.5 tabular-nums">{{ $customer->orders_count }}</td>
                            <td class="px-5 py-3.5 tabular-nums">৳{{ number_format((float) ($customer->customerProfile?->total_spent ?? 0), 2) }}</td>
                            <td class="px-5 py-3.5 text-xs text-zinc-500">{{ $customer->last_login_at?->diffForHumans() ?? 'Never' }}</td>
                            <td class="px-5 py-3.5">
                                <x-admin.badge :variant="match ($customer->status) { \App\Enums\UserStatus::Active => 'success', \App\Enums\UserStatus::Banned => 'danger', default => 'warning' }">
                                    {{ $customer->status->label() }}
                                </x-admin.badge>
                            </td>
                            <td class="px-5 py-3.5 text-right">
                                <a href="{{ route('admin.customers.show', $customer) }}" class="rounded-lg border border-zinc-200 px-3 py-1.5 text-xs font-medium hover:bg-zinc-50 dark:border-zinc-800 dark:hover:bg-zinc-800">Open</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-5 py-12 text-center text-sm text-zinc-500">No customers found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($customers->hasPages())
            <div class="border-t border-zinc-200/80 px-5 py-3 dark:border-zinc-800">{{ $customers->links() }}</div>
        @endif
    </x-admin.card>
@endsection
