@extends('layouts.storefront')

@section('title', $storeSettings['seo.default_meta_title'] ?? 'Modern Minimal Apparel')

@php
    $siteName = $storeSettings['general.site_name'] ?? config('app.name', 'Atelier BD');
    $insideDhakaFee = (int) ($storeSettings['shipping.inside_dhaka_fee'] ?? 70);
    $outsideDhakaFee = (int) ($storeSettings['shipping.outside_dhaka_fee'] ?? 130);
    $freeThreshold = (int) ($storeSettings['shipping.free_shipping_threshold'] ?? 2500);
    $customerName = auth('web')->user()?->name;

    $heroProducts = $trendingProducts
        ->merge($bestSellers)
        ->merge($newArrivals)
        ->unique('id')
        ->take(3)
        ->values();

    $heroThemes = [
        ['lead' => 'Premium Fashion', 'highlight' => 'for a Modern Lifestyle', 'accent' => '#34D399', 'glow' => '22,163,107'],
        ['lead' => 'Everyday Essentials', 'highlight' => 'in the Perfect Fit', 'accent' => '#FBBF24', 'glow' => '217,119,6'],
        ['lead' => 'Crafted for Comfort', 'highlight' => 'and Made to Last', 'accent' => '#22D3EE', 'glow' => '8,145,178'],
    ];

    $heroSlides = $heroProducts->map(function ($p, $idx) use ($heroThemes) {
        $theme = $heroThemes[$idx % count($heroThemes)];

        return [
            'lead' => $theme['lead'],
            'highlight' => $theme['highlight'],
            'accent' => $theme['accent'],
            'glow' => $theme['glow'],
            'product_name' => $p->name,
            'product_url' => route('product.show', $p->slug),
            'image' => $p->images->first()?->url('detail'),
        ];
    })->all();

    if ($heroSlides === []) {
        $heroSlides = [[
            'lead' => $heroThemes[0]['lead'],
            'highlight' => $heroThemes[0]['highlight'],
            'accent' => $heroThemes[0]['accent'],
            'glow' => $heroThemes[0]['glow'],
            'product_name' => 'Studio Collection',
            'product_url' => route('shop.index'),
            'image' => null,
        ]];
    }

    $heroSlideCount = $heroBanners->isNotEmpty() ? $heroBanners->count() : count($heroSlides);
    $mediaDisk = Storage::disk(config('ecommerce.media.disk', 'public'));
    $promoCollage = $editorialGallery->take(4)->map(fn ($p) => $p->images->first()?->url('card'))->filter()->values();
    $exploreProducts = $newArrivals->merge($recommendedProducts)->merge($bestSellers)->unique('id')->take(10)->values();
@endphp

