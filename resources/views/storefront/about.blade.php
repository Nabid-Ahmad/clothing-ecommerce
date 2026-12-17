@extends('layouts.storefront')

@section('title', 'About '.$siteName)
@section('meta_description', 'Discover '.$siteName.' — modern minimal clothing crafted for comfort, honest pricing, and nationwide delivery across Bangladesh.')

@section('content')
    <div class="mx-auto max-w-[1320px] space-y-12 px-4 pt-4 pb-16 sm:px-6 lg:space-y-16 lg:px-8">

        {{-- Breadcrumb --}}
        <x-storefront.breadcrumb :items="[
            ['label' => 'Home', 'url' => route('home')],
            ['label' => 'About Us', 'url' => null],
        ]" />

        {{-- 1. Editorial Hero Section --}}
        <section class="relative isolate overflow-hidden rounded-3xl bg-night text-white">
            <div aria-hidden="true" class="absolute inset-0 bg-[radial-gradient(ellipse_at_80%_20%,rgba(22,163,107,0.42),transparent_55%),radial-gradient(ellipse_at_10%_90%,rgba(52,211,153,0.18),transparent_45%),linear-gradient(135deg,#040D0C_0%,#0B1F18_50%,#040D0C_100%)]"></div>

            <div class="relative grid grid-cols-1 items-center gap-10 px-6 py-12 sm:px-12 sm:py-16 lg:grid-cols-12 lg:px-16 lg:py-20">
                <div class="lg:col-span-7">
                    <span class="inline-flex items-center gap-2 rounded-full border border-emerald-400/30 bg-emerald-400/10 px-3.5 py-1.5 text-[11px] font-bold uppercase tracking-[0.16em] text-emerald-300">
                        <i data-lucide="sparkles" class="h-3.5 w-3.5"></i>
                        {{ $cmsHomepage['about_badge'] ?? 'Our Story · Bangladesh' }}
                    </span>

                    <h1 class="mt-5 text-3xl font-extrabold leading-[1.1] tracking-tight text-white sm:text-4xl lg:text-[52px]">
                        {{ $cmsHomepage['about_hero_title'] ?? 'Refined Wardrobe Essentials' }}
                        <span class="block font-accent font-semibold italic text-emerald-400">{{ $cmsHomepage['about_hero_highlight'] ?? 'Crafted for Everyday Living.' }}</span>
                    </h1>

                    <p class="mt-5 max-w-xl text-sm leading-relaxed text-slate-300 sm:text-base">
                        {{ $cmsHomepage['about_hero_intro'] ?? '' }}
                    </p>

                    <div class="mt-8 flex flex-wrap items-center gap-3">
                        <a href="{{ route('shop.index') }}" class="inline-flex items-center gap-2 rounded-full bg-emerald-400 px-6 py-3 text-sm font-bold text-night shadow-lg transition hover:brightness-110">
                            Explore Collection
                            <i data-lucide="arrow-right" class="h-4 w-4"></i>
                        </a>
                        <a href="{{ route('order.track') }}" class="inline-flex items-center gap-2 rounded-full border border-white/25 bg-white/10 px-6 py-3 text-sm font-semibold text-white backdrop-blur-sm transition hover:bg-white hover:text-night">
                            <i data-lucide="map-pin" class="h-4 w-4"></i>
                            Track Order
                        </a>
                    </div>
                </div>

                {{-- Visual Collage --}}
                <div class="lg:col-span-5">
                    @if ($showcaseImages->isNotEmpty())
                        <div class="grid grid-cols-2 gap-3 sm:gap-4">
                            @foreach ($showcaseImages->take(2) as $idx => $img)
                                <a
                                    href="{{ $img['link'] }}"
                                    class="group relative block aspect-[4/5] overflow-hidden rounded-2xl border border-white/15 bg-white/5 shadow-2xl {{ $idx === 1 ? 'mt-6' : '' }}"
                                >
                                    <img
                                        src="{{ $img['url'] }}"
                                        alt="{{ $img['alt'] }}"
                                        class="h-full w-full object-cover transition duration-500 group-hover:scale-105"
                                    >
                                    <span class="absolute inset-x-0 bottom-0 bg-gradient-to-t from-black/80 via-black/30 to-transparent p-3 pt-10">
                                        <span class="block truncate text-xs font-semibold text-white">{{ $img['name'] }}</span>
                                    </span>
                                </a>
                            @endforeach
                        </div>
                    @else
                        <div class="grid grid-cols-2 gap-3">
                            <div class="rounded-2xl border border-white/10 bg-white/5 p-6 backdrop-blur-sm">
                                <p class="text-3xl font-extrabold text-emerald-400">64</p>
                                <p class="mt-1 text-xs font-medium text-slate-300">Districts Delivered</p>
                            </div>
                            <div class="rounded-2xl border border-white/10 bg-white/5 p-6 backdrop-blur-sm">
                                <p class="text-3xl font-extrabold text-emerald-400">100%</p>
                                <p class="mt-1 text-xs font-medium text-slate-300">Quality Checked</p>
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </section>

        {{-- 2. Key Highlights Strip --}}
        <section class="grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-4">
            @foreach ([
                ['map-pin', '64 Districts', 'Nationwide Courier Coverage'],
                ['banknote', '৳'.$insideDhakaFee.' / ৳'.$outsideDhakaFee, 'Dhaka & Outside Dhaka Shipping'],
                ['truck', 'Free Over ৳'.number_format($freeThreshold), 'Complimentary Delivery'],
                ['shield-check', 'Cash on Delivery', 'Inspect & Pay at Your Door'],
            ] as [$statIcon, $statValue, $statLabel])
                <div class="rounded-2xl border border-slate-200 bg-white p-5 transition hover:border-brand/40 hover:shadow-md">
                    <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-brand-soft text-brand">
                        <i data-lucide="{{ $statIcon }}" class="h-5 w-5"></i>
                    </span>
                    <p class="mt-4 text-lg font-extrabold tracking-tight text-ink sm:text-xl">{{ $statValue }}</p>
                    <p class="mt-1 text-xs text-slate-500">{{ $statLabel }}</p>
                </div>
            @endforeach
        </section>

        {{-- 3. Story & Promise Split --}}
        <section class="grid grid-cols-1 gap-6 lg:grid-cols-12">
            <div class="flex flex-col justify-between rounded-3xl border border-slate-200 bg-white p-6 sm:p-10 lg:col-span-7">
                <div>
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-brand-soft px-3 py-1 text-[11px] font-bold uppercase tracking-wider text-brand">
                        Who We Are
                    </span>
                    <h2 class="mt-4 text-2xl font-extrabold tracking-tight text-ink sm:text-3xl">
                        {{ $cmsHomepage['about_story_heading'] ?? 'Honest Clothing,' }} <span class="font-accent font-semibold italic text-brand">{{ $cmsHomepage['about_story_accent'] ?? 'Made Simple.' }}</span>
                    </h2>
                    <p class="mt-4 text-sm leading-relaxed text-slate-600 sm:text-[15px]">
                        {{ $cmsHomepage['about_story_body_1'] ?? '' }}
                    </p>
                    @if (! empty($cmsHomepage['about_story_body_2']))
                        <p class="mt-3 text-sm leading-relaxed text-slate-600 sm:text-[15px]">
                            {{ $cmsHomepage['about_story_body_2'] }}
                        </p>
                    @endif
                </div>

                <div class="mt-8 grid grid-cols-2 gap-4 border-t border-slate-100 pt-6 sm:grid-cols-3">
                    <div>
                        <p class="text-2xl font-extrabold text-brand">{{ max($productCount, 1) }}+</p>
                        <p class="mt-0.5 text-xs font-medium text-slate-500">Curated Styles</p>
                    </div>
                    <div>
                        <p class="text-2xl font-extrabold text-brand">{{ max($categoryCount, 1) }}+</p>
                        <p class="mt-0.5 text-xs font-medium text-slate-500">Active Categories</p>
                    </div>
                    <div class="col-span-2 sm:col-span-1">
                        <p class="text-2xl font-extrabold text-brand">1–3 Days</p>
                        <p class="mt-0.5 text-xs font-medium text-slate-500">Dhaka Dispatch</p>
                    </div>
                </div>
            </div>

            <div class="flex flex-col justify-between rounded-3xl border border-brand/15 bg-brand-soft/60 p-6 sm:p-10 lg:col-span-5">
                <div>
                    <span class="inline-flex h-11 w-11 items-center justify-center rounded-2xl bg-brand text-white shadow-sm">
                        <i data-lucide="badge-check" class="h-5 w-5"></i>
                    </span>
                    <h2 class="mt-5 text-2xl font-extrabold tracking-tight text-ink">Our Promise</h2>
                    <p class="mt-3 text-sm leading-relaxed text-slate-700">
                        {{ $cmsHomepage['about_promise_body'] ?? '' }}
                    </p>

                    <ul class="mt-6 space-y-3 text-sm text-slate-700">
                        @foreach ([
                            '100% quality inspection before dispatch',
                            'Transparent BDT pricing with zero hidden fees',
                            'Real-time order tracking from confirmation to delivery',
                            'Hassle-free exchange if a size or item isn\'t right',
                        ] as $promise)
                            <li class="flex items-start gap-2.5">
                                <span class="mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-brand text-white">
                                    <i data-lucide="check" class="h-3 w-3"></i>
                                </span>
                                <span class="font-medium">{{ $promise }}</span>
                            </li>
                        @endforeach
                    </ul>
                </div>

                <div class="mt-8 pt-4">
                    <a href="{{ route('pages.shipping') }}" class="inline-flex items-center gap-2 text-sm font-bold text-brand transition hover:underline">
                        Read Shipping &amp; Returns Policy
                        <i data-lucide="arrow-right" class="h-4 w-4"></i>
                    </a>
                </div>
            </div>
        </section>

        {{-- 4. How Your Order Reaches You --}}
        <section class="rounded-3xl bg-slate-50 p-6 sm:p-10">
            <div class="max-w-xl">
                <span class="text-[11px] font-bold uppercase tracking-[0.16em] text-brand">From Studio to Doorstep</span>
                <h2 class="mt-2 text-2xl font-extrabold tracking-tight text-ink sm:text-3xl">
                    How Every Order Is <span class="font-accent font-semibold italic text-brand">Handled</span>
                </h2>
            </div>

            <div class="mt-8 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ([
                    ['01', 'Selected Fabrics', 'Comfortable, climate-friendly textiles chosen for daily wear in Bangladesh.'],
                    ['02', 'Quality Checked', 'Every garment is inspected for stitching, sizing, and finish before packing.'],
                    ['03', 'Careful Packaging', 'Neatly folded and sealed so your order arrives crisp and ready to wear.'],
                    ['04', 'Fast Delivery', 'Dispatched promptly via trusted nationwide couriers with live status updates.'],
                ] as [$stepNum, $stepTitle, $stepDesc])
                    <div class="rounded-2xl border border-slate-200 bg-white p-5 transition hover:border-brand/40 hover:shadow-md">
                        <span class="font-accent text-2xl font-bold italic text-brand">{{ $stepNum }}</span>
                        <h3 class="mt-3 text-base font-bold text-ink">{{ $stepTitle }}</h3>
                        <p class="mt-1.5 text-xs leading-relaxed text-slate-500">{{ $stepDesc }}</p>
                    </div>
                @endforeach
            </div>
        </section>

        {{-- 5. Contact & Support CTA --}}
        <section class="overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-[0_8px_30px_-20px_rgba(15,23,42,0.18)]">
            <div class="grid grid-cols-1 items-center gap-8 p-6 sm:p-10 lg:grid-cols-12">
                <div class="lg:col-span-7">
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-brand-soft px-3 py-1 text-[11px] font-bold uppercase tracking-wider text-brand">
                        <i data-lucide="headset" class="h-3.5 w-3.5"></i>
                        Contact
                    </span>
                    <h2 class="mt-4 text-2xl font-extrabold tracking-tight text-ink sm:text-3xl">
                        Questions About Sizing, Orders, or Delivery?
                    </h2>
                    <p class="mt-2.5 max-w-xl text-sm leading-relaxed text-slate-600">
                        Our support team is always happy to help you pick the right fit, check stock, or track an active shipment.
                    </p>
                </div>

                <div class="flex flex-col gap-3 sm:flex-row lg:col-span-5 lg:justify-end">
                    @if ($supportPhone !== '')
                        <a href="tel:{{ $supportPhone }}" class="inline-flex items-center justify-center gap-2 rounded-full bg-brand px-6 py-3 text-sm font-bold text-white shadow-sm transition hover:bg-brand-dark">
                            <i data-lucide="phone" class="h-4 w-4"></i>
                            {{ $supportPhone }}
                        </a>
                    @endif
                    @if ($supportEmail !== '')
                        <a href="mailto:{{ $supportEmail }}" class="inline-flex items-center justify-center gap-2 rounded-full border border-slate-200 bg-slate-50 px-6 py-3 text-sm font-semibold text-ink transition hover:border-brand hover:text-brand">
                            <i data-lucide="mail" class="h-4 w-4"></i>
                            Email Us
                        </a>
                    @endif
                </div>
            </div>
        </section>
    </div>
@endsection

