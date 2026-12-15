@extends('layouts.storefront')

@section('title', 'Address Book')
@section('robots', 'noindex,nofollow')

@section('content')
    <div class="mx-auto max-w-[1360px] px-4 py-10 sm:px-6 lg:px-8">
        <h1 class="text-2xl font-semibold tracking-tight text-zinc-950">Address Book</h1>

        <div class="mt-8 grid grid-cols-1 gap-8 lg:grid-cols-4">
            <x-storefront.account-nav />

            <div class="space-y-6 lg:col-span-3">
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    @forelse ($addresses as $address)
                        <div class="rounded-xl border border-zinc-200 p-5 text-sm">
                            <div class="flex items-center justify-between">
                                <span class="font-semibold text-zinc-950">{{ $address->label }} @if($address->is_default_shipping)<span class="ml-1 rounded-full bg-zinc-100 px-2 py-0.5 text-[10px]">Default</span>@endif</span>
                                <form method="POST" action="{{ route('customer.addresses.destroy', $address) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-xs text-rose-600 hover:underline">Remove</button>
                                </form>
                            </div>
                            <p class="mt-2 font-medium text-zinc-800">{{ $address->recipient_name }} · {{ $address->phone }}</p>
                            <p class="mt-1 text-xs text-zinc-500">{{ $address->address_line }}, {{ $address->upazila_thana }}, {{ $address->district }}, {{ $address->division }}</p>
                        </div>
                    @empty
                        <p class="text-sm text-zinc-500">No saved addresses yet.</p>
                    @endforelse
                </div>

                <form
                    method="POST"
                    action="{{ route('customer.addresses.store') }}"
                    x-data="{ locations: @js($locations), division: 'Dhaka', district: 'Dhaka', get districts() { return this.locations[this.division] || []; } }"
                    class="rounded-2xl border border-zinc-200 p-6 space-y-4"
                >
                    @csrf
                    <h2 class="text-base font-semibold text-zinc-950">Add New Address</h2>
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <input type="text" name="label" placeholder="Label (Home, Office)" value="Home" required class="rounded-lg border border-zinc-300 px-3.5 py-2 text-sm">
                        <input type="text" name="recipient_name" placeholder="Recipient Name" value="{{ $customer->name }}" required class="rounded-lg border border-zinc-300 px-3.5 py-2 text-sm">
                        <input type="text" name="phone" placeholder="017XXXXXXXX" value="{{ $customer->phone }}" required class="rounded-lg border border-zinc-300 px-3.5 py-2 text-sm">
                        <select name="division" x-model="division" @change="district = districts[0] || ''" required class="rounded-lg border border-zinc-300 px-3.5 py-2 text-sm">
                            <template x-for="div in Object.keys(locations)" :key="div">
                                <option :value="div" x-text="div"></option>
                            </template>
                        </select>
                        <select name="district" x-model="district" required class="rounded-lg border border-zinc-300 px-3.5 py-2 text-sm">
                            <template x-for="dist in districts" :key="dist">
                                <option :value="dist" x-text="dist"></option>
                            </template>
                        </select>
                        <input type="text" name="upazila_thana" placeholder="Upazila / Thana" required class="rounded-lg border border-zinc-300 px-3.5 py-2 text-sm">
                        <input type="text" name="address_line" placeholder="House, Road, Block, Landmark" required class="sm:col-span-2 rounded-lg border border-zinc-300 px-3.5 py-2 text-sm">
                    </div>
                    <label class="flex items-center gap-2 text-xs">
                        <input type="checkbox" name="is_default_shipping" value="1" class="h-4 w-4 rounded border-zinc-300">
                        <span>Set as default shipping address</span>
                    </label>
                    <button type="submit" class="rounded-lg bg-zinc-950 px-5 py-2.5 text-xs font-semibold text-white">Save Address</button>
                </form>
            </div>
        </div>
    </div>
@endsection

