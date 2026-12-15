@extends('layouts.admin')

@section('title', 'Payments')
@section('breadcrumb', 'Sales & Fulfillment / Payments')

@section('content')
    <x-admin.page-header title="Payment Management" subtitle="Verify manual/COD payments, track gateway statuses, and inspect transactions." />

    <div class="mb-6 grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-6">
        @foreach ($gatewayStatuses as $gw)
            <div class="rounded-xl border border-zinc-200 bg-white p-3.5 text-xs dark:border-zinc-800 dark:bg-zinc-900">
                <p class="font-semibold text-zinc-950 dark:text-white">{{ $gw['label'] }}</p>
                <div class="mt-2">
                    <x-admin.badge :variant="$gw['configured'] ? 'success' : 'neutral'">
                        {{ $gw['configured'] ? 'Ready' : 'Not Configured' }}
                    </x-admin.badge>
                </div>
            </div>
        @endforeach
    </div>

    <x-admin.card :padded="false">
        <form method="GET" action="{{ route('admin.payments.index') }}" class="flex flex-wrap items-center gap-2.5 border-b border-zinc-200/80 px-5 py-3.5 dark:border-zinc-800">
            <select name="gateway" class="rounded-lg border border-zinc-200 bg-white px-3 py-2 text-sm dark:border-zinc-800 dark:bg-zinc-950">
                <option value="">All Gateways</option>
                @foreach ($methods as $m)
                    <option value="{{ $m->value }}" @selected($gateway === $m->value)>{{ $m->label() }}</option>
                @endforeach
            </select>
            <select name="status" class="rounded-lg border border-zinc-200 bg-white px-3 py-2 text-sm dark:border-zinc-800 dark:bg-zinc-950">
                <option value="">All Statuses</option>
                @foreach ($statuses as $s)
                    <option value="{{ $s->value }}" @selected($status === $s->value)>{{ $s->label() }}</option>
                @endforeach
            </select>
            <button type="submit" class="rounded-lg border border-zinc-200 px-3.5 py-2 text-sm font-medium dark:border-zinc-800">Filter</button>
        </form>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-zinc-200 text-sm dark:divide-zinc-800">
                <thead class="bg-zinc-50/70 text-left text-xs font-medium uppercase tracking-wider text-zinc-500 dark:bg-zinc-950/50">
                    <tr>
                        <th class="px-5 py-3">Reference</th>
                        <th class="px-5 py-3">Order</th>
                        <th class="px-5 py-3">Gateway</th>
                        <th class="px-5 py-3">Amount</th>
                        <th class="px-5 py-3">Status</th>
                        <th class="px-5 py-3">Paid At</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-200/70 dark:divide-zinc-800/70">
                    @forelse ($payments as $p)
                        <tr>
                            <td class="px-5 py-3.5">
                                <div class="font-mono text-xs font-semibold">{{ $p->merchant_reference }}</div>
                                @if ($p->transaction_id)
                                    <div class="font-mono text-[11px] text-zinc-500">TrxID: {{ $p->transaction_id }}</div>
                                @endif
                            </td>
                            <td class="px-5 py-3.5">
                                <a href="{{ route('admin.orders.show', $p->order_id) }}" class="font-mono text-xs font-semibold hover:underline">{{ $p->order?->order_number }}</a>
                            </td>
                            <td class="px-5 py-3.5 text-xs">{{ $p->gateway->label() }}</td>
                            <td class="px-5 py-3.5 font-semibold tabular-nums">৳{{ number_format((float) $p->amount, 2) }}</td>
                            <td class="px-5 py-3.5">
                                <x-admin.badge :variant="$p->status === \App\Enums\PaymentTransactionStatus::Completed ? 'success' : ($p->status === \App\Enums\PaymentTransactionStatus::Failed ? 'danger' : 'warning')">
                                    {{ $p->status->label() }}
                                </x-admin.badge>
                            </td>
                            <td class="px-5 py-3.5 text-xs tabular-nums text-zinc-500">{{ $p->paid_at?->format('M d, Y H:i') ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-5 py-10 text-center text-zinc-500">No payment transactions yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($payments->hasPages())
            <div class="border-t border-zinc-200/80 px-5 py-3 dark:border-zinc-800">{{ $payments->links() }}</div>
        @endif
    </x-admin.card>
@endsection

