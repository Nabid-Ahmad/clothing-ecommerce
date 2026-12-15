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

    $heroSlides = $heroProducts->map(function ($p, $idx) {
        $headlines = [
            'SHOP NEW SEASON APPAREL',
            'MINIMAL ESSENTIALS & FITS',
            'CRAFTED FOR EVERYDAY WEAR',
        ];
        $subtitles = [
            'Breathable linens, tailored panjabis, modern shirts, and everyday staples crafted for Bangladesh.',
            'Clean silhouettes, natural cotton weaves, and effortless comfort delivered nationwide.',
            'Discover curated pieces with honest BDT pricing and doorstep Cash on Delivery.',
        ];

        return [
            'title' => $headlines[$idx] ?? 'SHOP NEW SEASON APPAREL',
            'subtitle' => $subtitles[$idx] ?? 'Curated minimal apparel delivered across Bangladesh.',
            'product_name' => $p->name,
            'product_url' => route('product.show', $p->slug),
            'price' => \App\Support\Money::catalog($p->priceSummary()['price']),
            'regular_price' => $p->priceSummary()['compare_at'] !== null ? \App\Support\Money::catalog($p->priceSummary()['compare_at']) : null,
            'badge' => $p->discountPercentage() > 0 ? '-'.$p->discountPercentage().'%' : 'NEW',
            'image' => $p->images->first()?->url('detail'),
        ];
    })->all();

    if ($heroSlides === []) {
        $heroSlides = [[
            'title' => 'SHOP NEW SEASON APPAREL',
            'subtitle' => 'Breathable linens, tailored panjabis, modern shirts, and everyday staples crafted for Bangladesh.',
            'product_name' => 'Studio Collection',
            'product_url' => route('shop.index'),
            'price' => null,
            'regular_price' => null,
            'badge' => 'NEW',
            'image' => null,
        ]];
    }

    $womenCategory = $featuredCategories->firstWhere('slug', 'women') ?? $featuredCategories->get(1);
    $menCategory = $featuredCategories->firstWhere('slug', 'men') ?? $featuredCategories->get(0);
    $deliveryVisual = $editorialGallery->get(2)?->images->first()?->url('card') ?? $editorialGallery->first()?->images->first()?->url('card');
    $newsletterVisual = $editorialGallery->get(4)?->images->first()?->url('card') ?? $editorialGallery->first()?->images->first()?->url('card');
    $basicsVisual = $newArrivals->get(0)?->images->first()?->url('card');
    $dealsVisual = $seasonalProducts->get(0)?->images->first()?->url('card');
@endphp

