@extends('layouts.admin')

@section('title', $customer->name)
@section('breadcrumb', 'Customers / '.$customer->name)

@section('content')
    <x-admin.page-header :title="$customer->name" :subtitle="$customer->email.' · Joined '.$customer->created_at?->format('M d, Y')">
        <x-slot:actions>
            <a href="{{ route('admin.customers.index') }}" class="rounded-lg border border-zinc-200 px-4 py-2 text-sm font-medium hover:bg-zinc-50 dark:border-zinc-800 dark:hover:bg-zinc-800">Back to customers</a>
        </x-slot:actions>
    </x-admin.page-header>

    <div class="mb-6 grid grid-cols-2 gap-4 lg:grid-cols-4">
        <x-admin.stat-card label="Orders" :value="number_format($ordersCount)" icon="shopping-cart" hint="Excludes cancelled/returned" />
        <x-admin.stat-card label="Lifetime Spent" :value="'৳'.number_format($lifetimeSpent, 2)" icon="credit-card" />
        <x-admin.stat-card label="Wishlist Items" :value="number_format($wishlistCount)" icon="star" />
        <x-admin.stat-card label="Last Login" :value="$customer->last_login_at?->diffForHumans() ?? 'Never'" icon="activity" />
    </div>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            <x-admin.card title="Recent Orders" :padded="false">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-zinc-200 text-sm dark:divide-zinc-800">
                        <thead class="bg-zinc-50/70 text-left text-xs font-medium uppercase tracking-wider text-zinc-500 dark:bg-zinc-950/50">
                            <tr>
                                <th class="px-5 py-3">Order</th>
                                <th class="px-5 py-3">Placed</th>
                                <th class="px-5 py-3">Items</th>
                                <th class="px-5 py-3 text-right">Total</th>
                                <th class="px-5 py-3">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-zinc-200/70 dark:divide-zinc-800/70">
                            @forelse ($orders as $order)
                                <tr>
                                    <td class="px-5 py-3.5 font-medium">
                                        @can('orders.view', 'admin')
                                            <a href="{{ route('admin.orders.show', $order) }}" class="underline-offset-2 hover:underline">{{ $order->order_number }}</a>
                                        @else
                                            {{ $order->order_number }}
                                        @endcan
                                    </td>
                                    <td class="px-5 py-3.5 text-xs text-zinc-500">{{ $order->placed_at?->format('M d, Y') }}</td>
                                    <td class="px-5 py-3.5 tabular-nums">{{ $order->items->sum('quantity') }}</td>
                                    <td class="px-5 py-3.5 text-right tabular-nums">৳{{ number_format((float) $order->grand_total, 2) }}</td>
                                    <td class="px-5 py-3.5"><x-admin.badge>{{ $order->status->label() }}</x-admin.badge></td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="px-5 py-10 text-center text-sm text-zinc-500">This customer has not placed any orders yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </x-admin.card>

            <x-admin.card title="Saved Addresses">
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    @forelse ($customer->addresses as $address)
                        <div class="rounded-lg border border-zinc-200 p-4 text-sm dark:border-zinc-800">
                            <p class="font-semibold">{{ $address->label ?? 'Address' }}
                                @if ($address->is_default_shipping)
                                    <x-admin.badge variant="success">Default</x-admin.badge>
                                @endif
                            </p>
                            <p class="mt-1 text-zinc-600 dark:text-zinc-400">{{ $address->recipient_name }} · {{ $address->phone }}</p>
                            <p class="text-zinc-600 dark:text-zinc-400">{{ $address->address_line }}, {{ $address->upazila_thana }}, {{ $address->district }}, {{ $address->division }} {{ $address->postal_code }}</p>
                        </div>
                    @empty
                        <p class="text-sm text-zinc-500">No saved addresses.</p>
                    @endforelse
                </div>
            </x-admin.card>
        </div>

        <div class="space-y-6">
            <x-admin.card title="Account">
                <dl class="space-y-2 text-sm">
                    <div class="flex justify-between"><dt class="text-zinc-500">Phone</dt><dd>{{ $customer->phone ?? '—' }}</dd></div>
                    <div class="flex justify-between"><dt class="text-zinc-500">Email verified</dt><dd>{{ $customer->email_verified_at ? 'Yes' : 'No' }}</dd></div>
                    <div class="flex justify-between"><dt class="text-zinc-500">Marketing opt-in</dt><dd>{{ $customer->customerProfile?->marketing_opt_in ? 'Yes' : 'No' }}</dd></div>
                    <div class="flex items-center justify-between"><dt class="text-zinc-500">Status</dt>
                        <dd>
                            <x-admin.badge :variant="match ($customer->status) { \App\Enums\UserStatus::Active => 'success', \App\Enums\UserStatus::Banned => 'danger', default => 'warning' }">
                                {{ $customer->status->label() }}
                            </x-admin.badge>
                        </dd>
                    </div>
                </dl>

                @can('customers.manage', 'admin')
                    <form method="POST" action="{{ route('admin.customers.status', $customer) }}" class="mt-4 space-y-3 border-t border-zinc-100 pt-4 dark:border-zinc-800">
                        @csrf
                        <select name="status" class="w-full rounded-lg border border-zinc-200 px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950">
                            @foreach ($statuses as $option)
                                <option value="{{ $option->value }}" @selected($customer->status === $option)>{{ $option->label() }}</option>
                            @endforeach
                        </select>
                        <input type="text" name="reason" maxlength="300" placeholder="Reason (kept in activity log)" class="w-full rounded-lg border border-zinc-200 px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950">
                        <button type="submit" onclick="return confirm('Change this customer\'s account status?')" class="w-full rounded-lg bg-zinc-950 py-2 text-xs font-semibold text-white dark:bg-white dark:text-zinc-950">Update Status</button>
                        <p class="text-xs text-zinc-500">Inactive or banned customers are signed out and cannot log in or place orders.</p>
                    </form>
                @endcan
            </x-admin.card>

            <x-admin.card title="Internal Notes">
                @can('customers.manage', 'admin')
                    <form method="POST" action="{{ route('admin.customers.notes', $customer) }}" class="space-y-3">
                        @csrf
                        <textarea name="notes" rows="4" maxlength="2000" class="w-full rounded-lg border border-zinc-200 px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950">{{ old('notes', $customer->customerProfile?->notes) }}</textarea>
                        <button type="submit" class="w-full rounded-lg border border-zinc-300 py-2 text-xs font-semibold dark:border-zinc-700">Save Notes</button>
                    </form>
                @else
                    <p class="whitespace-pre-line text-sm text-zinc-600 dark:text-zinc-400">{{ $customer->customerProfile?->notes ?? 'No notes.' }}</p>
                @endcan
            </x-admin.card>
        </div>
    </div>
@endsection
