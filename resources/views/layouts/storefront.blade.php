@php
    $siteName = $storeSettings['general.site_name'] ?? config('app.name', 'Atelier BD');
    $freeThreshold = (int) ($storeSettings['shipping.free_shipping_threshold'] ?? 2500);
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
    @vite(['resources/css/storefront.css', 'resources/js/storefront.js'])
</head>
<body class="min-h-screen bg-white pb-16 font-sans text-zinc-900 antialiased lg:pb-0" x-data="{ mobileMenu: false, searchOpen: false }">
    {{-- Top Micro Utility Bar --}}
    <div class="border-b border-zinc-100 bg-white text-[11px] text-zinc-500">
        <div class="mx-auto flex max-w-[1280px] items-center justify-between px-4 py-2 sm:px-6 lg:px-8">
            <span class="truncate">Free delivery across Bangladesh on orders over <strong class="text-zinc-800">৳{{ number_format($freeThreshold) }}</strong></span>
            <div class="hidden items-center gap-5 sm:flex">
                <span class="inline-flex items-center gap-1"><i data-lucide="map-pin" class="h-3 w-3"></i> Bangladesh</span>
                <span>BDT (৳)</span>
                <a href="{{ route('order.track') }}" class="hover:text-zinc-900">Track Order</a>
                <span>{{ $storeSettings['general.support_phone'] ?? '01700000000' }}</span>
            </div>
        </div>
    </div>

    {{-- Clean Minimal Main Header --}}
    <header class="sticky top-0 z-40 border-b border-zinc-100 bg-white/95 backdrop-blur-md">
        <div id="scroll-progress-bar" class="h-[2px] w-0 bg-amber-400 transition-[width] duration-150 ease-out"></div>
        <div class="mx-auto flex h-16 max-w-[1280px] items-center justify-between gap-4 px-4 sm:px-6 lg:px-8">
            {{-- Left: Logo + Clean Nav --}}
            <div class="flex items-center gap-6 lg:gap-8">
                <div class="flex items-center gap-2.5">
                    <button type="button" @click="mobileMenu = true" class="rounded-lg p-1.5 text-zinc-700 hover:bg-zinc-100 lg:hidden" aria-label="Open navigation">
                        <i data-lucide="menu" class="h-5 w-5"></i>
                    </button>
                    <a href="{{ route('home') }}" class="flex items-center gap-1.5 text-xl font-bold tracking-tight text-zinc-950">
                        <span>{{ $siteName }}</span>
                        <span class="h-1.5 w-1.5 rounded-full bg-amber-500"></span>
                    </a>
                </div>

                {{-- Desktop Navigation --}}
                <nav class="hidden items-center gap-6 lg:flex" aria-label="Primary navigation">
                    <a href="{{ route('shop.index') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-zinc-800 transition hover:text-amber-600">
                        <i data-lucide="menu" class="h-3.5 w-3.5"></i>
                        All
                    </a>

                    @foreach (array_slice($navCategories, 0, 5) as $navCat)
                        @if (! empty($navCat['children']))
                            <div class="relative" x-data="{ open: false }" @mouseenter="open = true" @mouseleave="open = false">
                                <a href="{{ route('shop.category', $navCat['slug']) }}" class="inline-flex items-center gap-1 py-5 text-xs font-medium text-zinc-600 transition hover:text-zinc-950">
                                    {{ $navCat['name'] }}
                                    <i data-lucide="chevron-down" class="h-3 w-3 text-zinc-400"></i>
                                </a>
                                <div
                                    x-show="open"
                                    x-cloak
                                    x-transition.opacity.duration.150ms
                                    class="absolute left-0 top-full w-56 rounded-xl border border-zinc-200 bg-white p-3.5 shadow-xl"
                                >
                                    <p class="mb-2 px-2 text-[10px] font-semibold uppercase tracking-wider text-zinc-400">{{ $navCat['name'] }}</p>
                                    <ul class="space-y-1">
                                        @foreach ($navCat['children'] as $child)
                                            <li>
                                                <a href="{{ route('shop.category', $child['slug']) }}" class="block rounded-lg px-2 py-1.5 text-xs font-medium text-zinc-700 hover:bg-[#FAF4EF] hover:text-zinc-950">
                                                    {{ $child['name'] }}
                                                </a>
                                            </li>
                                        @endforeach
                                    </ul>
                                </div>
                            </div>
                        @else
                            <a href="{{ route('shop.category', $navCat['slug']) }}" class="text-xs font-medium text-zinc-600 transition hover:text-zinc-950">
                                {{ $navCat['name'] }}
                            </a>
                        @endif
                    @endforeach
                </nav>
            </div>

            {{-- Right: Search + Account + Wishlist + Bag --}}
            <div class="flex items-center gap-2 sm:gap-3">
                <button type="button" @click="searchOpen = !searchOpen" class="inline-flex items-center gap-1.5 rounded-full bg-[#F5F6F8] px-3 py-1.5 text-xs text-zinc-600 transition hover:bg-zinc-200/70" aria-label="Search catalog">
                    <i data-lucide="search" class="h-3.5 w-3.5"></i>
                    <span class="hidden sm:inline">Search</span>
                </button>

                @auth('web')
                    <a href="{{ route('customer.account') }}" class="rounded-full p-2 text-zinc-700 transition hover:bg-[#F5F6F8]" aria-label="My account">
                        <i data-lucide="user" class="h-4 w-4"></i>
                    </a>
                    <a href="{{ route('customer.wishlist') }}" class="relative rounded-full p-2 text-zinc-700 transition hover:bg-[#F5F6F8]" aria-label="Wishlist">
                        <i data-lucide="heart" class="h-4 w-4"></i>
                        @if (count($wishlistProductIds) > 0)
                            <span class="absolute right-0.5 top-0.5 flex h-4 min-w-4 items-center justify-center rounded-full bg-amber-500 px-1 text-[9px] font-bold text-white">{{ count($wishlistProductIds) }}</span>
                        @endif
                    </a>
                @else
                    <a href="{{ route('login') }}" class="rounded-full p-2 text-zinc-700 transition hover:bg-[#F5F6F8]" aria-label="Sign in">
                        <i data-lucide="user" class="h-4 w-4"></i>
                    </a>
                @endauth

                <button
                    type="button"
                    @click="$store.cart.open = true"
                    class="relative inline-flex items-center gap-1.5 rounded-full p-2 text-zinc-800 transition hover:bg-[#F5F6F8]"
                    aria-label="Open shopping bag"
                >
                    <i data-lucide="shopping-bag" class="h-4 w-4"></i>
                    <span
                        x-show="$store.cart.summary.item_count > 0"
                        x-text="$store.cart.summary.item_count"
                        class="flex h-4 min-w-4 items-center justify-center rounded-full bg-amber-500 px-1 text-[10px] font-bold tabular-nums text-white"
                    ></span>
                </button>
            </div>
        </div>

        {{-- Expandable Search Bar --}}
        <div x-show="searchOpen" x-cloak x-collapse class="border-t border-zinc-100 bg-white">
            <form method="GET" action="{{ route('shop.search') }}" class="mx-auto flex max-w-2xl items-center gap-2 px-4 py-3">
                <i data-lucide="search" class="h-4 w-4 text-zinc-400"></i>
                <input
                    type="search"
                    name="q"
                    value="{{ request('q') }}"
                    placeholder="Search shirts, panjabi, linen dresses, SKU..."
                    class="flex-1 bg-transparent text-sm text-zinc-950 placeholder:text-zinc-400 focus:outline-none"
                >
                <button type="submit" class="rounded-lg bg-zinc-950 px-4 py-1.5 text-xs font-semibold text-white">Search</button>
                <button type="button" @click="searchOpen = false" class="p-1 text-zinc-400 hover:text-zinc-900" aria-label="Close search">
                    <i data-lucide="x" class="h-4 w-4"></i>
                </button>
            </form>
        </div>
    </header>

    {{-- Mobile Navigation Drawer --}}
    <div x-show="mobileMenu" x-cloak class="fixed inset-0 z-50 lg:hidden">
        <div @click="mobileMenu = false" class="fixed inset-0 bg-zinc-950/50 backdrop-blur-xs"></div>
        <div x-trap.noscroll="mobileMenu" class="fixed inset-y-0 left-0 flex w-80 max-w-full flex-col bg-white shadow-2xl">
            <div class="flex h-16 items-center justify-between border-b border-zinc-100 px-5">
                <span class="text-base font-bold">{{ $siteName }}</span>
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
                    <a href="{{ route('customer.account') }}" class="block rounded-lg bg-zinc-950 py-2.5 text-center font-medium text-white">My Account</a>
                @else
                    <a href="{{ route('login') }}" class="block rounded-lg bg-zinc-950 py-2.5 text-center font-medium text-white">Sign In / Register</a>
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

            <div x-show="$store.cart.summary.item_count > 0 && $store.cart.summary.free_shipping_threshold > 0" class="border-b border-zinc-100 bg-[#FAF4EF] px-6 py-3 text-xs text-zinc-700">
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
                        <a href="{{ route('shop.index') }}" @click="$store.cart.open = false" class="mt-5 rounded-lg bg-zinc-950 px-5 py-2.5 text-xs font-medium text-white">Continue Shopping</a>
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
                    <a href="{{ route('checkout.index') }}" class="rounded-lg bg-zinc-950 py-2.5 text-center text-xs font-semibold text-white hover:bg-zinc-800">Checkout</a>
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
                            class="w-full rounded-xl bg-zinc-950 py-3 text-xs font-semibold tracking-wide text-white hover:bg-zinc-800"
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
    <div class="fixed bottom-20 right-5 z-50 flex flex-col gap-2 lg:bottom-5" aria-live="polite">
        <template x-for="toast in $store.toast.items" :key="toast.id">
            <div
                x-transition
                :class="toast.type === 'error' ? 'bg-rose-600 text-white' : 'bg-zinc-950 text-white'"
                class="rounded-lg px-4 py-2.5 text-xs font-medium shadow-lg"
                x-text="toast.message"
            ></div>
        </template>
    </div>

    @if (session('status'))
        <div class="mx-auto mt-4 max-w-[1280px] px-4 sm:px-6 lg:px-8">
            <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                {{ session('status') }}
            </div>
        </div>
    @endif

    @if ($errors->any())
        <div class="mx-auto mt-4 max-w-[1280px] px-4 sm:px-6 lg:px-8">
            <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                {{ $errors->first() }}
            </div>
        </div>
    @endif

    <main>
        @yield('content')
    </main>

    {{-- Warm Sand Minimal Footer --}}
    <footer class="mt-16 bg-[#FAF4EF]">
        <div class="mx-auto max-w-[1280px] px-4 py-14 sm:px-6 lg:px-8">
            <div class="grid grid-cols-2 gap-8 md:grid-cols-4">
                <div>
                    <h3 class="text-xs font-semibold text-zinc-950">Get to Know Us</h3>
                    <ul class="mt-3.5 space-y-2 text-xs text-zinc-600">
                        <li><a href="{{ route('pages.about') }}" class="hover:text-zinc-950">About {{ $siteName }}</a></li>
                        <li><a href="{{ route('shop.index', ['sort' => 'newest']) }}" class="hover:text-zinc-950">New Arrivals</a></li>
                        <li><a href="{{ route('shop.index', ['sort' => 'featured']) }}" class="hover:text-zinc-950">Featured Collection</a></li>
                        <li><a href="{{ route('shop.index', ['sort' => 'best_selling']) }}" class="hover:text-zinc-950">Best Sellers</a></li>
                    </ul>
                </div>
                <div>
                    <h3 class="text-xs font-semibold text-zinc-950">Shop Departments</h3>
                    <ul class="mt-3.5 space-y-2 text-xs text-zinc-600">
                        <li><a href="{{ route('shop.index') }}" class="hover:text-zinc-950">All Products</a></li>
                        @foreach (array_slice($navCategories, 0, 4) as $c)
                            <li><a href="{{ route('shop.category', $c['slug']) }}" class="hover:text-zinc-950">{{ $c['name'] }}</a></li>
                        @endforeach
                    </ul>
                </div>
                <div>
                    <h3 class="text-xs font-semibold text-zinc-950">Customer Service</h3>
                    <ul class="mt-3.5 space-y-2 text-xs text-zinc-600">
                        <li><a href="{{ route('order.track') }}" class="hover:text-zinc-950">Track Your Order</a></li>
                        <li><a href="{{ route('cart.index') }}" class="hover:text-zinc-950">Shopping Bag</a></li>
                        <li><a href="{{ route('pages.shipping') }}" class="hover:text-zinc-950">Shipping &amp; Returns</a></li>
                        <li><a href="{{ route('pages.privacy') }}" class="hover:text-zinc-950">Privacy Policy</a></li>
                        <li><a href="{{ route('pages.terms') }}" class="hover:text-zinc-950">Terms &amp; Conditions</a></li>
                        <li>Support: {{ $storeSettings['general.support_phone'] ?? '01700000000' }}</li>
                        <li>{{ $storeSettings['general.support_email'] ?? 'support@example.com' }}</li>
                    </ul>
                </div>
                <div>
                    <h3 class="text-xs font-semibold text-zinc-950">Account &amp; Delivery</h3>
                    <ul class="mt-3.5 space-y-2 text-xs text-zinc-600">
                        <li><a href="{{ route('customer.account') }}" class="hover:text-zinc-950">My Account</a></li>
                        <li><a href="{{ route('customer.orders') }}" class="hover:text-zinc-950">Order History</a></li>
                        <li><a href="{{ route('customer.wishlist') }}" class="hover:text-zinc-950">Wishlist</a></li>
                        <li>Cash on Delivery · BDT (৳)</li>
                    </ul>
                </div>
            </div>

            <div class="mt-10 flex flex-col items-center justify-between gap-3 border-t border-zinc-900/10 pt-6 text-[11px] text-zinc-500 sm:flex-row">
                <span>&copy; {{ date('Y') }} {{ $siteName }}. All rights reserved.</span>
                <span>Nationwide Delivery across Bangladesh · Prices in BDT (৳)</span>
            </div>
        </div>
    </footer>

    {{-- Mobile Bottom Navigation Bar --}}
    <nav class="fixed inset-x-0 bottom-0 z-40 grid grid-cols-4 border-t border-zinc-200 bg-white py-2 text-center text-[10px] font-medium text-zinc-600 lg:hidden" aria-label="Mobile quick navigation">
        <a href="{{ route('home') }}" class="flex flex-col items-center gap-1 {{ request()->routeIs('home') ? 'text-zinc-950' : '' }}">
            <i data-lucide="package" class="h-4 w-4"></i>
            <span>Home</span>
        </a>
        <a href="{{ route('shop.index') }}" class="flex flex-col items-center gap-1 {{ request()->routeIs('shop.*') ? 'text-zinc-950' : '' }}">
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