@section('content')
    {{-- 1. Hero Banner Slider (full-width edge-to-edge) --}}
    <section
        x-data="{
            slide: 0,
            paused: false,
            slides: @js($heroBanners->isEmpty() ? $heroSlides : []),
            total: {{ $heroSlideCount }},
            init() {
                if (this.total > 1) {
                    setInterval(() => { if (!this.paused) this.next(); }, 6000);
                }
            },
            next() { this.slide = (this.slide + 1) % this.total; },
            prev() { this.slide = (this.slide - 1 + this.total) % this.total; }
        }"
        @mouseenter="paused = true"
        @mouseleave="paused = false"
        class="group/hero relative isolate w-full overflow-hidden {{ $heroBanners->isNotEmpty() ? 'bg-slate-100' : 'bg-night' }}"
        aria-roledescription="carousel"
    >
            <div class="grid">
            @if ($heroBanners->isNotEmpty())
                {{-- Admin-managed banner slides: full image, never cropped --}}
                @foreach ($heroBanners as $banner)
                    <div
                        class="col-start-1 row-start-1 transition-opacity duration-700 ease-in-out {{ $loop->first ? 'opacity-100' : 'invisible opacity-0' }}"
                        :class="slide === {{ $loop->index }} ? 'opacity-100 visible' : 'opacity-0 invisible'"
                        :aria-hidden="slide !== {{ $loop->index }}"
                    >
                        <x-storefront.banner-image :banner="$banner" :priority="$loop->first" :show-about="(bool) ($cmsHomepage['hero_show_about_btn'] ?? true)" :about-label="$cmsHomepage['hero_about_btn_label'] ?? 'About Us'" />
                    </div>
                @endforeach
            @else
            {{-- Automatic product slides (shown until an admin adds hero banners) --}}
            <template x-for="(item, index) in slides" :key="index">
                <div
                    class="relative col-start-1 row-start-1 transition-opacity duration-700 ease-in-out"
                    :class="slide === index ? 'opacity-100 visible' : 'opacity-0 invisible'"
                    :aria-hidden="slide !== index"
                    :style="`--hero-accent: ${item.accent}; --hero-glow: ${item.glow};`"
                >
                    {{-- Atmospheric background --}}
                    <div aria-hidden="true" class="absolute inset-0 bg-[radial-gradient(ellipse_at_75%_45%,rgba(var(--hero-glow),0.55),transparent_55%),radial-gradient(ellipse_at_10%_0%,rgba(255,255,255,0.12),transparent_40%),linear-gradient(135deg,#040D0C_0%,#0B1F18_45%,#040D0C_100%)]"></div>
                    <div aria-hidden="true" class="absolute -left-10 top-0 h-full w-1/2 bg-[linear-gradient(115deg,rgba(255,255,255,0.10),transparent_45%)]"></div>
                    <div aria-hidden="true" class="absolute inset-x-0 bottom-0 h-1/3 bg-gradient-to-t from-black/60 to-transparent"></div>

                    <div class="relative grid min-h-[440px] grid-cols-1 items-center gap-6 px-6 py-10 sm:px-12 lg:min-h-[400px] lg:grid-cols-12 lg:px-20 lg:py-8">
                        {{-- Copy --}}
                        <div class="order-2 text-center lg:order-1 lg:col-span-7 lg:text-left">
                            <h1 class="text-3xl font-semibold leading-[1.12] tracking-tight text-white sm:text-4xl lg:text-[52px]">
                                <span x-text="item.lead"></span>
                                <span class="block font-extrabold" :style="`color: ${item.accent}`" x-text="item.highlight"></span>
                            </h1>

                            <div class="mt-8 flex flex-wrap items-center justify-center gap-3 lg:justify-start">
                                @if ($cmsHomepage['hero_show_about_btn'] ?? true)
                                    <a href="{{ route('pages.about') }}" class="inline-flex items-center gap-2 rounded-full border border-white/40 bg-white/15 px-6 py-3 text-sm font-bold text-white shadow-lg backdrop-blur-sm transition hover:bg-white hover:text-night">
                                        {{ $cmsHomepage['hero_about_btn_label'] ?? 'About Us' }}
                                    </a>
                                @endif
                                <a :href="item.product_url" class="inline-flex items-center gap-2 rounded-full px-6 py-3 text-sm font-bold text-night shadow-lg transition hover:brightness-110" :style="`background-color: ${item.accent}`">
                                    Shop Now
                                    <i data-lucide="arrow-right" class="h-4 w-4"></i>
                                </a>
                            </div>
                        </div>

                        {{-- Product visual with glowing ring --}}
                        <div class="relative order-1 flex justify-center lg:order-2 lg:col-span-5">
                            <div aria-hidden="true" class="absolute left-1/2 top-1/2 aspect-square w-[260px] -translate-x-1/2 -translate-y-1/2 rounded-full border-2 sm:w-[320px] lg:w-[360px]" :style="`border-color: ${item.accent}; box-shadow: 0 0 40px rgba(${item.glow},0.9), inset 0 0 40px rgba(${item.glow},0.6);`"></div>
                            <div aria-hidden="true" class="absolute left-1/2 top-1/2 aspect-square w-[220px] -translate-x-1/2 -translate-y-1/2 rounded-full blur-3xl sm:w-[280px]" :style="`background: rgba(${item.glow},0.45)`"></div>

                            <a :href="item.product_url" class="animate-soft-float relative block aspect-[4/5] w-[190px] overflow-hidden rounded-2xl shadow-2xl ring-1 ring-white/20 sm:w-[230px] lg:w-[260px]">
                                <template x-if="item.image">
                                    <img :src="item.image" :alt="item.product_name" :fetchpriority="index === 0 ? 'high' : 'low'" class="h-full w-full object-cover object-center">
                                </template>
                                <span class="absolute inset-x-0 bottom-0 bg-gradient-to-t from-black/80 to-transparent p-3 pt-8">
                                    <span class="block truncate text-xs font-semibold text-white" x-text="item.product_name"></span>
                                </span>
                            </a>
                        </div>
                    </div>
                </div>
            </template>
            @endif
            </div>

            @if ($heroSlideCount > 1)
                <div class="absolute bottom-4 left-1/2 z-10 flex -translate-x-1/2 items-center gap-2.5">
                    <template x-for="(dot, i) in Array.from({ length: total })" :key="i">
                        <button type="button" @click="slide = i" :aria-label="`Go to slide ${i + 1}`" :class="slide === i ? 'bg-white' : 'bg-white/35'" class="h-2.5 w-2.5 rounded-full transition"></button>
                    </template>
                </div>
                <button type="button" @click="prev()" aria-label="Previous slide" class="absolute left-4 top-1/2 z-10 hidden h-10 w-10 -translate-y-1/2 items-center justify-center rounded-full bg-white/10 text-white opacity-0 backdrop-blur transition hover:bg-white/25 group-hover/hero:opacity-100 sm:flex">
                    <i data-lucide="chevron-left" class="h-5 w-5"></i>
                </button>
                <button type="button" @click="next()" aria-label="Next slide" class="absolute right-4 top-1/2 z-10 hidden h-10 w-10 -translate-y-1/2 items-center justify-center rounded-full bg-white/10 text-white opacity-0 backdrop-blur transition hover:bg-white/25 group-hover/hero:opacity-100 sm:flex">
                    <i data-lucide="chevron-right" class="h-5 w-5"></i>
                </button>
            @endif
        </section>

    <div class="mx-auto max-w-[1440px] space-y-12 px-4 py-8 sm:px-6 lg:space-y-16 lg:px-8">
        {{-- 2. Trust Strip --}}
        @if ($cmsHomepage['show_trust_strip'] ?? true)
        <section data-reveal class="grid grid-cols-2 gap-3 lg:grid-cols-4">
            @foreach ([
                ['truck', 'Fast Delivery', 'All 64 districts · ৳'.$insideDhakaFee.' inside Dhaka'],
                ['badge-check', '100% Authentic', 'Quality checked products'],
                ['banknote', 'Cash on Delivery', 'Pay when you receive'],
                ['refresh-ccw', 'Easy Exchange', 'Hassle-free returns'],
            ] as [$trustIcon, $trustTitle, $trustText])
                <div class="flex items-center gap-3 rounded-2xl border border-slate-200/80 bg-white p-4">
                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-brand-soft text-brand">
                        <i data-lucide="{{ $trustIcon }}" class="h-5 w-5"></i>
                    </span>
                    <div class="min-w-0">
                        <p class="truncate text-sm font-bold text-ink">{{ $trustTitle }}</p>
                        <p class="truncate text-[11px] text-slate-500">{{ $trustText }}</p>
                    </div>
                </div>
            @endforeach
        </section>
        @endif

        {{-- 3. Best Selling --}}
        <x-storefront.product-rail
            :products="$bestSellers"
            title="Best"
            accent="Selling"
            subtitle="Discover our most popular products, customer favourites."
            :url="route('shop.index', ['sort' => 'best_selling'])"
            badge="HOT"
            :wishlist-ids="$wishlistProductIds"
        />

        {{-- 4. Explore Our Collections (category icons) --}}
        @if (($cmsHomepage['show_categories'] ?? true) && $collectionCategories->isNotEmpty())
            <section data-reveal>
                <x-storefront.section-heading
                    title="Explore Our"
                    accent="Collections"
                    subtitle="Browse every department — clothing, essentials and accessories."
                    :url="route('shop.index')"
                    link-label="View All Categories"
                />

                <div class="scroll-rail -mx-1 flex gap-3 overflow-x-auto px-1 pb-2 sm:gap-4">
                    @foreach ($collectionCategories as $cat)
                        <a href="{{ route('shop.category', $cat->slug) }}" class="group flex w-[88px] shrink-0 flex-col items-center gap-2 sm:w-[104px]">
                            <span class="block aspect-square w-full overflow-hidden rounded-2xl border border-slate-200 bg-slate-50 p-1 transition group-hover:border-brand group-hover:shadow-md">
                                @if ($cat->image_path)
                                    <img src="{{ $mediaDisk->url($cat->image_path) }}" alt="{{ $cat->image_alt ?: $cat->name }}" loading="lazy" class="h-full w-full rounded-xl object-cover transition duration-500 group-hover:scale-105">
                                @else
                                    <span class="flex h-full w-full items-center justify-center rounded-xl bg-brand-soft text-sm font-bold text-brand">{{ substr($cat->name, 0, 2) }}</span>
                                @endif
                            </span>
                            <span class="line-clamp-1 text-center text-xs font-semibold text-slate-700 group-hover:text-brand">{{ $cat->name }}</span>
                        </a>
                    @endforeach
                </div>
            </section>
        @endif

        {{-- 5. New Arrivals --}}
        <x-storefront.product-rail
            :products="$newArrivals"
            title="New"
            accent="Arrivals"
            subtitle="Fresh drops, just landed in store."
            :url="route('shop.index', ['sort' => 'newest'])"
            badge="NEW"
            :wishlist-ids="$wishlistProductIds"
        />

        {{-- 6. Wide Promo Banner --}}
        @if ($promoBanner)
            <section data-reveal class="overflow-hidden rounded-2xl bg-slate-100 lg:rounded-3xl">
                <x-storefront.banner-image :banner="$promoBanner" />
            </section>
        @else
        <section data-reveal class="relative overflow-hidden rounded-3xl bg-night">
            <div aria-hidden="true" class="absolute inset-0 bg-[radial-gradient(circle_at_20%_20%,rgba(22,78,54,0.65),transparent_55%)]"></div>
            <div class="relative grid grid-cols-1 items-center gap-8 px-6 py-10 sm:px-10 lg:grid-cols-2 lg:px-16">
                <div>
                    <span class="font-accent text-xl font-semibold italic text-emerald-300">{{ $siteName }}</span>
                    <h2 class="mt-2 text-3xl font-extrabold uppercase leading-tight tracking-tight text-white sm:text-4xl">
                        The Complete <br class="hidden sm:block"> Collection
                    </h2>
                    <p class="mt-3 text-xs font-semibold uppercase tracking-[0.2em] text-white/60">
                        @foreach ($featuredCategories->take(4) as $promoCat){{ $promoCat->name }}@if (! $loop->last) · @endif @endforeach
                    </p>
                    <p class="mt-4 max-w-md text-sm leading-relaxed text-white/70">
                        Delivery across Bangladesh — ৳{{ $insideDhakaFee }} inside Dhaka, ৳{{ $outsideDhakaFee }} outside, free over ৳{{ number_format($freeThreshold) }}.
                    </p>
                    <a href="{{ route('shop.index') }}" class="mt-6 inline-flex items-center gap-2 rounded-full bg-white px-6 py-3 text-sm font-bold text-night transition hover:bg-brand-soft">
                        Explore Now
                        <i data-lucide="arrow-right" class="h-4 w-4"></i>
                    </a>
                </div>
                @if ($promoCollage->isNotEmpty())
                    <div class="grid grid-cols-4 gap-3">
                        @foreach ($promoCollage as $collageImage)
                            <div class="aspect-[3/4] overflow-hidden rounded-2xl ring-1 ring-white/10 {{ $loop->even ? 'translate-y-6' : '' }}">
                                <img src="{{ $collageImage }}" alt="" loading="lazy" class="h-full w-full object-cover">
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </section>

        @endif

        {{-- 7. Hot Deals --}}
        <x-storefront.product-rail
            :products="$seasonalProducts"
            title="Hot"
            accent="Deals"
            subtitle="Limited-time prices on selected styles."
            :url="route('shop.index', ['sort' => 'price_asc'])"
            :wishlist-ids="$wishlistProductIds"
        />

        {{-- 8. Recently Viewed --}}
        <x-storefront.product-rail
            :products="$recentlyViewed"
            title="Recently"
            accent="Viewed"
            subtitle="Pick up where you left off."
            :wishlist-ids="$wishlistProductIds"
        />

        {{-- 10. Why Choose Us --}}
        @if ($cmsHomepage['show_why_choose_us'] ?? true)
        <section data-reveal class="grid grid-cols-1 gap-6 rounded-3xl bg-slate-50 p-6 sm:p-10 lg:grid-cols-12">
            <div class="lg:col-span-3">
                <span class="inline-flex items-center gap-1.5 rounded-full bg-brand-soft px-3 py-1 text-[11px] font-bold uppercase tracking-wide text-brand">
                    <i data-lucide="sparkles" class="h-3.5 w-3.5"></i> The {{ $siteName }} Promise
                </span>
                <h2 class="mt-4 text-2xl font-extrabold tracking-tight text-ink sm:text-3xl">
                    Why Choose <span class="font-accent font-semibold italic text-brand">{{ $siteName }}?</span>
                </h2>
                <p class="mt-3 text-sm leading-relaxed text-slate-600">Authentic products, careful packaging and delivery you can count on.</p>
                <a href="{{ route('pages.about') }}" class="mt-6 inline-flex items-center gap-2 rounded-full bg-brand px-5 py-2.5 text-xs font-bold text-white transition hover:bg-brand-dark">
                    Learn More About Us <i data-lucide="arrow-right" class="h-3.5 w-3.5"></i>
                </a>
            </div>

            <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:col-span-6">
                @foreach ([
                    ['shield-check', '100% Authentic', 'Every item quality checked before dispatch.'],
                    ['truck', 'Express Delivery', 'Same-day dispatch inside Dhaka.'],
                    ['badge-percent', 'Best Prices', 'Honest BDT pricing with regular offers.'],
                    ['package-check', 'Careful Packing', 'Folded, wrapped and sealed with care.'],
                    ['refresh-ccw', 'Easy Exchange', 'Wrong size? Swap it without hassle.'],
                    ['headset', 'Friendly Support', 'Real people ready to help you.'],
                ] as [$whyIcon, $whyTitle, $whyText])
                    <div class="rounded-2xl border border-slate-200 bg-white p-4 transition hover:border-brand/40 hover:shadow-md">
                        <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-brand-soft text-brand">
                            <i data-lucide="{{ $whyIcon }}" class="h-5 w-5"></i>
                        </span>
                        <p class="mt-3 text-sm font-bold text-ink">{{ $whyTitle }}</p>
                        <p class="mt-1 text-xs leading-relaxed text-slate-500">{{ $whyText }}</p>
                    </div>
                @endforeach
            </div>

            <div class="relative flex flex-col justify-end overflow-hidden rounded-2xl bg-night p-6 text-white lg:col-span-3">
                @if ($promoCollage->first())
                    <img src="{{ $promoCollage->first() }}" alt="" loading="lazy" class="absolute inset-0 h-full w-full object-cover opacity-40">
                @endif
                <div class="absolute inset-0 bg-gradient-to-t from-night via-night/70 to-transparent"></div>
                <div class="relative pt-24">
                    <span class="text-[11px] font-bold uppercase tracking-[0.18em] text-emerald-300">Need help choosing?</span>
                    <h3 class="mt-2 text-xl font-extrabold leading-snug">Find your perfect fit with our style team</h3>
                    <a href="tel:{{ $storeSettings['general.support_phone'] ?? '01700000000' }}" class="mt-5 inline-flex items-center gap-2 rounded-full bg-white px-5 py-2.5 text-xs font-bold text-night transition hover:bg-brand-soft">
                        <i data-lucide="phone" class="h-3.5 w-3.5"></i>
                        Call {{ $storeSettings['general.support_phone'] ?? '01700000000' }}
                    </a>
                </div>
            </div>
        </section>
        @endif

        {{-- 11. Explore Everything (grid) --}}
        @if (($cmsHomepage['show_explore'] ?? true) && $exploreProducts->isNotEmpty())
            <section>
                <x-storefront.section-heading
                    title="Explore"
                    accent="Everything"
                    subtitle="Browse our complete collection of apparel and accessories."
                    :url="route('shop.index')"
                    link-label="View All Products"
                />
                <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 sm:gap-4 lg:grid-cols-5">
                    @foreach ($exploreProducts as $product)
                        <x-storefront.product-card :product="$product" :wishlist-ids="$wishlistProductIds" />
                    @endforeach
                </div>
                <div class="mt-8 flex justify-center">
                    <a href="{{ route('shop.index') }}" class="inline-flex items-center gap-2 rounded-full border border-brand px-6 py-3 text-sm font-bold text-brand transition hover:bg-brand hover:text-white">
                        Load More Products
                        <i data-lucide="arrow-down" class="h-4 w-4"></i>
                    </a>
                </div>
            </section>
        @endif

        {{-- 12. Customer Reviews --}}
        @if (($cmsHomepage['show_reviews'] ?? true) && $customerReviews->isNotEmpty())
            <section data-reveal>
                <x-storefront.section-heading
                    title="Customer"
                    accent="Reviews"
                    subtitle="Real experiences from our customers."
                />
                <div class="scroll-rail -mx-1 grid auto-cols-[85%] grid-flow-col gap-4 overflow-x-auto px-1 pb-2 sm:auto-cols-[calc((100%-1rem)/2)] lg:auto-cols-[calc((100%-2rem)/3)]">
                    @foreach ($customerReviews as $review)
                        <article class="flex flex-col rounded-2xl border border-slate-200 bg-white p-5">
                            <div class="flex items-center justify-between gap-3">
                                <div class="flex items-center gap-3">
                                    <span class="flex h-10 w-10 items-center justify-center rounded-full bg-brand text-sm font-bold text-white">
                                        {{ strtoupper(substr($review->user?->name ?? 'C', 0, 1)) }}
                                    </span>
                                    <div>
                                        <p class="text-sm font-bold text-ink">{{ $review->user?->name ?? 'Verified Customer' }}</p>
                                        <p class="inline-flex items-center gap-1 text-[11px] font-semibold text-brand"><i data-lucide="badge-check" class="h-3 w-3"></i> Verified Buyer</p>
                                    </div>
                                </div>
                                <div class="flex items-center gap-0.5" aria-label="{{ $review->rating }} out of 5 stars">
                                    @foreach (range(1, 5) as $star)
                                        <i data-lucide="star" class="h-3.5 w-3.5 {{ $star <= $review->rating ? 'fill-amber-400 text-amber-400' : 'text-slate-300' }}"></i>
                                    @endforeach
                                </div>
                            </div>
                            @if ($review->title)
                                <p class="mt-4 text-sm font-bold text-ink">{{ $review->title }}</p>
                            @endif
                            <p class="mt-2 line-clamp-4 text-sm leading-relaxed text-slate-600">{{ $review->body }}</p>
                            @if ($review->product)
                                <a href="{{ route('product.show', $review->product->slug) }}" class="mt-auto flex items-center gap-3 border-t border-slate-100 pt-4 text-xs font-semibold text-slate-700 hover:text-brand">
                                    @if ($review->product->images->first())
                                        <img src="{{ $review->product->images->first()->url('thumb') }}" alt="" class="h-10 w-10 rounded-lg object-cover">
                                    @endif
                                    <span class="line-clamp-1">{{ $review->product->name }}</span>
                                </a>
                            @endif
                        </article>
                    @endforeach
                </div>
            </section>
        @endif

    </div>
@endsection
