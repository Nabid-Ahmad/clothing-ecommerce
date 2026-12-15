@extends('layouts.admin')

@section('title', 'Couriers & Shipping')
@section('breadcrumb', 'Sales & Fulfillment / Couriers')

@section('content')
    <x-admin.page-header title="Courier & Delivery Providers" subtitle="Configure Pathao, Steadfast, RedX, and in-house delivery drivers. Credentials are stored encrypted." />

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
        @foreach ($couriers as $courier)
            <x-admin.card :title="$courier->name" :description="'Code: '.$courier->code.' · '.$courier->shipments_count.' shipments'">
                <x-slot:header>
                    <x-admin.badge :variant="$courier->is_configured ? 'success' : 'neutral'">
                        {{ $courier->is_configured ? 'Configured' : 'Not Configured' }}
                    </x-admin.badge>
                </x-slot:header>

                <form method="POST" action="{{ route('admin.couriers.update', $courier) }}" class="space-y-3 text-sm">
                    @csrf
                    @method('PUT')

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs text-zinc-500">Inside Dhaka Fee (৳)</label>
                            <input type="number" step="0.01" name="inside_dhaka_fee" value="{{ $courier->inside_dhaka_fee }}" required class="mt-1 w-full rounded-lg border border-zinc-200 px-3 py-1.5 text-sm dark:border-zinc-700 dark:bg-zinc-950">
                        </div>
                        <div>
                            <label class="block text-xs text-zinc-500">Outside Dhaka Fee (৳)</label>
                            <input type="number" step="0.01" name="outside_dhaka_fee" value="{{ $courier->outside_dhaka_fee }}" required class="mt-1 w-full rounded-lg border border-zinc-200 px-3 py-1.5 text-sm dark:border-zinc-700 dark:bg-zinc-950">
                        </div>
                    </div>

                    @if ($courier->code !== 'manual')
                        <div class="grid grid-cols-1 gap-2 sm:grid-cols-2">
                            <input type="password" name="api_key" placeholder="API Key (leave blank to keep)" class="rounded-lg border border-zinc-200 px-3 py-1.5 text-xs dark:border-zinc-700 dark:bg-zinc-950">
                            <input type="password" name="api_secret" placeholder="API Secret (optional)" class="rounded-lg border border-zinc-200 px-3 py-1.5 text-xs dark:border-zinc-700 dark:bg-zinc-950">
                        </div>
                    @endif

                    <div class="flex items-center justify-between pt-1">
                        <div class="flex items-center gap-4 text-xs">
                            <label class="flex items-center gap-1.5">
                                <input type="checkbox" name="is_active" value="1" @checked($courier->is_active) class="h-4 w-4 rounded">
                                <span>Active</span>
                            </label>
                            @if ($courier->code !== 'manual')
                                <label class="flex items-center gap-1.5">
                                    <input type="checkbox" name="sandbox_mode" value="1" @checked($courier->sandbox_mode) class="h-4 w-4 rounded">
                                    <span>Sandbox Mode</span>
                                </label>
                            @endif
                        </div>

                        @can('couriers.manage', 'admin')
                            <button type="submit" class="rounded-lg bg-zinc-950 px-4 py-1.5 text-xs font-semibold text-white dark:bg-white dark:text-zinc-950">Save</button>
                        @endcan
                    </div>
                </form>
            </x-admin.card>
        @endforeach
    </div>

    <div class="mt-6">
        <x-admin.card title="Recent Courier API Logs" :padded="false">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-zinc-200 text-xs dark:divide-zinc-800">
                    <thead class="bg-zinc-50 text-left uppercase text-zinc-500 dark:bg-zinc-950">
                        <tr>
                            <th class="px-5 py-3">Time</th>
                            <th class="px-5 py-3">Courier</th>
                            <th class="px-5 py-3">Order</th>
                            <th class="px-5 py-3">Status</th>
                            <th class="px-5 py-3">Message</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-200/70 dark:divide-zinc-800/70">
                        @forelse ($recentLogs as $log)
                            <tr>
                                <td class="px-5 py-3 tabular-nums text-zinc-500">{{ $log->created_at?->format('Y-m-d H:i:s') }}</td>
                                <td class="px-5 py-3 font-medium">{{ $log->courier?->name }}</td>
                                <td class="px-5 py-3 font-mono">{{ $log->order?->order_number ?? '—' }}</td>
                                <td class="px-5 py-3">
                                    <x-admin.badge :variant="$log->is_success ? 'success' : 'danger'">{{ $log->is_success ? 'OK' : 'Failed' }}</x-admin.badge>
                                </td>
                                <td class="px-5 py-3 text-zinc-500">{{ $log->error_message ?? 'Dispatched' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-5 py-8 text-center text-zinc-500">No courier API calls logged yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-admin.card>
    </div>
@endsection

