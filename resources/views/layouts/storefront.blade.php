@php
    $siteName = $cmsHeader['site_name'] ?? ($storeSettings['general.site_name'] ?? config('app.name', 'Atelier BD'));
    $freeThreshold = (int) ($storeSettings['shipping.free_shipping_threshold'] ?? 2500);
    $announcementOn = (bool) ($cmsHeader['announcement_enabled'] ?? true);
    $stickyOffset = $announcementOn ? 'top-8' : 'top-0';
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', $siteName) — {{ $siteName }}</title>
    <meta name="description" content="@yield('meta_description', $storeSettings['seo.default_meta_description'] ?? 'Premium minimal apparel across Bangladesh.')">
    <link rel="canonical" href="@yield('canonical', url()->current())">
    <meta name="robots" content="@yield('robots', 'index,follow')">
    <script>
        window.__INITIAL_CART__ = @json($initialCartSummary);
    </script>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700,800|public-sans:600,700,800|playfair-display:500i,600i,700i&display=swap" rel="stylesheet">
    @vite(['resources/css/storefront.css', 'resources/js/storefront.js'])
</head>
<body class="min-h-screen bg-white pb-16 font-sans text-[14px] text-slate-700 antialiased lg:pb-0" x-data="{ mobileMenu: false, searchOpen: false }">
    {{-- Announcement Bar (sticky top) --}}
    @if ($announcementOn)
        <div class="sticky top-0 z-[45] overflow-hidden bg-brand text-[11px] font-medium text-white">
            <div class="mx-auto flex h-8 max-w-[1440px] items-center justify-between gap-4 px-4 sm:px-6 lg:px-8">
                <div class="relative min-w-0 flex-1 overflow-hidden">
                    <div class="animate-marquee flex w-max items-center gap-10 whitespace-nowrap">
                        @foreach (range(1, 2) as $loopCopy)
                            @foreach ($cmsHeader['announcement_items'] as $announcementText)
                                <span class="inline-flex items-center gap-1.5"><i data-lucide="sparkles" class="h-3.5 w-3.5"></i> {{ $announcementText }}</span>
                            @endforeach
                        @endforeach
                    </div>
                </div>
                @if ($cmsHeader['announcement_show_track'] || $cmsHeader['announcement_show_phone'])
                    <div class="hidden shrink-0 items-center gap-4 md:flex">
                        @if ($cmsHeader['announcement_show_track'])
                            <a href="{{ route('order.track') }}" class="inline-flex items-center gap-1 hover:text-white/80"><i data-lucide="map-pin" class="h-3.5 w-3.5"></i> Track Order</a>
                        @endif
                        @if ($cmsHeader['announcement_show_phone'])
                            <span class="inline-flex items-center gap-1"><i data-lucide="phone" class="h-3.5 w-3.5"></i> {{ $storeSettings['general.support_phone'] ?? '01700000000' }}</span>
                        @endif
                    </div>
                @endif
            </div>
        </div>
    @endif

    {{-- Main Header (full-width edge-to-edge) --}}
    <header class="sticky {{ $stickyOffset }} z-[42] border-b border-slate-100 bg-white/95 backdrop-blur-md lg:relative lg:top-auto lg:bg-white lg:backdrop-blur-none">
        <div class="mx-auto max-w-[1440px]">
            {{-- Main row --}}
            <div class="flex h-16 items-center gap-3 px-4 sm:px-6 lg:h-[80px] lg:gap-5 lg:px-8">
                <div class="flex shrink-0 items-center gap-1.5">
                    <button type="button" @click="mobileMenu = true" class="rounded-lg p-1.5 text-slate-700 hover:bg-slate-100 lg:hidden" aria-label="Open navigation">
                        <i data-lucide="menu" class="h-5 w-5"></i>
                    </button>
                    <a href="{{ route('home') }}" class="flex items-center font-accent text-2xl font-bold italic leading-none tracking-tight text-brand lg:text-[32px]">
                        @if (! empty($cmsHeader['logo_url']))
                            <img src="{{ $cmsHeader['logo_url'] }}" alt="{{ $siteName }}" class="h-11 w-auto max-w-[190px] object-contain lg:h-14 lg:max-w-[240px]">
                        @else
                            {{ $siteName }}
                        @endif
                    </a>
                </div>

                {{-- Search --}}
                <form method="GET" action="{{ route('shop.search') }}" class="hidden flex-1 items-center rounded-full border border-slate-200 bg-white transition focus-within:border-brand focus-within:ring-2 focus-within:ring-brand/10 lg:flex">
                    <input
                        type="search"
                        name="q"
                        value="{{ request('q') }}"
                        placeholder="{{ $cmsHeader['search_placeholder'] }}"
                        class="min-w-0 flex-1 bg-transparent px-5 py-3 text-sm text-ink placeholder:text-slate-400 focus:outline-none"
                    >
                    <button type="submit" class="px-5 text-slate-600 hover:text-brand" aria-label="Search">
                        <i data-lucide="search" class="h-5 w-5"></i>
                    </button>
                </form>

                {{-- Login / User Name + Cart --}}
                <div class="ml-auto flex items-center gap-2 sm:gap-3 lg:ml-0 lg:gap-4">
                    <button type="button" @click="searchOpen = !searchOpen" class="rounded-full p-2 text-slate-700 transition hover:bg-slate-100 lg:hidden" aria-label="Search catalog">
                        <i data-lucide="search" class="h-5 w-5"></i>
                    </button>

                    @if ($cmsHeader['show_account'])
                        @auth('web')
                            <a href="{{ route('customer.account') }}" class="inline-flex items-center gap-2.5 rounded-full border border-slate-200 bg-white py-1.5 pl-1.5 pr-4 text-sm font-semibold text-ink transition hover:border-brand hover:text-brand">
                                <span class="flex h-8 w-8 items-center justify-center rounded-full bg-brand-soft text-brand">
                                    <i data-lucide="user" class="h-4 w-4"></i>
                                </span>
                                <span class="hidden max-w-[140px] truncate sm:inline">{{ auth('web')->user()->name }}</span>
                            </a>
                        @else
                            <div class="flex items-center gap-2">
                                <a href="{{ route('login') }}" class="inline-flex items-center gap-1.5 rounded-full border border-slate-200 bg-white px-4 py-2 text-sm font-semibold text-ink transition hover:border-brand hover:bg-brand-soft/60 hover:text-brand">
                                    <i data-lucide="user" class="h-4 w-4"></i>
                                    <span>Login</span>
                                </a>
                                <a href="{{ route('register') }}" class="hidden items-center rounded-full bg-brand px-4 py-2 text-sm font-semibold text-white transition hover:bg-brand-dark sm:inline-flex">
                                    Register
                                </a>
                            </div>
                        @endauth
                    @endif

                    @auth('web')
                        <a href="{{ route('customer.wishlist') }}" class="relative hidden h-10 w-10 items-center justify-center rounded-full border border-slate-200 text-slate-700 transition hover:border-brand hover:text-brand sm:flex" aria-label="Wishlist">
                            <i data-lucide="heart" class="h-5 w-5"></i>
                            @if (count($wishlistProductIds) > 0)
                                <span class="absolute -right-1 -top-1 flex h-4 min-w-4 items-center justify-center rounded-full bg-red-600 px-1 text-[9px] font-bold text-white">{{ count($wishlistProductIds) }}</span>
                            @endif
                        </a>
                    @endauth

                    @if ($cmsHeader['show_cart'])
                        <button type="button" @click="$store.cart.open = true" class="inline-flex items-center gap-2 rounded-full border border-slate-200 bg-white px-3.5 py-2 text-sm font-semibold text-ink transition hover:border-brand hover:text-brand" aria-label="Open shopping cart">
                            <span class="relative flex items-center justify-center">
                                <i data-lucide="shopping-cart" class="h-5 w-5"></i>
                                <span x-text="$store.cart.summary.item_count" class="absolute -right-2 -top-2 flex h-4 min-w-4 items-center justify-center rounded-full bg-red-600 px-1 text-[9px] font-bold tabular-nums text-white"></span>
                            </span>
                            <span class="hidden sm:inline">Cart</span>
                        </button>
                    @endif
                </div>
            </div>

            {{-- Mobile search --}}
            <div x-show="searchOpen" x-cloak x-collapse class="border-t border-slate-100 lg:hidden">
                <form method="GET" action="{{ route('shop.search') }}" class="flex items-center gap-2 p-3">
                    <input
                        type="search"
                        name="q"
                        value="{{ request('q') }}"
                        placeholder="{{ $cmsHeader['search_placeholder'] }}"
                        class="min-w-0 flex-1 rounded-full border border-slate-200 bg-slate-50 px-4 py-2 text-sm text-ink placeholder:text-slate-400 focus:border-brand focus:outline-none"
                    >
                    <button type="submit" class="rounded-full bg-brand px-4 py-2 text-xs font-semibold text-white">Search</button>
                </form>
            </div>
        </div>
        <div id="scroll-progress-bar" class="hidden"></div>
    </header>

    {{-- Sticky Primary Nav Bar (desktop, full-width edge-to-edge) --}}
    <div class="sticky {{ $stickyOffset }} z-40 hidden border-b border-slate-200/90 bg-white/95 shadow-[0_4px_20px_-14px_rgba(15,23,42,0.16)] backdrop-blur-md lg:block">
        <nav class="mx-auto flex max-w-[1440px] items-center gap-1.5 px-4 py-2 sm:px-6 lg:px-8" aria-label="Primary navigation">
            @foreach ($cmsHeader['nav_links'] as $navIndex => $navItem)
                @php
                    $navPath = ltrim((string) parse_url($navItem['url'], PHP_URL_PATH), '/');
                    $navActive = $navPath === '' ? request()->is('/') : request()->is($navPath) || request()->is($navPath.'/*');
                @endphp
                <a href="{{ $navItem['url'] }}" class="rounded-lg px-4 py-2 text-sm font-semibold transition {{ $navActive ? 'bg-brand text-white' : 'text-slate-800 hover:bg-brand-soft hover:text-brand' }}">{{ $navItem['label'] }}</a>

                {{-- All Categories dropdown right after Home --}}
                @if ($navIndex === 0 && $cmsHeader['show_categories_btn'])
                    <div class="relative" x-data="{ open: false }" @click.outside="open = false" @keydown.escape="open = false">
                        <button type="button" @click="open = !open" :aria-expanded="open" class="inline-flex items-center gap-2 rounded-lg border border-brand/20 bg-brand-soft px-4 py-2 text-sm font-semibold text-brand transition hover:bg-brand hover:text-white">
                            <i data-lucide="layout-grid" class="h-4 w-4"></i>
                            <span>All Categories</span>
                            <i data-lucide="chevron-down" class="h-3.5 w-3.5 transition-transform duration-200" :class="open && 'rotate-180'"></i>
                        </button>
                        <div x-show="open" x-cloak x-transition.opacity.duration.150ms class="absolute left-0 top-full z-50 mt-2 w-64 rounded-2xl border border-slate-200 bg-white p-2 shadow-xl">
                            <a href="{{ route('shop.index') }}" class="flex items-center justify-between rounded-xl px-3 py-2.5 text-sm font-bold text-ink hover:bg-brand-soft hover:text-brand">
                                All Products <i data-lucide="arrow-right" class="h-3.5 w-3.5"></i>
                            </a>
                            @foreach ($navCategories as $navCat)
                                <div x-data="{ sub: false }" @mouseenter="sub = true" @mouseleave="sub = false" class="relative">
                                    <a href="{{ route('shop.category', $navCat['slug']) }}" class="flex items-center justify-between rounded-xl px-3 py-2.5 text-sm font-medium text-slate-700 hover:bg-brand-soft hover:text-brand">
                                        {{ $navCat['name'] }}
                                        @if (! empty($navCat['children']))
                                            <i data-lucide="chevron-right" class="h-3.5 w-3.5"></i>
                                        @endif
                                    </a>
                                    @if (! empty($navCat['children']))
                                        <div x-show="sub" x-cloak class="absolute left-full top-0 pl-2">
                                            <ul class="w-56 rounded-2xl border border-slate-200 bg-white p-2 shadow-xl">
                                                @foreach ($navCat['children'] as $child)
                                                    <li><a href="{{ route('shop.category', $child['slug']) }}" class="block rounded-xl px-3 py-2 text-sm text-slate-700 hover:bg-brand-soft hover:text-brand">{{ $child['name'] }}</a></li>
                                                @endforeach
                                            </ul>
                                        </div>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif
            @endforeach
            @if ($cmsHeader['show_category_links'])
                @foreach (array_slice($navCategories, 0, 4) as $navCat)
                    <a href="{{ route('shop.category', $navCat['slug']) }}" class="rounded-lg px-4 py-2 text-sm font-semibold text-slate-800 transition hover:bg-brand-soft hover:text-brand">{{ $navCat['name'] }}</a>
                @endforeach
            @endif
        </nav>
    </div>

    {{-- Mobile Navigation Drawer --}}
    <div x-show="mobileMenu" x-cloak class="fixed inset-0 z-50 lg:hidden">
        <div @click="mobileMenu = false" class="fixed inset-0 bg-zinc-950/50 backdrop-blur-xs"></div>
        <div x-trap.noscroll="mobileMenu" class="fixed inset-y-0 left-0 flex w-80 max-w-full flex-col bg-white shadow-2xl">
            <div class="flex h-16 items-center justify-between border-b border-zinc-100 px-5">
                <span class="font-accent text-xl font-bold italic text-brand">{{ $siteName }}</span>
                <button type="button" @click="mobileMenu = false" class="p-1.5 text-zinc-500" aria-label="Close menu">
                    <i data-lucide="x" class="h-5 w-5"></i>
                </button>
            </div>
            <nav class="flex-1 overflow-y-auto px-5 py-4 space-y-3 text-sm">
                <a href="{{ route('shop.index') }}" class="block py-1.5 font-semibold text-zinc-950">Shop All</a>
                @foreach ($navCategories as $navCat)
                    <div>
                        <a href="{{ route('shop.category', $navCat['slug']) }}" class="block py-1.5 font-medium text-zinc-900">{{ $navCat['name'] }}</a>
                        @if (! empty($navCat['children']))
                            <div class="mt-1 space-y-1 border-l border-zinc-200 pl-3">
                                @foreach ($navCat['children'] as $child)
                                    <a href="{{ route('shop.category', $child['slug']) }}" class="block py-1 text-xs text-zinc-600">{{ $child['name'] }}</a>
                                @endforeach
                            </div>
                        @endif
                    </div>
                @endforeach
            </nav>
            <div class="border-t border-zinc-100 p-5 text-sm">
                @auth('web')
                    <a href="{{ route('customer.account') }}" class="block rounded-lg bg-brand py-2.5 text-center font-medium text-white">My Account</a>
                @else
                    <a href="{{ route('login') }}" class="block rounded-lg bg-brand py-2.5 text-center font-medium text-white">Sign In / Register</a>
                @endauth
            </div>
        </div>
    </div>

    {{-- Slide-Over Mini Cart Drawer --}}
    <div x-show="$store.cart.open" x-cloak class="fixed inset-0 z-50">
        <div
            x-show="$store.cart.open"
            x-transition:enter="transition-opacity ease-out duration-250"
            x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100"
            x-transition:leave="transition-opacity ease-in duration-200"
            x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0"
            @click="$store.cart.open = false"
            class="fixed inset-0 bg-zinc-950/45 backdrop-blur-xs"
        ></div>
        <aside
            x-show="$store.cart.open"
            x-transition:enter="transition transform ease-out duration-300"
            x-transition:enter-start="translate-x-full"
            x-transition:enter-end="translate-x-0"
            x-transition:leave="transition transform ease-in duration-200"
            x-transition:leave-start="translate-x-0"
            x-transition:leave-end="translate-x-full"
            x-trap.noscroll="$store.cart.open"
            class="fixed inset-y-0 right-0 flex w-full max-w-md flex-col bg-white shadow-2xl"
        >
            <div class="flex h-16 items-center justify-between border-b border-zinc-100 px-6">
                <h2 class="text-base font-semibold text-zinc-950">
                    Shopping Bag (<span x-text="$store.cart.summary.item_count"></span>)
                </h2>
                <button type="button" @click="$store.cart.open = false" class="rounded-lg p-1.5 text-zinc-500 hover:bg-zinc-100" aria-label="Close bag">
                    <i data-lucide="x" class="h-5 w-5"></i>
                </button>
            </div>

            <div x-show="$store.cart.summary.item_count > 0 && $store.cart.summary.free_shipping_threshold > 0" class="border-b border-zinc-100 bg-brand-soft px-6 py-3 text-xs text-zinc-700">
                <template x-if="$store.cart.summary.free_shipping_remaining > 0">
                    <span>Add <strong class="tabular-nums text-zinc-950" x-text="$store.cart.formatMoney($store.cart.summary.free_shipping_remaining)"></strong> more for Free Delivery.</span>
                </template>
                <template x-if="$store.cart.summary.free_shipping_remaining <= 0">
                    <span class="font-medium text-emerald-700">You unlocked Free Delivery across Bangladesh!</span>
                </template>
            </div>

            <div class="flex-1 overflow-y-auto px-6 py-5">
                <template x-if="$store.cart.summary.items.length === 0">
                    <div class="flex h-full flex-col items-center justify-center text-center">
                        <p class="text-sm font-medium text-zinc-900">Your shopping bag is empty</p>
                        <p class="mt-1 text-xs text-zinc-500">Explore our latest essentials.</p>
                        <a href="{{ route('shop.index') }}" @click="$store.cart.open = false" class="mt-5 rounded-lg bg-brand px-5 py-2.5 text-xs font-medium text-white">Continue Shopping</a>
                    </div>
                </template>

                <ul class="divide-y divide-zinc-100" x-show="$store.cart.summary.items.length > 0">
                    <template x-for="item in $store.cart.summary.items" :key="item.id">
                        <li class="flex gap-4 py-4">
                            <div class="h-20 w-16 shrink-0 overflow-hidden rounded-lg bg-[#F5F6F8]">
                                <img x-show="item.image_url" :src="item.image_url" :alt="item.product_name" class="h-full w-full object-cover">
                            </div>
                            <div class="flex flex-1 flex-col">
                                <div class="flex justify-between gap-2">
                                    <a :href="`/product/${item.product_slug}`" class="text-sm font-medium text-zinc-950 hover:underline" x-text="item.product_name"></a>
                                    <button type="button" @click="$store.cart.remove(item.id)" class="text-xs text-zinc-400 hover:text-rose-600">Remove</button>
                                </div>
                                <p x-show="item.variant_name" class="mt-0.5 text-xs text-zinc-500" x-text="item.variant_name"></p>
                                <div class="mt-auto flex items-center justify-between pt-2">
                                    <div class="inline-flex items-center rounded-md border border-zinc-200">
                                        <button type="button" @click="$store.cart.updateQty(item.id, item.quantity - 1)" class="px-2 py-1 text-xs text-zinc-600 hover:bg-zinc-50">−</button>
                                        <span class="px-2.5 text-xs font-medium tabular-nums" x-text="item.quantity"></span>
                                        <button type="button" @click="$store.cart.updateQty(item.id, item.quantity + 1)" class="px-2 py-1 text-xs text-zinc-600 hover:bg-zinc-50">+</button>
                                    </div>
                                    <span class="text-sm font-semibold tabular-nums text-zinc-950" x-text="$store.cart.formatMoney(item.line_total)"></span>
                                </div>
                            </div>
                        </li>
                    </template>
                </ul>
            </div>

            <div x-show="$store.cart.summary.items.length > 0" class="border-t border-zinc-100 px-6 py-5 space-y-3">
                <div class="flex items-center justify-between text-sm">
                    <span class="text-zinc-600">Subtotal</span>
                    <span class="font-semibold tabular-nums text-zinc-950" x-text="$store.cart.formatMoney($store.cart.summary.subtotal)"></span>
                </div>
                <div class="grid grid-cols-2 gap-2.5 pt-1">
                    <a href="{{ route('cart.index') }}" class="rounded-lg border border-zinc-300 py-2.5 text-center text-xs font-semibold text-zinc-900 hover:bg-zinc-50">View Cart</a>
                    <a href="{{ route('checkout.index') }}" class="rounded-lg bg-brand py-2.5 text-center text-xs font-semibold text-white hover:bg-brand-dark">Checkout</a>
                </div>
            </div>
        </aside>
    </div>

    {{-- Quick View Modal --}}
    <div x-show="$store.quickView.open" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4">
        <div @click="$store.quickView.close()" class="fixed inset-0 bg-zinc-950/55 backdrop-blur-xs"></div>
        <div
            x-trap.noscroll="$store.quickView.open"
            @keydown.escape.window="$store.quickView.close()"
            x-show="$store.quickView.open"
            x-transition
            class="relative z-10 grid w-full max-w-2xl grid-cols-1 overflow-hidden rounded-2xl bg-white shadow-2xl sm:grid-cols-2"
        >
            <button type="button" @click="$store.quickView.close()" class="absolute right-3 top-3 z-20 flex h-8 w-8 items-center justify-center rounded-full bg-white/90 text-zinc-700 hover:bg-white" aria-label="Close quick view">
                <i data-lucide="x" class="h-4 w-4"></i>
            </button>

            <div class="aspect-[4/5] bg-[#F5F6F8] sm:aspect-auto">
                <template x-if="$store.quickView.product?.image">
                    <img :src="$store.quickView.product.image" :alt="$store.quickView.product.name" class="h-full w-full object-cover">
                </template>
            </div>

            <div class="flex flex-col p-6">
                <p x-show="$store.quickView.product?.brand" class="text-[11px] font-semibold uppercase tracking-[0.16em] text-zinc-500" x-text="$store.quickView.product?.brand"></p>
                <h3 class="mt-1 text-xl font-semibold tracking-tight text-zinc-950" x-text="$store.quickView.product?.name"></h3>
                <p class="mt-1 font-mono text-xs text-zinc-400" x-text="`SKU: ${$store.quickView.product?.sku || ''}`"></p>

                <div class="mt-4 flex items-baseline gap-2.5 tabular-nums">
                    <span class="text-xl font-semibold text-zinc-950" x-text="$store.cart.formatMoney($store.quickView.product?.price)"></span>
                    <template x-if="$store.quickView.product?.discount > 0">
                        <span class="text-sm text-zinc-400 line-through" x-text="$store.cart.formatMoney($store.quickView.product?.regular_price)"></span>
                    </template>
                </div>

                <p x-show="$store.quickView.product?.short_description" class="mt-4 text-sm leading-relaxed text-zinc-600 line-clamp-3" x-text="$store.quickView.product?.short_description"></p>

                <div class="mt-auto space-y-2.5 pt-6">
                    <template x-if="$store.quickView.product?.is_simple && $store.quickView.product?.in_stock">
                        <button
                            type="button"
                            @click="$store.cart.add($store.quickView.product.id, 1, null).then(ok => { if (ok) $store.quickView.close(); })"
                            class="w-full rounded-xl bg-brand py-3 text-xs font-semibold tracking-wide text-white hover:bg-brand-dark"
                        >
                            Add to Bag
                        </button>
                    </template>
                    <a
                        :href="$store.quickView.product?.url"
                        class="block w-full rounded-xl border border-zinc-300 py-3 text-center text-xs font-semibold tracking-wide text-zinc-950 hover:bg-zinc-50"
                    >
                        View Full Details
                    </a>
                </div>
            </div>
        </div>
    </div>

    {{-- Toast Container --}}
    <div class="pointer-events-none fixed left-1/2 top-5 z-[60] flex w-full max-w-sm -translate-x-1/2 flex-col items-center gap-2 px-4" aria-live="polite">
        <template x-for="toast in $store.toast.items" :key="toast.id">
            <div
                x-transition
                :class="toast.type === 'error' ? 'bg-rose-600 text-white' : 'bg-zinc-950 text-white'"
                class="pointer-events-auto flex items-center gap-2 rounded-full px-4 py-2 text-xs font-semibold shadow-lg ring-1 ring-black/10"
            >
                <span :class="toast.type === 'error' ? 'bg-rose-300' : 'bg-emerald-400'" class="h-2 w-2 shrink-0 rounded-full"></span>
                <span x-text="toast.message"></span>
            </div>
        </template>
    </div>

    @if (session('status'))
        <div class="mx-auto mt-4 max-w-[1320px] px-4 sm:px-6 lg:px-8">
            <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                {{ session('status') }}
            </div>
        </div>
    @endif

    @if ($errors->any())
        <div class="mx-auto mt-4 max-w-[1320px] px-4 sm:px-6 lg:px-8">
            <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                {{ $errors->first() }}
            </div>
        </div>
    @endif

    <main>
        @yield('content')
    </main>

    {{-- Dark Footer (compact with atmospheric emerald background design) --}}
    <footer class="relative isolate mt-12 overflow-hidden border-t border-emerald-500/20 bg-night text-white/75">
        {{-- Decorative background layers --}}
        <div aria-hidden="true" class="pointer-events-none absolute inset-0 bg-[radial-gradient(ellipse_at_12%_0%,rgba(22,163,107,0.32),transparent_52%),radial-gradient(ellipse_at_88%_100%,rgba(16,185,129,0.22),transparent_50%),linear-gradient(180deg,#071913_0%,#040D0C_100%)]"></div>
        <div aria-hidden="true" class="pointer-events-none absolute inset-0 opacity-[0.07]" style="background-image: radial-gradient(rgba(255,255,255,0.85) 1px, transparent 1px); background-size: 24px 24px;"></div>

        <div class="relative mx-auto max-w-[1440px] px-4 sm:px-6 lg:px-8">
            {{-- Brand + Newsletter row --}}
            <div class="flex flex-col gap-4 border-b border-white/10 py-6 md:flex-row md:items-center md:justify-between">
                <div class="max-w-lg">
                    <a href="{{ route('home') }}" class="inline-flex items-center font-accent text-2xl font-bold italic text-white">
                        @if (! empty($cmsHeader['logo_url']))
                            <span class="inline-flex items-center rounded-xl bg-white px-3 py-1.5 shadow-sm">
                                <img src="{{ $cmsHeader['logo_url'] }}" alt="{{ $siteName }}" class="h-8 w-auto max-w-[180px] object-contain">
                            </span>
                        @else
                            {{ $siteName }}
                        @endif
                    </a>
                    @if ($cmsFooter['description'] !== '')
                        <p class="mt-2 text-xs leading-relaxed text-white/60 sm:text-[13px]">{{ $cmsFooter['description'] }}</p>
                    @endif
                </div>
                @if ($cmsFooter['newsletter_enabled'])
                    <form method="POST" action="{{ route('newsletter.subscribe') }}" class="flex w-full max-w-md overflow-hidden rounded-full bg-white/10 p-1 ring-1 ring-white/15 backdrop-blur-sm focus-within:ring-emerald-400/50">
                        @csrf
                        <input type="email" name="newsletter_email" required placeholder="{{ $cmsFooter['newsletter_placeholder'] }}" class="min-w-0 flex-1 bg-transparent px-4 text-xs text-white placeholder:text-white/45 focus:outline-none sm:text-sm">
                        <button type="submit" class="rounded-full bg-emerald-400 px-5 py-2 text-xs font-bold text-night transition hover:brightness-110">{{ $cmsFooter['newsletter_button'] }}</button>
                    </form>
                @endif
            </div>

            {{-- Link columns --}}
            <div class="grid grid-cols-2 gap-6 py-7 md:grid-cols-4">
                <div>
                    <h3 class="text-[11px] font-bold uppercase tracking-[0.14em] text-emerald-300">{{ $cmsFooter['col1_title'] }}</h3>
                    <ul class="mt-3 space-y-1.5 text-[13px]">
                        @foreach (array_slice($navCategories, 0, 5) as $c)
                            <li><a href="{{ route('shop.category', $c['slug']) }}" class="transition hover:text-white">{{ $c['name'] }}</a></li>
                        @endforeach
                        <li><a href="{{ route('shop.index') }}" class="transition hover:text-white">All Products</a></li>
                    </ul>
                </div>
                <div>
                    <h3 class="text-[11px] font-bold uppercase tracking-[0.14em] text-emerald-300">{{ $cmsFooter['col2_title'] }}</h3>
                    <ul class="mt-3 space-y-1.5 text-[13px]">
                        @foreach ($cmsFooter['useful_links'] as $fLink)
                            <li><a href="{{ $fLink['url'] }}" class="transition hover:text-white">{{ $fLink['label'] }}</a></li>
                        @endforeach
                    </ul>
                </div>
                <div>
                    <h3 class="text-[11px] font-bold uppercase tracking-[0.14em] text-emerald-300">{{ $cmsFooter['col3_title'] }}</h3>
                    <ul class="mt-3 space-y-1.5 text-[13px]">
                        <li><a href="{{ route('customer.account') }}" class="transition hover:text-white">Account Dashboard</a></li>
                        <li><a href="{{ route('customer.orders') }}" class="transition hover:text-white">Order History</a></li>
                        <li><a href="{{ route('customer.wishlist') }}" class="transition hover:text-white">Wishlist</a></li>
                        <li><a href="{{ route('cart.index') }}" class="transition hover:text-white">Shopping Bag</a></li>
                    </ul>
                </div>
                <div>
                    <h3 class="text-[11px] font-bold uppercase tracking-[0.14em] text-emerald-300">{{ $cmsFooter['col4_title'] }}</h3>
                    <ul class="mt-3 space-y-2 text-[13px]">
                        <li class="flex items-start gap-2">
                            <i data-lucide="phone" class="mt-0.5 h-3.5 w-3.5 shrink-0 text-emerald-400"></i>
                            <span>{{ $storeSettings['general.support_phone'] ?? '01700000000' }}</span>
                        </li>
                        <li class="flex items-start gap-2">
                            <i data-lucide="mail" class="mt-0.5 h-3.5 w-3.5 shrink-0 text-emerald-400"></i>
                            <span class="break-all">{{ $storeSettings['general.support_email'] ?? 'support@example.com' }}</span>
                        </li>
                        @if ($cmsFooter['address'] !== '')
                            <li class="flex items-start gap-2">
                                <i data-lucide="map-pin" class="mt-0.5 h-3.5 w-3.5 shrink-0 text-emerald-400"></i>
                                <span>{{ $cmsFooter['address'] }}</span>
                            </li>
                        @endif
                        @if ($cmsFooter['payment_note'] !== '')
                            <li class="flex items-start gap-2">
                                <i data-lucide="banknote" class="mt-0.5 h-3.5 w-3.5 shrink-0 text-emerald-400"></i>
                                <span>{{ $cmsFooter['payment_note'] }}</span>
                            </li>
                        @endif
                    </ul>

                    @php
                        $socialLinks = array_filter([
                            ['facebook', 'Facebook', $cmsFooter['social']['facebook']],
                            ['instagram', 'Instagram', $cmsFooter['social']['instagram']],
                            ['youtube', 'YouTube', $cmsFooter['social']['youtube']],
                            ['tiktok', 'TikTok', $cmsFooter['social']['tiktok']],
                            ['whatsapp', 'WhatsApp', $cmsFooter['social']['whatsapp'] !== '' ? 'https://wa.me/'.preg_replace('/\D+/', '', $cmsFooter['social']['whatsapp']) : ''],
                        ], fn (array $s): bool => $s[2] !== '');
                    @endphp
                    @if ($socialLinks !== [])
                        <div class="mt-3.5 flex flex-wrap items-center gap-2">
                            @foreach ($socialLinks as [$sKey, $sName, $sUrl])
                                <a href="{{ $sUrl }}" target="_blank" rel="noopener noreferrer" aria-label="{{ $sName }}" title="{{ $sName }}" class="flex h-8 w-8 items-center justify-center rounded-full bg-white/10 text-white transition hover:bg-emerald-400 hover:text-night">
                                    @if ($sKey === 'facebook')
                                        <svg class="h-4 w-4 fill-current" viewBox="0 0 24 24" aria-hidden="true"><path d="M13.5 21v-8.2h2.7l.4-3.2h-3.1V7.5c0-.9.3-1.6 1.6-1.6h1.7V3.1c-.3 0-1.3-.1-2.5-.1-2.5 0-4.1 1.5-4.1 4.2v2.4H7.5v3.2h2.7V21h3.3z"/></svg>
                                    @elseif ($sKey === 'instagram')
                                        <svg class="h-4 w-4 fill-current" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2.2c3.2 0 3.6 0 4.9.1 1.2.1 1.8.2 2.2.4.6.2 1 .5 1.4.9.4.4.7.8.9 1.4.2.4.4 1.1.4 2.2.1 1.3.1 1.6.1 4.8s0 3.6-.1 4.9c-.1 1.2-.2 1.8-.4 2.2-.2.6-.5 1-.9 1.4-.4.4-.8.7-1.4.9-.4.2-1.1.4-2.2.4-1.3.1-1.6.1-4.9.1s-3.6 0-4.9-.1c-1.2-.1-1.8-.2-2.2-.4a3.9 3.9 0 0 1-1.4-.9c-.4-.4-.7-.8-.9-1.4-.2-.4-.4-1.1-.4-2.2-.1-1.3-.1-1.6-.1-4.9s0-3.6.1-4.9c.1-1.2.2-1.8.4-2.2.2-.6.5-1 .9-1.4.4-.4.8-.7 1.4-.9.4-.2 1.1-.4 2.2-.4 1.3-.1 1.6-.1 4.9-.1zm0 1.8c-3.2 0-3.5 0-4.8.1-.9 0-1.4.2-1.7.3-.4.2-.7.4-1 .7-.3.3-.5.6-.7 1-.1.3-.3.8-.3 1.7-.1 1.3-.1 1.6-.1 4.8s0 3.5.1 4.8c0 .9.2 1.4.3 1.7.2.4.4.7.7 1 .3.3.6.5 1 .7.3.1.8.3 1.7.3 1.3.1 1.6.1 4.8.1s3.5 0 4.8-.1c.9 0 1.4-.2 1.7-.3.4-.2.7-.4 1-.7.3-.3.5-.6.7-1 .1-.3.3-.8.3-1.7.1-1.3.1-1.6.1-4.8s0-3.5-.1-4.8c0-.9-.2-1.4-.3-1.7-.2-.4-.4-.7-.7-1-.3-.3-.6-.5-1-.7-.3-.1-.8-.3-1.7-.3-1.3-.1-1.6-.1-4.8-.1zm0 3.1a4.9 4.9 0 1 1 0 9.8 4.9 4.9 0 0 1 0-9.8zm0 8.1a3.2 3.2 0 1 0 0-6.4 3.2 3.2 0 0 0 0 6.4zm6.2-8.4a1.15 1.15 0 1 1-2.3 0 1.15 1.15 0 0 1 2.3 0z"/></svg>
                                    @elseif ($sKey === 'youtube')
                                        <svg class="h-4 w-4 fill-current" viewBox="0 0 24 24" aria-hidden="true"><path d="M23.5 6.2a3 3 0 0 0-2.1-2.1C19.5 3.6 12 3.6 12 3.6s-7.5 0-9.4.5A3 3 0 0 0 .5 6.2 31.4 31.4 0 0 0 0 12a31.4 31.4 0 0 0 .5 5.8 3 3 0 0 0 2.1 2.1c1.9.5 9.4.5 9.4.5s7.5 0 9.4-.5a3 3 0 0 0 2.1-2.1A31.4 31.4 0 0 0 24 12a31.4 31.4 0 0 0-.5-5.8zM9.6 15.6V8.4L15.8 12l-6.2 3.6z"/></svg>
                                    @elseif ($sKey === 'tiktok')
                                        <svg class="h-4 w-4 fill-current" viewBox="0 0 24 24" aria-hidden="true"><path d="M19.6 6.7a4.8 4.8 0 0 1-3.8-4.7h-3.2v13.2a2.9 2.9 0 1 1-2-2.7V9.2a6.1 6.1 0 1 0 5.2 6V8.6a8 8 0 0 0 4.6 1.5V6.9c-.3 0-.6-.1-.8-.2z"/></svg>
                                    @elseif ($sKey === 'whatsapp')
                                        <svg class="h-4 w-4 fill-current" viewBox="0 0 24 24" aria-hidden="true"><path d="M12.04 2C6.58 2 2.13 6.45 2.13 11.91c0 1.75.46 3.45 1.32 4.95L2.05 22l5.25-1.38a9.86 9.86 0 0 0 4.74 1.2h.01c5.46 0 9.91-4.45 9.91-9.91S17.5 2 12.04 2zm5.79 14.07c-.24.68-1.41 1.31-1.95 1.39-.5.08-1.13.11-1.83-.11-.42-.13-.96-.31-1.65-.61-2.9-1.25-4.79-4.18-4.94-4.38-.14-.2-1.18-1.57-1.18-3 0-1.43.75-2.13 1.01-2.42.27-.29.58-.36.77-.36h.56c.18 0 .42-.07.66.5.24.58.82 2.01.9 2.16.07.15.12.32.02.52-.1.2-.15.32-.29.49-.15.17-.31.38-.44.51-.15.15-.3.31-.13.6.17.29.76 1.26 1.64 2.04 1.13 1.01 2.08 1.32 2.37 1.47.29.15.46.12.63-.07.17-.2.73-.85.92-1.14.2-.29.39-.24.66-.15.27.1 1.7.8 1.99.95.29.15.49.22.56.34.07.12.07.7-.17 1.38z"/></svg>
                                    @endif
                                </a>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>

            <div class="flex flex-col items-center justify-between gap-2 border-t border-white/10 py-4 text-xs text-white/55 sm:flex-row">
                <span>&copy; {{ date('Y') }} All rights reserved.</span>
                <span>Powered by <strong class="font-semibold text-emerald-300">Nabid Ahmad</strong></span>
            </div>
        </div>
    </footer>

    {{-- Mobile Bottom Navigation Bar --}}
    <nav class="fixed inset-x-0 bottom-0 z-40 grid grid-cols-4 border-t border-zinc-200 bg-white py-2 text-center text-[10px] font-medium text-zinc-600 lg:hidden" aria-label="Mobile quick navigation">
        <a href="{{ route('home') }}" class="flex flex-col items-center gap-1 {{ request()->routeIs('home') ? 'text-brand' : '' }}">
            <i data-lucide="house" class="h-4 w-4"></i>
            <span>Home</span>
        </a>
        <a href="{{ route('shop.index') }}" class="flex flex-col items-center gap-1 {{ request()->routeIs('shop.*') ? 'text-brand' : '' }}">
            <i data-lucide="search" class="h-4 w-4"></i>
            <span>Shop</span>
        </a>
        <button type="button" @click="$store.cart.open = true" class="relative flex flex-col items-center gap-1">
            <i data-lucide="shopping-bag" class="h-4 w-4"></i>
            <span>Bag (<span x-text="$store.cart.summary.item_count"></span>)</span>
        </button>
        <a href="{{ auth('web')->check() ? route('customer.account') : route('login') }}" class="flex flex-col items-center gap-1">
            <i data-lucide="user" class="h-4 w-4"></i>
            <span>Account</span>
        </a>
    </nav>
</body>
</html>