@section('content')
    <div class="mx-auto max-w-[1280px] space-y-10 px-4 py-6 sm:px-6 lg:space-y-12 lg:px-8">

        {{-- 1. Light Minimal Studio Hero Slider --}}
        <section
            x-data="{
                slide: 0,
                paused: false,
                slides: @js($heroSlides),
                init() {
                    if (this.slides.length > 1) {
                        setInterval(() => { if (!this.paused) this.next(); }, 6000);
                    }
                },
                next() { this.slide = (this.slide + 1) % this.slides.length; },
                prev() { this.slide = (this.slide - 1 + this.slides.length) % this.slides.length; }
            }"
            @mouseenter="paused = true"
            @mouseleave="paused = false"
            class="relative overflow-hidden rounded-2xl bg-[#F5F6F8] px-6 py-10 sm:px-10 lg:px-14 lg:py-12"
        >
            {{-- Left / Right Minimal Slider Arrows --}}
            @if (count($heroSlides) > 1)
                <button type="button" @click="prev()" aria-label="Previous slide" class="absolute left-3 top-1/2 z-20 hidden h-9 w-9 -translate-y-1/2 items-center justify-center rounded-full bg-white/90 text-zinc-700 shadow-xs transition hover:bg-white sm:flex">
                    <i data-lucide="chevron-left" class="h-4 w-4"></i>
                </button>
                <button type="button" @click="next()" aria-label="Next slide" class="absolute right-3 top-1/2 z-20 hidden h-9 w-9 -translate-y-1/2 items-center justify-center rounded-full bg-white/90 text-zinc-700 shadow-xs transition hover:bg-white sm:flex">
                    <i data-lucide="chevron-right" class="h-4 w-4"></i>
                </button>
            @endif

            <div class="grid grid-cols-1 items-center gap-8 lg:grid-cols-12">
                {{-- Left Headline & Outlined CTA --}}
                <div class="lg:col-span-5">
                    <h1 class="text-3xl font-bold uppercase leading-[1.12] tracking-tight text-zinc-950 sm:text-4xl lg:text-[42px]" x-text="slides[slide].title"></h1>
                    <p class="mt-4 max-w-md text-xs leading-relaxed text-zinc-500 sm:text-sm" x-text="slides[slide].subtitle"></p>
                    <div class="mt-6 flex flex-wrap items-center gap-3">
                        <a href="{{ route('shop.index') }}" class="inline-flex items-center rounded-md border border-zinc-900 bg-transparent px-5 py-2 text-xs font-semibold text-zinc-950 transition hover:bg-zinc-950 hover:text-white">
                            View more
                        </a>
                        <a href="{{ route('shop.index', ['sort' => 'newest']) }}" class="text-xs font-medium text-zinc-500 hover:text-zinc-950">
                            New Arrivals →
                        </a>
                    </div>
                </div>

                {{-- Center Floating White Product Info Card --}}
                <div class="lg:col-span-3">
                    <div class="rounded-xl bg-white p-4 shadow-sm ring-1 ring-zinc-200/60">
                        <p class="text-[10px] font-semibold uppercase tracking-wider text-zinc-400">Featured Piece</p>
                        <a :href="slides[slide].product_url" class="mt-1 block text-xs font-semibold text-zinc-950 hover:underline" x-text="slides[slide].product_name"></a>
                        <div x-show="slides[slide].price" class="mt-2.5 flex items-baseline gap-2 tabular-nums">
                            <span class="text-base font-bold text-zinc-950" x-text="slides[slide].price"></span>
                            <span x-show="slides[slide].regular_price" class="text-xs text-zinc-400 line-through" x-text="slides[slide].regular_price"></span>
                        </div>
                        <a :href="slides[slide].product_url" class="mt-3 inline-flex items-center gap-1 text-[11px] font-semibold text-zinc-700 hover:text-zinc-950">
                            View more <i data-lucide="arrow-right" class="h-3 w-3"></i>
                        </a>
                    </div>
                </div>

                {{-- Right Studio Product Visual with Floating Motion & Pulsing Amber Badge --}}
                <div class="relative flex justify-center lg:col-span-4">
                    <div class="animate-soft-float relative aspect-[4/5] w-full max-w-[300px] overflow-hidden rounded-2xl bg-white shadow-md ring-1 ring-zinc-200/60">
                        <template x-if="slides[slide].image">
                            <img :src="slides[slide].image" :alt="slides[slide].product_name" fetchpriority="high" class="h-full w-full object-cover object-center transition duration-700 hover:scale-105">
                        </template>
                        <span
                            class="animate-badge-pulse absolute right-3 top-3 flex h-12 w-12 items-center justify-center rounded-full bg-amber-400 text-[11px] font-bold uppercase tracking-tight text-zinc-950 shadow-sm"
                            x-text="slides[slide].badge"
                        ></span>
                    </div>
                </div>
            </div>
        </section>

        {{-- 2. Warm Sand Quick-Access Personalization Bar --}}
        <section data-reveal class="grid grid-cols-1 divide-y divide-zinc-900/5 overflow-hidden rounded-xl bg-[#FAF4EF] sm:grid-cols-2 sm:divide-y-0 lg:grid-cols-4">
            <a href="{{ auth('web')->check() ? route('customer.account') : route('login') }}" class="flex items-center gap-3.5 border-b-2 border-amber-400 px-5 py-4 transition hover:bg-[#F5ECE4]">
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-white text-xs font-bold text-zinc-900 shadow-xs">
                    {{ $customerName ? strtoupper(substr($customerName, 0, 1)) : 'HI' }}
                </span>
                <div class="min-w-0">
                    <p class="truncate text-xs font-semibold text-zinc-950">
                        {{ $customerName ? "Hi, {$customerName}" : 'Welcome!' }}
                    </p>
                    <p class="truncate text-[11px] text-zinc-500">Recommendations for you</p>
                </div>
            </a>

            <a href="{{ auth('web')->check() ? route('customer.orders') : route('order.track') }}" class="flex items-center gap-3.5 px-5 py-4 transition hover:bg-[#F5ECE4]">
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-white text-amber-600 shadow-xs">
                    <i data-lucide="package" class="h-5 w-5"></i>
                </span>
                <div class="min-w-0">
                    <p class="truncate text-xs font-semibold text-zinc-950">Your Orders</p>
                    <p class="truncate text-[11px] text-zinc-500">Track &amp; view orders</p>
                </div>
            </a>

            @foreach ($featuredCategories->take(2) as $quickCat)
                <a href="{{ route('shop.category', $quickCat->slug) }}" class="flex items-center gap-3.5 px-5 py-4 transition hover:bg-[#F5ECE4]">
                    @if ($quickCat->image_path)
                        <img src="{{ Storage::disk(config('ecommerce.media.disk', 'public'))->url($quickCat->image_path) }}" alt="{{ $quickCat->name }}" class="h-10 w-10 shrink-0 rounded-lg object-cover">
                    @else
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-white text-xs font-bold text-zinc-700">{{ substr($quickCat->name, 0, 2) }}</span>
                    @endif
                    <div class="min-w-0">
                        <p class="truncate text-xs font-semibold text-zinc-950">{{ $quickCat->name }}</p>
                        <p class="truncate text-[11px] text-zinc-500">Shop collection</p>
                    </div>
                </a>
            @endforeach
        </section>

        {{-- 3. Shop by Categories (4-Column Clean Light-Gray Cards) --}}
        @if ($featuredCategories->isNotEmpty())
            <section data-reveal>
                <div class="mb-5 flex items-center justify-between">
                    <h2 class="text-base font-bold tracking-tight text-zinc-950 sm:text-lg">Shop by categories</h2>
                    <a href="{{ route('shop.index') }}" class="inline-flex items-center gap-1 text-xs font-medium text-zinc-500 hover:text-zinc-950">
                        All departments <i data-lucide="arrow-right" class="h-3.5 w-3.5"></i>
                    </a>
                </div>

                <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
                    @foreach ($featuredCategories->take(4) as $cat)
                        <a href="{{ route('shop.category', $cat->slug) }}" class="group flex flex-col overflow-hidden rounded-xl bg-[#F5F6F8] p-4 transition hover:bg-[#EFEFF2]">
                            <div class="aspect-[4/4] overflow-hidden rounded-lg bg-white">
                                @if ($cat->image_path)
                                    <img src="{{ Storage::disk(config('ecommerce.media.disk', 'public'))->url($cat->image_path) }}" alt="{{ $cat->image_alt ?: $cat->name }}" loading="lazy" class="h-full w-full object-cover transition duration-500 group-hover:scale-105">
                                @else
                                    <div class="flex h-full w-full items-center justify-center text-sm font-semibold text-zinc-400">{{ $cat->name }}</div>
                                @endif
                            </div>
                            <div class="mt-3.5 flex items-center justify-between">
                                <span class="text-xs font-semibold text-zinc-900 sm:text-sm">{{ $cat->name }}</span>
                                <span class="text-[11px] text-zinc-400">{{ $cat->products_count }} items</span>
                            </div>
                        </a>
                    @endforeach
                </div>
            </section>
        @endif

        {{-- 4. Two-Column Warm Sand Promo Strip (Basics & Deals) --}}
        <section data-reveal class="grid grid-cols-1 gap-4 md:grid-cols-2">
            <a href="{{ route('shop.index', ['sort' => 'featured']) }}" class="group flex items-center justify-between gap-4 overflow-hidden rounded-xl bg-[#FAF4EF] p-6 transition hover:bg-[#F4EAE1]">
                <div class="max-w-xs">
                    <h3 class="text-base font-bold text-zinc-950">Studio Basics</h3>
                    <p class="mt-1.5 text-xs leading-relaxed text-zinc-600">Shop breathable cotton essentials, everyday tees, and crisp staples.</p>
                    <span class="mt-4 inline-flex items-center gap-1 text-xs font-semibold text-zinc-900 group-hover:underline">
                        See more <i data-lucide="arrow-right" class="h-3 w-3"></i>
                    </span>
                </div>
                @if ($basicsVisual)
                    <img src="{{ $basicsVisual }}" alt="Studio Basics" loading="lazy" class="h-24 w-24 shrink-0 rounded-xl object-cover shadow-xs transition duration-300 group-hover:scale-105 sm:h-28 sm:w-28">
                @endif
            </a>

            <a href="{{ route('shop.index', ['sort' => 'price_asc']) }}" class="group flex items-center justify-between gap-4 overflow-hidden rounded-xl bg-[#FAF4EF] p-6 transition hover:bg-[#F4EAE1]">
                <div class="max-w-xs">
                    <h3 class="text-base font-bold text-zinc-950">Deals &amp; Promotions</h3>
                    <p class="mt-1.5 text-xs leading-relaxed text-zinc-600">Shop today's special offers, seasonal discounts, and limited drops.</p>
                    <span class="mt-4 inline-flex items-center gap-1 text-xs font-semibold text-zinc-900 group-hover:underline">
                        See more <i data-lucide="arrow-right" class="h-3 w-3"></i>
                    </span>
                </div>
                @if ($dealsVisual)
                    <img src="{{ $dealsVisual }}" alt="Deals and Promotions" loading="lazy" class="h-24 w-24 shrink-0 rounded-xl object-cover shadow-xs transition duration-300 group-hover:scale-105 sm:h-28 sm:w-28">
                @endif
            </a>
        </section>

        {{-- 5. Wide Light-Gray Delivery Banner --}}
        <section data-reveal class="grid grid-cols-1 items-center gap-6 overflow-hidden rounded-2xl bg-[#F5F6F8] px-6 py-8 sm:px-10 md:grid-cols-12 lg:px-14">
            <div class="md:col-span-7">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-zinc-400">Nationwide Shipping</p>
                <h2 class="mt-2 text-2xl font-bold uppercase tracking-tight text-zinc-950 sm:text-3xl">
                    {{ strtoupper($siteName) }} DELIVERS TO YOU
                </h2>
                <p class="mt-2.5 max-w-lg text-xs leading-relaxed text-zinc-500 sm:text-sm">
                    Fast delivery across all 64 districts of Bangladesh — ৳{{ $insideDhakaFee }} inside Dhaka, ৳{{ $outsideDhakaFee }} outside Dhaka, and free over ৳{{ number_format($freeThreshold) }} with Cash on Delivery.
                </p>
                <div class="mt-5 flex flex-wrap gap-3">
                    <a href="{{ route('shop.index') }}" class="rounded-md border border-zinc-900 px-5 py-2 text-xs font-semibold text-zinc-950 transition hover:bg-zinc-950 hover:text-white">
                        View more
                    </a>
                    <a href="{{ route('order.track') }}" class="rounded-md px-4 py-2 text-xs font-semibold text-zinc-600 hover:text-zinc-950">
                        Track order →
                    </a>
                </div>
            </div>
            <div class="flex justify-center md:col-span-5 md:justify-end">
                @if ($deliveryVisual)
                    <img src="{{ $deliveryVisual }}" alt="Nationwide delivery" loading="lazy" class="h-44 w-full max-w-[260px] rounded-xl object-cover shadow-xs">
                @endif
            </div>
        </section>

        {{-- 6. 5-Column Product Row: Recently Viewed OR New Arrivals --}}
        @php
            $firstRowTitle = $recentlyViewed->isNotEmpty() ? 'Recently Viewed' : 'New Arrivals';
            $firstRowItems = $recentlyViewed->isNotEmpty() ? $recentlyViewed : $newArrivals->take(5);
        @endphp
        @if ($firstRowItems->isNotEmpty())
            <section>
                <div class="mb-5 flex items-center justify-between">
                    <h2 class="text-base font-bold tracking-tight text-zinc-950 sm:text-lg">{{ $firstRowTitle }}</h2>
                    <a href="{{ route('shop.index', ['sort' => 'newest']) }}" class="inline-flex items-center gap-1 text-xs font-medium text-zinc-500 hover:text-zinc-950">
                        See more <i data-lucide="arrow-right" class="h-3.5 w-3.5"></i>
                    </a>
                </div>
                <div class="grid grid-cols-2 gap-3.5 sm:grid-cols-3 lg:grid-cols-5">
                    @foreach ($firstRowItems as $product)
                        <x-storefront.product-card :product="$product" :wishlist-ids="$wishlistProductIds" badge="NEW" />
                    @endforeach
                </div>
            </section>
        @endif

        {{-- 7. 5-Column Product Row: Top Sellers --}}
        @if ($bestSellers->isNotEmpty())
            <section>
                <div class="mb-5 flex items-center justify-between">
                    <h2 class="text-base font-bold tracking-tight text-zinc-950 sm:text-lg">Top Sellers</h2>
                    <a href="{{ route('shop.index', ['sort' => 'best_selling']) }}" class="inline-flex items-center gap-1 text-xs font-medium text-zinc-500 hover:text-zinc-950">
                        See more <i data-lucide="arrow-right" class="h-3.5 w-3.5"></i>
                    </a>
                </div>
                <div class="grid grid-cols-2 gap-3.5 sm:grid-cols-3 lg:grid-cols-5">
                    @foreach ($bestSellers as $product)
                        <x-storefront.product-card :product="$product" :wishlist-ids="$wishlistProductIds" badge="TOP" />
                    @endforeach
                </div>
            </section>
        @endif

        {{-- 8. Two-Column Style Split Cards ("Comfy styles for her" & "Comfy styles for him") --}}
        <section data-reveal class="grid grid-cols-1 gap-4 md:grid-cols-2">
            @if ($womenCategory)
                <a href="{{ route('shop.category', $womenCategory->slug) }}" class="group grid grid-cols-12 items-center gap-4 overflow-hidden rounded-2xl bg-[#F5F6F8] p-6 transition hover:bg-[#EFEFF2]">
                    <div class="col-span-7 flex flex-col justify-between">
                        <div>
                            <h3 class="text-lg font-bold tracking-tight text-zinc-950">Comfy styles for her</h3>
                            <p class="mt-2 text-xs leading-relaxed text-zinc-500">
                                Shop women's apparel including handloom kameez, breezy linen dresses, and scarves.
                            </p>
                        </div>
                        <span class="mt-5 inline-flex items-center gap-1.5 text-xs font-semibold text-zinc-900">
                            Shop {{ $womenCategory->name }} <i data-lucide="arrow-right" class="h-3.5 w-3.5 transition group-hover:translate-x-0.5"></i>
                        </span>
                    </div>
                    <div class="col-span-5">
                        @if ($womenCategory->image_path)
                            <img src="{{ Storage::disk(config('ecommerce.media.disk', 'public'))->url($womenCategory->image_path) }}" alt="{{ $womenCategory->name }}" loading="lazy" class="aspect-[4/5] w-full rounded-xl object-cover transition duration-500 group-hover:scale-105">
                        @endif
                    </div>
                </a>
            @endif

            @if ($menCategory)
                <a href="{{ route('shop.category', $menCategory->slug) }}" class="group grid grid-cols-12 items-center gap-4 overflow-hidden rounded-2xl bg-[#F5F6F8] p-6 transition hover:bg-[#EFEFF2]">
                    <div class="col-span-7 flex flex-col justify-between">
                        <div>
                            <h3 class="text-lg font-bold tracking-tight text-zinc-950">Comfy styles for him</h3>
                            <p class="mt-2 text-xs leading-relaxed text-zinc-500">
                                Shop men's apparel including pure linen shirts, minimal panjabis, chinos, and overshirts.
                            </p>
                        </div>
                        <span class="mt-5 inline-flex items-center gap-1.5 text-xs font-semibold text-zinc-900">
                            Shop {{ $menCategory->name }} <i data-lucide="arrow-right" class="h-3.5 w-3.5 transition group-hover:translate-x-0.5"></i>
                        </span>
                    </div>
                    <div class="col-span-5">
                        @if ($menCategory->image_path)
                            <img src="{{ Storage::disk(config('ecommerce.media.disk', 'public'))->url($menCategory->image_path) }}" alt="{{ $menCategory->name }}" loading="lazy" class="aspect-[4/5] w-full rounded-xl object-cover transition duration-500 group-hover:scale-105">
                        @endif
                    </div>
                </a>
            @endif
        </section>

        {{-- 9. 5-Column Product Row: Ideas We Must Have For You --}}
        @if ($recommendedProducts->isNotEmpty())
            <section>
                <div class="mb-5 flex items-center justify-between">
                    <h2 class="text-base font-bold tracking-tight text-zinc-950 sm:text-lg">Ideas we must have for you</h2>
                    <a href="{{ route('shop.index', ['sort' => 'featured']) }}" class="inline-flex items-center gap-1 text-xs font-medium text-zinc-500 hover:text-zinc-950">
                        See more <i data-lucide="arrow-right" class="h-3.5 w-3.5"></i>
                    </a>
                </div>
                <div class="grid grid-cols-2 gap-3.5 sm:grid-cols-3 lg:grid-cols-5">
                    @foreach ($recommendedProducts as $product)
                        <x-storefront.product-card :product="$product" :wishlist-ids="$wishlistProductIds" />
                    @endforeach
                </div>
            </section>
        @endif

        {{-- 10. Warm Sand Brand Quick-Links Bar --}}
        @if ($featuredBrands->isNotEmpty())
            <section data-reveal class="grid grid-cols-2 divide-y divide-zinc-900/5 overflow-hidden rounded-xl bg-[#FAF4EF] sm:divide-y-0 lg:grid-cols-4">
                @foreach ($featuredBrands->take(4) as $brand)
                    <a href="{{ route('shop.brand', $brand->slug) }}" class="flex items-center justify-between gap-3 px-5 py-4 transition hover:bg-[#F4EAE1]">
                        <div class="min-w-0">
                            <p class="truncate text-xs font-bold uppercase tracking-wide text-zinc-900">{{ $brand->name }}</p>
                            <p class="text-[11px] text-zinc-500">{{ $brand->products_count }} {{ Str::plural('item', $brand->products_count) }} · Shop now</p>
                        </div>
                        <i data-lucide="arrow-right" class="h-3.5 w-3.5 shrink-0 text-zinc-400"></i>
                    </a>
                @endforeach
            </section>
        @endif

        {{-- 11. Light-Gray Newsletter Banner ("SUBSCRIBE TO THE NEWS") --}}
        <section data-reveal class="grid grid-cols-1 items-center gap-6 overflow-hidden rounded-2xl bg-[#F5F6F8] px-6 py-9 sm:px-10 md:grid-cols-12 lg:px-14">
            <div class="md:col-span-7">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-zinc-400">Stay updated</p>
                <h2 class="mt-2 text-2xl font-bold uppercase tracking-tight text-zinc-950 sm:text-3xl">
                    SUBSCRIBE TO THE NEWS
                </h2>
                <p class="mt-2 max-w-md text-xs leading-relaxed text-zinc-500 sm:text-sm">
                    Be aware of all seasonal launches, restocks, and special discounts across Bangladesh.
                </p>
                <form method="POST" action="{{ route('newsletter.subscribe') }}" class="mt-5 flex max-w-md flex-col gap-2.5 sm:flex-row">
                    @csrf
                    <input
                        type="email"
                        name="newsletter_email"
                        required
                        placeholder="Enter your email address"
                        class="flex-1 rounded-md border border-zinc-300 bg-white px-3.5 py-2 text-xs text-zinc-950 focus:border-zinc-950 focus:outline-none"
                    >
                    <button type="submit" class="rounded-md border border-zinc-900 bg-zinc-950 px-5 py-2 text-xs font-semibold text-white transition hover:bg-zinc-800">
                        Subscribe
                    </button>
                </form>
            </div>
            <div class="hidden justify-end md:col-span-5 md:flex">
                @if ($newsletterVisual)
                    <img src="{{ $newsletterVisual }}" alt="Subscribe to news" loading="lazy" class="h-44 w-56 rounded-xl object-cover shadow-xs">
                @endif
            </div>
        </section>

    </div>
@endsection
