@extends('layouts.storefront')

@section('title', 'Create Account')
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
                        <i data-lucide="user-plus" class="h-3.5 w-3.5"></i>
                        Join Today
                    </span>
                    <h2 class="mt-6 text-3xl font-extrabold leading-tight tracking-tight">
                        Create Your
                        <span class="block font-accent font-semibold italic text-emerald-400">{{ $brandName }} Account</span>
                    </h2>
                    <p class="mt-3 text-sm leading-relaxed text-slate-300">
                        Register in seconds to enjoy faster checkout, order tracking, wishlist saving, and easy exchanges across Bangladesh.
                    </p>
                </div>

                <ul class="relative my-8 space-y-3.5 text-sm text-slate-200">
                    @foreach ([
                        ['truck', 'Fast delivery across all 64 districts in Bangladesh'],
                        ['badge-percent', 'Access seasonal offers & exclusive coupon codes'],
                        ['refresh-ccw', 'Hassle-free returns & real-time order updates'],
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
                    <span>Your personal details are kept strictly private</span>
                </div>
            </div>

            {{-- Right Form Panel --}}
            <div class="p-6 sm:p-10 lg:col-span-7 lg:p-12" x-data="{ showPass: false }">
                {{-- Auth Switch Tabs --}}
                <div class="inline-grid grid-cols-2 rounded-xl bg-slate-100 p-1">
                    <a href="{{ route('login') }}" class="rounded-lg px-5 py-2 text-center text-xs font-semibold text-slate-500 transition hover:text-ink">
                        Sign In
                    </a>
                    <a href="{{ route('register') }}" class="rounded-lg bg-white px-5 py-2 text-center text-xs font-bold text-ink shadow-xs">
                        Register
                    </a>
                </div>

                <div class="mt-6">
                    <h1 class="text-2xl font-extrabold tracking-tight text-ink sm:text-3xl">Create Customer Account</h1>
                    <p class="mt-1.5 text-sm text-slate-500">Register with your email and Bangladesh mobile number.</p>
                </div>

                @if ($errors->any())
                    <div class="mt-5 flex items-start gap-2.5 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs font-medium text-rose-800">
                        <i data-lucide="alert-circle" class="mt-0.5 h-4 w-4 shrink-0 text-rose-600"></i>
                        <span>{{ $errors->first() }}</span>
                    </div>
                @endif

                <form method="POST" action="{{ route('register.store') }}" class="mt-6 space-y-4">
                    @csrf

                    <div>
                        <label for="name" class="block text-xs font-bold uppercase tracking-wider text-slate-600">Full Name</label>
                        <div class="relative mt-1.5">
                            <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400">
                                <i data-lucide="user" class="h-4 w-4"></i>
                            </span>
                            <input
                                id="name"
                                name="name"
                                type="text"
                                value="{{ old('name') }}"
                                required
                                autofocus
                                placeholder="Your full name"
                                class="block w-full rounded-xl border border-slate-200 bg-slate-50/50 py-3 pl-10 pr-4 text-sm text-ink placeholder:text-slate-400 transition focus:border-brand focus:bg-white focus:outline-none focus:ring-2 focus:ring-brand/15"
                            >
                        </div>
                    </div>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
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
                                    placeholder="you@example.com"
                                    class="block w-full rounded-xl border border-slate-200 bg-slate-50/50 py-3 pl-10 pr-4 text-sm text-ink placeholder:text-slate-400 transition focus:border-brand focus:bg-white focus:outline-none focus:ring-2 focus:ring-brand/15"
                                >
                            </div>
                        </div>

                        <div>
                            <label for="phone" class="block text-xs font-bold uppercase tracking-wider text-slate-600">Mobile (Optional)</label>
                            <div class="relative mt-1.5">
                                <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400">
                                    <i data-lucide="phone" class="h-4 w-4"></i>
                                </span>
                                <input
                                    id="phone"
                                    name="phone"
                                    type="text"
                                    value="{{ old('phone') }}"
                                    placeholder="017XXXXXXXX"
                                    class="block w-full rounded-xl border border-slate-200 bg-slate-50/50 py-3 pl-10 pr-4 text-sm text-ink placeholder:text-slate-400 transition focus:border-brand focus:bg-white focus:outline-none focus:ring-2 focus:ring-brand/15"
                                >
                            </div>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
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
                                    placeholder="Min. 8 characters"
                                    class="block w-full rounded-xl border border-slate-200 bg-slate-50/50 py-3 pl-10 pr-10 text-sm text-ink placeholder:text-slate-400 transition focus:border-brand focus:bg-white focus:outline-none focus:ring-2 focus:ring-brand/15"
                                >
                                <button
                                    type="button"
                                    @click="showPass = !showPass"
                                    class="absolute inset-y-0 right-0 flex items-center pr-3 text-slate-400 hover:text-slate-700"
                                    aria-label="Toggle password visibility"
                                >
                                    <i x-show="!showPass" data-lucide="eye" class="h-4 w-4"></i>
                                    <i x-show="showPass" x-cloak data-lucide="eye-off" class="h-4 w-4"></i>
                                </button>
                            </div>
                        </div>

                        <div>
                            <label for="password_confirmation" class="block text-xs font-bold uppercase tracking-wider text-slate-600">Confirm Password</label>
                            <div class="relative mt-1.5">
                                <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400">
                                    <i data-lucide="shield-check" class="h-4 w-4"></i>
                                </span>
                                <input
                                    id="password_confirmation"
                                    name="password_confirmation"
                                    :type="showPass ? 'text' : 'password'"
                                    required
                                    placeholder="Repeat password"
                                    class="block w-full rounded-xl border border-slate-200 bg-slate-50/50 py-3 pl-10 pr-4 text-sm text-ink placeholder:text-slate-400 transition focus:border-brand focus:bg-white focus:outline-none focus:ring-2 focus:ring-brand/15"
                                >
                            </div>
                        </div>
                    </div>

                    <button
                        type="submit"
                        class="mt-2 flex w-full items-center justify-center gap-2 rounded-xl bg-brand px-5 py-3.5 text-sm font-bold text-white shadow-sm transition hover:bg-brand-dark"
                    >
                        <span>Create Account</span>
                        <i data-lucide="arrow-right" class="h-4 w-4"></i>
                    </button>
                </form>

                <div class="mt-6 border-t border-slate-100 pt-5 text-center text-xs text-slate-500">
                    Already have an account?
                    <a href="{{ route('login') }}" class="font-bold text-brand hover:underline">Sign In</a>
                </div>
            </div>
        </div>
    </div>
@endsection
