@extends('layouts.storefront')

@section('title', 'Sign In')
@section('robots', 'noindex,follow')

@section('content')
    @php
        $brandName = $cmsHeader['site_name'] ?? ($storeSettings['general.site_name'] ?? config('app.name', 'Atelier BD'));
    @endphp

    <div class="mx-auto max-w-[1100px] px-4 py-10 sm:px-6 lg:py-16">
        <div class="grid overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-[0_20px_60px_-28px_rgba(15,23,42,0.22)] lg:grid-cols-12">
            {{-- Left Editorial Brand Panel --}}
            <div class="relative hidden flex-col justify-between overflow-hidden bg-night p-10 text-white lg:col-span-5 lg:flex">
                <div aria-hidden="true" class="absolute inset-0 bg-[radial-gradient(ellipse_at_85%_15%,rgba(22,163,107,0.45),transparent_55%),radial-gradient(ellipse_at_10%_90%,rgba(52,211,153,0.18),transparent_50%),linear-gradient(155deg,#040D0C_0%,#0B1F18_55%,#040D0C_100%)]"></div>

                <div class="relative">
                    <span class="inline-flex items-center gap-1.5 rounded-full border border-emerald-400/30 bg-emerald-400/10 px-3 py-1 text-[11px] font-bold uppercase tracking-[0.14em] text-emerald-300">
                        <i data-lucide="sparkles" class="h-3.5 w-3.5"></i>
                        Member Access
                    </span>
                    <h2 class="mt-6 text-3xl font-extrabold leading-tight tracking-tight">
                        Welcome Back to
                        <span class="block font-accent font-semibold italic text-emerald-400">{{ $brandName }}</span>
                    </h2>
                    <p class="mt-3 text-sm leading-relaxed text-slate-300">
                        Sign in to manage your orders, track shipments live, and check out faster with saved Bangladesh addresses.
                    </p>
                </div>

                <ul class="relative my-8 space-y-3.5 text-sm text-slate-200">
                    @foreach ([
                        ['package-check', 'Live order history & instant invoice downloads'],
                        ['map-pin', 'Saved Dhaka & nationwide delivery addresses'],
                        ['heart', 'Sync your wishlist & shopping bag across devices'],
                    ] as [$icon, $benefit])
                        <li class="flex items-center gap-3">
                            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-xl bg-white/10 text-emerald-300">
                                <i data-lucide="{{ $icon }}" class="h-4 w-4"></i>
                            </span>
                            <span class="text-xs font-medium leading-snug">{{ $benefit }}</span>
                        </li>
                    @endforeach
                </ul>

                <div class="relative flex items-center gap-2 border-t border-white/10 pt-5 text-xs text-slate-400">
                    <i data-lucide="shield-check" class="h-4 w-4 text-emerald-400"></i>
                    <span>Secure checkout · Cash on Delivery across Bangladesh</span>
                </div>
            </div>

            {{-- Right Form Panel --}}
            <div class="p-6 sm:p-10 lg:col-span-7 lg:p-12" x-data="{ showPass: false }">
                {{-- Auth Switch Tabs --}}
                <div class="inline-grid grid-cols-2 rounded-xl bg-slate-100 p-1">
                    <a href="{{ route('login') }}" class="rounded-lg bg-white px-5 py-2 text-center text-xs font-bold text-ink shadow-xs">
                        Sign In
                    </a>
                    <a href="{{ route('register') }}" class="rounded-lg px-5 py-2 text-center text-xs font-semibold text-slate-500 transition hover:text-ink">
                        Register
                    </a>
                </div>

                <div class="mt-6">
                    <h1 class="text-2xl font-extrabold tracking-tight text-ink sm:text-3xl">Sign In</h1>
                    <p class="mt-1.5 text-sm text-slate-500">Enter your email and password to access your account.</p>
                </div>

                @if ($errors->any())
                    <div class="mt-5 flex items-start gap-2.5 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs font-medium text-rose-800">
                        <i data-lucide="alert-circle" class="mt-0.5 h-4 w-4 shrink-0 text-rose-600"></i>
                        <span>{{ $errors->first() }}</span>
                    </div>
                @endif

                <form method="POST" action="{{ route('login.store') }}" class="mt-6 space-y-5">
                    @csrf

                    <div>
                        <label for="email" class="block text-xs font-bold uppercase tracking-wider text-slate-600">Email Address</label>
                        <div class="relative mt-1.5">
                            <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400">
                                <i data-lucide="mail" class="h-4 w-4"></i>
                            </span>
                            <input
                                id="email"
                                name="email"
                                type="email"
                                value="{{ old('email') }}"
                                required
                                autofocus
                                placeholder="you@example.com"
                                class="block w-full rounded-xl border border-slate-200 bg-slate-50/50 py-3 pl-10 pr-4 text-sm text-ink placeholder:text-slate-400 transition focus:border-brand focus:bg-white focus:outline-none focus:ring-2 focus:ring-brand/15"
                            >
                        </div>
                    </div>

                    <div>
                        <label for="password" class="block text-xs font-bold uppercase tracking-wider text-slate-600">Password</label>
                        <div class="relative mt-1.5">
                            <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400">
                                <i data-lucide="lock" class="h-4 w-4"></i>
                            </span>
                            <input
                                id="password"
                                name="password"
                                :type="showPass ? 'text' : 'password'"
                                required
                                placeholder="Enter your password"
                                class="block w-full rounded-xl border border-slate-200 bg-slate-50/50 py-3 pl-10 pr-11 text-sm text-ink placeholder:text-slate-400 transition focus:border-brand focus:bg-white focus:outline-none focus:ring-2 focus:ring-brand/15"
                            >
                            <button
                                type="button"
                                @click="showPass = !showPass"
                                class="absolute inset-y-0 right-0 flex items-center pr-3.5 text-slate-400 hover:text-slate-700"
                                aria-label="Toggle password visibility"
                            >
                                <i x-show="!showPass" data-lucide="eye" class="h-4 w-4"></i>
                                <i x-show="showPass" x-cloak data-lucide="eye-off" class="h-4 w-4"></i>
                            </button>
                        </div>
                    </div>

                    <div class="flex items-center justify-between text-xs">
                        <label class="inline-flex cursor-pointer items-center gap-2 font-medium text-slate-600">
                            <input type="checkbox" name="remember" value="1" class="h-4 w-4 rounded border-slate-300 accent-brand">
                            <span>Remember me</span>
                        </label>
                        <a href="{{ route('order.track') }}" class="font-semibold text-brand hover:underline">Track order as guest</a>
                    </div>

                    <button
                        type="submit"
                        class="flex w-full items-center justify-center gap-2 rounded-xl bg-brand px-5 py-3.5 text-sm font-bold text-white shadow-sm transition hover:bg-brand-dark"
                    >
                        <span>Sign In</span>
                        <i data-lucide="arrow-right" class="h-4 w-4"></i>
                    </button>
                </form>

                <div class="mt-7 border-t border-slate-100 pt-6 text-center">
                    <p class="text-xs text-slate-500">Don't have an account yet? Please register first.</p>
                    <a
                        href="{{ route('register') }}"
                        class="mt-3 inline-flex w-full items-center justify-center gap-2 rounded-xl border border-slate-200 bg-slate-50 px-5 py-3 text-sm font-bold text-ink transition hover:border-brand hover:bg-brand-soft/50 hover:text-brand"
                    >
                        <i data-lucide="user-plus" class="h-4 w-4"></i>
                        Create New Account
                    </a>
                </div>
            </div>
        </div>
    </div>
@endsection
