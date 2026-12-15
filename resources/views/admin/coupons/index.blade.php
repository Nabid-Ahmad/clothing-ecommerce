@extends('layouts.admin')

@section('title', 'Coupons')
@section('breadcrumb', 'Sales / Coupons')

@section('content')
    <x-admin.page-header title="Coupons" subtitle="Discount codes customers can apply to their bag.">
        <x-slot:actions>
            <a href="{{ route('admin.coupons.create') }}" class="inline-flex items-center gap-2 rounded-lg bg-zinc-950 px-4 py-2 text-sm font-medium text-white hover:bg-zinc-800 dark:bg-white dark:text-zinc-950 dark:hover:bg-zinc-200">
                <i data-lucide="plus" class="h-4 w-4"></i>
                New Coupon
            </a>
        </x-slot:actions>
    </x-admin.page-header>

    <x-admin.card :padded="false">
        <form method="GET" action="{{ route('admin.coupons.index') }}" class="flex flex-wrap items-center gap-3 border-b border-zinc-200/80 px-5 py-3.5 dark:border-zinc-800">
            <div class="relative min-w-[220px] flex-1">
                <i data-lucide="search" class="pointer-events-none absolute left-3 top-2.5 h-4 w-4 text-zinc-400"></i>
                <input type="search" name="search" value="{{ $search }}" placeholder="Search code or name..." class="w-full rounded-lg border border-zinc-200 bg-zinc-50/50 py-2 pl-9 pr-3 text-sm dark:border-zinc-800 dark:bg-zinc-950 dark:text-white">
            </div>
            <select name="status" class="rounded-lg border border-zinc-200 bg-white px-3 py-2 text-sm dark:border-zinc-800 dark:bg-zinc-950 dark:text-white">
                <option value="">All</option>
                <option value="active" @selected($status === 'active')>Active</option>
                <option value="inactive" @selected($status === 'inactive')>Inactive</option>
                <option value="expired" @selected($status === 'expired')>Expired</option>
            </select>
            <button type="submit" class="rounded-lg border border-zinc-200 px-3.5 py-2 text-sm font-medium hover:bg-zinc-50 dark:border-zinc-800 dark:hover:bg-zinc-800">Filter</button>
        </form>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-zinc-200 text-sm dark:divide-zinc-800">
                <thead class="bg-zinc-50/70 text-left text-xs font-medium uppercase tracking-wider text-zinc-500 dark:bg-zinc-950/50 dark:text-zinc-400">
                    <tr>
                        <th class="px-5 py-3">Code</th>
                        <th class="px-5 py-3">Discount</th>
                        <th class="px-5 py-3">Min Order</th>
                        <th class="px-5 py-3">Used</th>
                        <th class="px-5 py-3">Validity</th>
                        <th class="px-5 py-3">Status</th>
                        <th class="px-5 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-200/70 dark:divide-zinc-800/70">
                    @forelse ($coupons as $coupon)
                        @php
                            $expired = $coupon->expires_at !== null && $coupon->expires_at->isPast();
                            $upcoming = $coupon->starts_at !== null && $coupon->starts_at->isFuture();
                            $exhausted = $coupon->usage_limit !== null && $coupon->used_count >= $coupon->usage_limit;
                        @endphp
                        <tr class="hover:bg-zinc-50/70 dark:hover:bg-zinc-800/30">
                            <td class="px-5 py-3.5">
                                <p class="font-mono font-semibold text-zinc-950 dark:text-white">{{ $coupon->code }}</p>
                                <p class="text-xs text-zinc-500">{{ $coupon->name }}</p>
                            </td>
                            <td class="px-5 py-3.5 tabular-nums">
                                {{ $coupon->discount_type === \App\Enums\CouponType::Percentage ? rtrim(rtrim(number_format((float) $coupon->discount_value, 2), '0'), '.').'%' : '৳'.number_format((float) $coupon->discount_value, 2) }}
                                @if ($coupon->max_discount_amount)
                                    <span class="text-xs text-zinc-500">(max ৳{{ number_format((float) $coupon->max_discount_amount, 2) }})</span>
                                @endif
                                @if ($coupon->free_shipping)
                                    <x-admin.badge variant="success">Free shipping</x-admin.badge>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 tabular-nums">৳{{ number_format((float) $coupon->min_order_amount, 2) }}</td>
                            <td class="px-5 py-3.5 tabular-nums">{{ $coupon->used_count }}{{ $coupon->usage_limit ? ' / '.$coupon->usage_limit : '' }}</td>
                            <td class="px-5 py-3.5 text-xs text-zinc-500">
                                {{ $coupon->starts_at?->format('M d, Y') ?? 'Any time' }} → {{ $coupon->expires_at?->format('M d, Y') ?? 'No expiry' }}
                            </td>
                            <td class="px-5 py-3.5">
                                @if (! $coupon->is_active)
                                    <x-admin.badge>Inactive</x-admin.badge>
                                @elseif ($expired)
                                    <x-admin.badge variant="danger">Expired</x-admin.badge>
                                @elseif ($exhausted)
                                    <x-admin.badge variant="warning">Used up</x-admin.badge>
                                @elseif ($upcoming)
                                    <x-admin.badge variant="warning">Scheduled</x-admin.badge>
                                @else
                                    <x-admin.badge variant="success">Active</x-admin.badge>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 text-right">
                                <div class="inline-flex items-center gap-1.5">
                                    <a href="{{ route('admin.coupons.edit', $coupon) }}" class="rounded-md p-1.5 text-zinc-500 hover:bg-zinc-100 hover:text-zinc-900 dark:hover:bg-zinc-800 dark:hover:text-white">
                                        <i data-lucide="pencil" class="h-4 w-4"></i>
                                    </a>
                                    <form method="POST" action="{{ route('admin.coupons.destroy', $coupon) }}" onsubmit="return confirm('Delete coupon {{ addslashes($coupon->code) }}?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="rounded-md p-1.5 text-zinc-500 hover:bg-rose-50 hover:text-rose-600 dark:hover:bg-rose-950/40">
                                            <i data-lucide="trash-2" class="h-4 w-4"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-5 py-12 text-center text-sm text-zinc-500">No coupons found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($coupons->hasPages())
            <div class="border-t border-zinc-200/80 px-5 py-3 dark:border-zinc-800">{{ $coupons->links() }}</div>
        @endif
    </x-admin.card>
@endsection
