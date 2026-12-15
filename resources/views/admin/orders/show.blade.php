@extends('layouts.admin')

@section('title', 'Order '.$order->order_number)
@section('breadcrumb', 'Sales & Fulfillment / Orders / '.$order->order_number)

@section('content')
    <x-admin.page-header :title="'Order '.$order->order_number" :subtitle="'Placed '.$order->placed_at?->format('M d, Y h:i A').' · '.$order->payment_method->label()">
        <x-slot:actions>
            <a href="{{ route('admin.orders.invoice', $order) }}" target="_blank" class="inline-flex items-center gap-2 rounded-lg border border-zinc-200 px-3.5 py-2 text-sm font-medium hover:bg-zinc-50 dark:border-zinc-800 dark:hover:bg-zinc-800">
                <i data-lucide="printer" class="h-4 w-4"></i>
                Print Invoice
            </a>
            <a href="{{ route('admin.orders.index') }}" class="rounded-lg border border-zinc-200 px-3.5 py-2 text-sm font-medium hover:bg-zinc-50 dark:border-zinc-800 dark:hover:bg-zinc-800">Back</a>
        </x-slot:actions>
    </x-admin.page-header>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        {{-- Left Column: Items, Payments, Shipments, Timeline --}}
        <div class="space-y-6 lg:col-span-2">
            {{-- Items Snapshot --}}
            <x-admin.card title="Order Items (Immutable Snapshot)" :padded="false">
                <table class="min-w-full divide-y divide-zinc-200 text-sm dark:divide-zinc-800">
                    <thead class="bg-zinc-50/70 text-left text-xs font-medium uppercase tracking-wider text-zinc-500 dark:bg-zinc-950/50">
                        <tr>
                            <th class="px-5 py-3">Item</th>
                            <th class="px-5 py-3 text-right">Unit Price</th>
                            <th class="px-5 py-3 text-right">Qty</th>
                            <th class="px-5 py-3 text-right">Line Total</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-200/70 dark:divide-zinc-800/70">
                        @foreach ($order->items as $item)
                            <tr>
                                <td class="px-5 py-3.5">
                                    <div class="font-medium text-zinc-950 dark:text-white">{{ $item->product_name }}</div>
                                    <div class="text-xs text-zinc-500">
                                        @if ($item->variant_name) {{ $item->variant_name }} · @endif
                                        <span class="font-mono">{{ $item->sku }}</span>
                                    </div>
                                </td>
                                <td class="px-5 py-3.5 text-right tabular-nums">৳{{ number_format((float) $item->unit_price, 2) }}</td>
                                <td class="px-5 py-3.5 text-right tabular-nums">{{ $item->quantity }}</td>
                                <td class="px-5 py-3.5 text-right font-semibold tabular-nums">৳{{ number_format((float) $item->line_total, 2) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                <div class="border-t border-zinc-200 px-5 py-4 text-sm dark:border-zinc-800">
                    <dl class="ml-auto max-w-xs space-y-1.5">
                        <div class="flex justify-between"><dt class="text-zinc-500">Subtotal</dt><dd class="tabular-nums">৳{{ number_format((float) $order->subtotal, 2) }}</dd></div>
                        @if ((float) $order->discount_amount > 0)
                            <div class="flex justify-between text-emerald-600"><dt>Discount{{ $order->coupon_code ? ' ('.$order->coupon_code.')' : '' }}</dt><dd class="tabular-nums">−৳{{ number_format((float) $order->discount_amount, 2) }}</dd></div>
                        @endif
                        <div class="flex justify-between"><dt class="text-zinc-500">Shipping</dt><dd class="tabular-nums">৳{{ number_format((float) $order->shipping_cost, 2) }}</dd></div>
                        <div class="flex justify-between border-t border-zinc-200 pt-2 font-semibold dark:border-zinc-800"><dt>Grand Total</dt><dd class="tabular-nums">৳{{ number_format((float) $order->grand_total, 2) }}</dd></div>
                        <div class="flex justify-between text-xs"><dt class="text-emerald-600">Paid</dt><dd class="tabular-nums text-emerald-600">৳{{ number_format((float) $order->paid_amount, 2) }}</dd></div>
                        <div class="flex justify-between text-xs"><dt class="text-rose-600">Due</dt><dd class="tabular-nums text-rose-600">৳{{ number_format((float) $order->due_amount, 2) }}</dd></div>
                    </dl>
                </div>
            </x-admin.card>

            {{-- Payments & Verification --}}
            <x-admin.card title="Payment Transactions">
                <div class="space-y-4">
                    @forelse ($order->payments as $payment)
                        <div class="rounded-xl border border-zinc-200 p-4 text-sm dark:border-zinc-800">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div>
                                    <span class="font-mono text-xs font-semibold">{{ $payment->merchant_reference }}</span>
                                    <span class="ml-2 text-xs text-zinc-500">{{ $payment->gateway->label() }}</span>
                                </div>
                                <div class="flex items-center gap-2">
                                    <span class="font-semibold tabular-nums">৳{{ number_format((float) $payment->amount, 2) }}</span>
                                    <x-admin.badge :variant="$payment->status === \App\Enums\PaymentTransactionStatus::Completed ? 'success' : ($payment->status === \App\Enums\PaymentTransactionStatus::Failed ? 'danger' : 'warning')">
                                        {{ $payment->status->label() }}
                                    </x-admin.badge>
                                </div>
                            </div>
                            @if ($payment->transaction_id)
                                <p class="mt-1 font-mono text-xs text-zinc-500">TrxID: {{ $payment->transaction_id }}</p>
                            @endif

                            @can('payments.manage', 'admin')
                                @if ($payment->status === \App\Enums\PaymentTransactionStatus::Pending || $payment->status === \App\Enums\PaymentTransactionStatus::Processing)
                                    <form method="POST" action="{{ route('admin.payments.verify', $payment) }}" class="mt-3 flex flex-wrap items-center gap-2 border-t border-zinc-100 pt-3 dark:border-zinc-800">
                                        @csrf
                                        <input type="text" name="transaction_id" placeholder="TrxID / COD Receipt #" class="rounded-lg border border-zinc-200 px-2.5 py-1.5 text-xs dark:border-zinc-700 dark:bg-zinc-950">
                                        <input type="number" step="0.01" name="amount" value="{{ $payment->amount }}" class="w-28 rounded-lg border border-zinc-200 px-2.5 py-1.5 text-xs tabular-nums dark:border-zinc-700 dark:bg-zinc-950">
                                        <button type="submit" class="rounded-lg bg-emerald-700 px-3 py-1.5 text-xs font-medium text-white hover:bg-emerald-800">Verify Paid</button>
                                    </form>
                                @elseif ($payment->status === \App\Enums\PaymentTransactionStatus::Completed)
                                    <form method="POST" action="{{ route('admin.payments.refund', $payment) }}" onsubmit="return confirm('Mark this payment as refunded?')" class="mt-3 border-t border-zinc-100 pt-3 dark:border-zinc-800">
                                        @csrf
                                        <button type="submit" class="rounded-lg border border-rose-300 px-3 py-1 text-xs font-medium text-rose-600 hover:bg-rose-50">Process Refund</button>
                                    </form>
                                @endif
                            @endcan
                        </div>
                    @empty
                        <p class="text-sm text-zinc-500">No payment records.</p>
                    @endforelse
                </div>
            </x-admin.card>

            {{-- Shipments & Courier Booking --}}
            <x-admin.card title="Courier & Shipments">
                @if ($order->shipments->isNotEmpty())
                    <div class="mb-5 space-y-3">
                        @foreach ($order->shipments as $shipment)
                            <div class="rounded-xl border border-zinc-200 p-4 text-sm dark:border-zinc-800">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <div>
                                        <span class="font-semibold">{{ $shipment->courier->name }}</span>
                                        @if ($shipment->is_return)
                                            <x-admin.badge variant="warning" class="ml-1">Return</x-admin.badge>
                                        @endif
                                        <div class="font-mono text-xs text-zinc-500">Tracking: {{ $shipment->tracking_number ?? 'Pending' }}</div>
                                    </div>
                                    <x-admin.badge>{{ $shipment->status->label() }}</x-admin.badge>
                                </div>
                                @if ($shipment->tracking_url)
                                    <a href="{{ $shipment->tracking_url }}" target="_blank" class="mt-2 inline-block text-xs font-medium underline">Open Courier Tracking →</a>
                                @endif
                                @can('couriers.manage', 'admin')
                                    <form method="POST" action="{{ route('admin.orders.shipments.status', [$order, $shipment]) }}" class="mt-3 flex flex-wrap items-center gap-2 border-t border-zinc-100 pt-3 dark:border-zinc-800">
                                        @csrf
                                        <select name="status" class="rounded-lg border border-zinc-200 px-2.5 py-1 text-xs dark:border-zinc-700 dark:bg-zinc-950">
                                            @foreach ($shipmentStatuses as $ss)
                                                <option value="{{ $ss->value }}" @selected($shipment->status === $ss)>{{ $ss->label() }}</option>
                                            @endforeach
                                        </select>
                                        <input type="text" name="failure_reason" placeholder="Failure reason (if failed)" class="rounded-lg border border-zinc-200 px-2.5 py-1 text-xs dark:border-zinc-700 dark:bg-zinc-950">
                                        <button type="submit" class="rounded-lg border border-zinc-300 px-3 py-1 text-xs font-medium hover:bg-zinc-50 dark:border-zinc-700">Update</button>
                                    </form>
                                @endcan
                            </div>
                        @endforeach
                    </div>
                @endif

                @can('couriers.manage', 'admin')
                    <form method="POST" action="{{ route('admin.orders.shipments.store', $order) }}" class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        @csrf
                        <select name="courier_id" required class="rounded-lg border border-zinc-200 px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950">
                            @foreach ($couriers as $c)
                                <option value="{{ $c->id }}">{{ $c->name }} {{ $c->is_configured ? '' : '(Not Configured)' }}</option>
                            @endforeach
                        </select>
                        <input type="text" name="tracking_number" placeholder="Tracking # (auto for manual)" class="rounded-lg border border-zinc-200 px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950">
                        <input type="number" step="0.01" name="cod_amount" value="{{ $order->due_amount }}" placeholder="COD Amount" class="rounded-lg border border-zinc-200 px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950">
                        <input type="number" step="0.01" name="delivery_fee" value="{{ $order->shipping_cost }}" placeholder="Delivery Fee" class="rounded-lg border border-zinc-200 px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950">
                        <button type="submit" class="sm:col-span-2 rounded-lg bg-zinc-950 py-2 text-xs font-semibold text-white hover:bg-zinc-800 dark:bg-white dark:text-zinc-950">
                            Create / Book Shipment
                        </button>
                    </form>
                @endcan
            </x-admin.card>

            {{-- Order Timeline --}}
            <x-admin.card title="Order Status Timeline">
                <ol class="space-y-4 border-l border-zinc-200 pl-4 dark:border-zinc-800">
                    @foreach ($order->statusHistories as $history)
                        <li class="text-sm">
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-semibold text-zinc-950 dark:text-white">{{ ucfirst(str_replace('_', ' ', $history->to_status)) }}</span>
                                <span class="text-xs tabular-nums text-zinc-500">{{ $history->created_at?->format('M d, Y H:i') }}</span>
                            </div>
                            @if ($history->comment)
                                <p class="mt-0.5 text-xs text-zinc-600 dark:text-zinc-400">{{ $history->comment }}</p>
                            @endif
                            <p class="mt-0.5 text-[11px] text-zinc-400">
                                By {{ $history->changedBy?->name ?? 'System' }} · {{ $history->is_customer_visible ? 'Customer visible' : 'Internal only' }}
                            </p>
                        </li>
                    @endforeach
                </ol>
            </x-admin.card>
        </div>

        {{-- Right Column: Status Transition, Customer, Notes --}}
        <div class="space-y-6">
            @can('orders.manage', 'admin')
                <x-admin.card title="Update Order Status">
                    <div class="mb-3 flex items-center justify-between text-xs">
                        <span class="text-zinc-500">Current Status</span>
                        <x-admin.badge>{{ $order->status->label() }}</x-admin.badge>
                    </div>
                    @if ($allowedStatuses !== [])
                        <form method="POST" action="{{ route('admin.orders.status', $order) }}" class="space-y-3">
                            @csrf
                            <select name="status" required class="w-full rounded-lg border border-zinc-200 px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950">
                                @foreach ($allowedStatuses as $next)
                                    <option value="{{ $next->value }}">{{ $next->label() }}</option>
                                @endforeach
                            </select>
                            <textarea name="comment" rows="2" placeholder="Reason / note..." class="w-full rounded-lg border border-zinc-200 px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950"></textarea>
                            <label class="flex items-center gap-2 text-xs">
                                <input type="checkbox" name="is_customer_visible" value="1" checked class="h-4 w-4 rounded">
                                <span>Visible to customer</span>
                            </label>
                            <label class="flex items-center gap-2 text-xs">
                                <input type="checkbox" name="restore_stock" value="1" checked class="h-4 w-4 rounded">
                                <span>Restore stock on Cancel/Return</span>
                            </label>
                            <button type="submit" class="w-full rounded-lg bg-zinc-950 py-2 text-xs font-semibold text-white dark:bg-white dark:text-zinc-950">Update Status</button>
                        </form>
                    @else
                        <p class="text-xs text-zinc-500">No further transitions available.</p>
                    @endif

                    @if (in_array($order->status, [\App\Enums\OrderStatus::Returned, \App\Enums\OrderStatus::Refunded], true) && $order->stock_deducted_at && ! $order->stock_restored_at)
                        @can('inventory.adjust', 'admin')
                            <form method="POST" action="{{ route('admin.orders.restock', $order) }}" onsubmit="return confirm('Add the returned items back to stock?')" class="mt-4 border-t border-zinc-100 pt-3 dark:border-zinc-800">
                                @csrf
                                <p class="mb-2 text-xs text-zinc-500">Returned goods have not been added back to stock yet. Inspect them first, then restock.</p>
                                <button type="submit" class="w-full rounded-lg border border-zinc-300 py-2 text-xs font-semibold dark:border-zinc-700">Restock Returned Items</button>
                            </form>
                        @endcan
                    @endif
                </x-admin.card>
            @endcan

            <x-admin.card title="Customer & Shipping">
                @php $addr = $order->shipping_address_json ?? []; @endphp
                <div class="space-y-2 text-sm">
                    <p class="font-semibold text-zinc-950 dark:text-white">{{ $order->customer_name }}</p>
                    <p class="text-zinc-600 dark:text-zinc-400">{{ $order->customer_phone }}</p>
                    @if ($order->customer_email)
                        <p class="text-xs text-zinc-500">{{ $order->customer_email }}</p>
                    @endif
                    <div class="border-t border-zinc-100 pt-2 text-xs text-zinc-600 dark:border-zinc-800 dark:text-zinc-400">
                        {{ $addr['address_line'] ?? '' }}<br>
                        {{ $addr['upazila_thana'] ?? '' }}, {{ $addr['district'] ?? '' }}, {{ $addr['division'] ?? '' }}
                    </div>
                    @if ($order->customer_note)
                        <div class="rounded-lg bg-amber-50 p-2.5 text-xs text-amber-900 dark:bg-amber-950/40 dark:text-amber-200">
                            <strong>Customer Note:</strong> {{ $order->customer_note }}
                        </div>
                    @endif
                </div>
            </x-admin.card>

            @can('orders.manage', 'admin')
                <x-admin.card title="Internal Admin Note">
                    <form method="POST" action="{{ route('admin.orders.note', $order) }}" class="space-y-3">
                        @csrf
                        <textarea name="admin_note" rows="3" class="w-full rounded-lg border border-zinc-200 px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950">{{ $order->admin_note }}</textarea>
                        <button type="submit" class="w-full rounded-lg border border-zinc-300 py-2 text-xs font-semibold hover:bg-zinc-50 dark:border-zinc-700">Save Note</button>
                    </form>
                </x-admin.card>
            @endcan
        </div>
    </div>
@endsection

