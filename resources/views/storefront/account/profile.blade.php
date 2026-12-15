@extends('layouts.storefront')

@section('title', 'Profile & Settings')
@section('robots', 'noindex,nofollow')

@section('content')
    <div class="mx-auto max-w-[1360px] px-4 py-10 sm:px-6 lg:px-8">
        <h1 class="text-2xl font-semibold tracking-tight text-zinc-950">Profile &amp; Settings</h1>

        <div class="mt-8 grid grid-cols-1 gap-8 lg:grid-cols-4">
            <x-storefront.account-nav />

            <div class="space-y-6 lg:col-span-3">
                <form method="POST" action="{{ route('customer.profile.update') }}" class="rounded-2xl border border-zinc-200 p-6 space-y-4">
                    @csrf
                    @method('PUT')
                    <h2 class="text-base font-semibold text-zinc-950">Personal Details</h2>
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label class="block text-xs font-medium uppercase tracking-wider text-zinc-500">Full Name</label>
                            <input type="text" name="name" value="{{ old('name', $customer->name) }}" required class="mt-1.5 w-full rounded-lg border border-zinc-300 px-3.5 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-medium uppercase tracking-wider text-zinc-500">Email</label>
                            <input type="email" name="email" value="{{ old('email', $customer->email) }}" required class="mt-1.5 w-full rounded-lg border border-zinc-300 px-3.5 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-medium uppercase tracking-wider text-zinc-500">Phone (BD)</label>
                            <input type="text" name="phone" value="{{ old('phone', $customer->phone) }}" class="mt-1.5 w-full rounded-lg border border-zinc-300 px-3.5 py-2 text-sm">
                        </div>
                        <div class="flex items-end pb-2">
                            <label class="flex items-center gap-2 text-sm">
                                <input type="checkbox" name="marketing_opt_in" value="1" @checked($customer->customerProfile?->marketing_opt_in) class="h-4 w-4 rounded border-zinc-300">
                                <span>Receive seasonal updates</span>
                            </label>
                        </div>
                    </div>
                    <button type="submit" class="rounded-lg bg-zinc-950 px-5 py-2.5 text-xs font-semibold text-white">Save Profile</button>
                </form>

                <form method="POST" action="{{ route('customer.password.update') }}" class="rounded-2xl border border-zinc-200 p-6 space-y-4">
                    @csrf
                    @method('PUT')
                    <h2 class="text-base font-semibold text-zinc-950">Change Password</h2>
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                        <div>
                            <label class="block text-xs font-medium uppercase tracking-wider text-zinc-500">Current Password</label>
                            <input type="password" name="current_password" required class="mt-1.5 w-full rounded-lg border border-zinc-300 px-3.5 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-medium uppercase tracking-wider text-zinc-500">New Password</label>
                            <input type="password" name="password" required class="mt-1.5 w-full rounded-lg border border-zinc-300 px-3.5 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-medium uppercase tracking-wider text-zinc-500">Confirm Password</label>
                            <input type="password" name="password_confirmation" required class="mt-1.5 w-full rounded-lg border border-zinc-300 px-3.5 py-2 text-sm">
                        </div>
                    </div>
                    <button type="submit" class="rounded-lg bg-zinc-950 px-5 py-2.5 text-xs font-semibold text-white">Update Password</button>
                </form>
            </div>
        </div>
    </div>
@endsection

