@extends('layouts.storefront')

@section('title', $pageTitle)
@section('robots', ($isSearch || $hasActiveFilters) ? 'noindex,follow' : 'index,follow')

@section('content')
    <div class="mx-auto max-w-[1360px] px-4 py-10 sm:px-6 lg:px-8" x-data="{ filterDrawer: false }">
        @php
            $breadcrumbs = [['label' => 'Home', 'url' => route('home')]];
            if ($activeCategory) {
                if ($activeCategory->parent) {
                    $breadcrumbs[] = ['label' => $activeCategory->parent->name, 'url' => route('shop.category', $activeCategory->parent->slug)];
                }
                $breadcrumbs[] = ['label' => $activeCategory->name, 'url' => null];
            } elseif ($activeBrand) {
                $breadcrumbs[] = ['label' => 'Brands', 'url' => route('shop.index')];
                $breadcrumbs[] = ['label' => $activeBrand->name, 'url' => null];
            } elseif ($isSearch) {
                $breadcrumbs[] = ['label' => 'Search Results', 'url' => null];
            } else {
                $breadcrumbs[] = ['label' => 'Shop', 'url' => null];
            }
            $baseAction = $activeCategory
                ? route('shop.category', $activeCategory->slug)
                : ($activeBrand ? route('shop.brand', $activeBrand->slug) : ($isSearch ? route('shop.search') : route('shop.index')));
        @endphp

        <x-storefront.breadcrumb :items="$breadcrumbs" />

        <div class="flex flex-col gap-4 border-b border-zinc-200 pb-6 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <h1 class="text-3xl font-semibold tracking-tight text-zinc-950">{{ $pageTitle }}</h1>
                <p class="mt-1 text-sm text-zinc-500">Showing {{ $products->total() }} {{ Str::plural('product', $products->total()) }}</p>
            </div>

            <div class="flex items-center gap-3">
                <button type="button" @click="filterDrawer = !filterDrawer" class="inline-flex items-center gap-2 rounded-lg border border-zinc-300 px-3.5 py-2 text-xs font-medium lg:hidden">
                    <i data-lucide="sliders-horizontal" class="h-4 w-4"></i>
                    Filters
                </button>

                <form method="GET" action="{{ $baseAction }}" class="flex items-center gap-2">
                    @foreach (['q', 'category', 'min_price', 'max_price', 'in_stock'] as $keep)
                        @if (! empty($filters[$keep]))
                            <input type="hidden" name="{{ $keep }}" value="{{ $filters[$keep] }}">
                        @endif
                    @endforeach
                    @foreach ((array) ($filters['attr'] ?? []) as $valId)
                        <input type="hidden" name="attr[]" value="{{ $valId }}">
                    @endforeach
                    <label for="sort" class="text-xs text-zinc-500">Sort:</label>
                    <select id="sort" name="sort" onchange="this.form.submit()" class="rounded-lg border border-zinc-200 bg-white px-3 py-2 text-xs font-medium text-zinc-900">
                        <option value="newest" @selected(($filters['sort'] ?? 'newest') === 'newest')>Newest</option>
                        <option value="featured" @selected(($filters['sort'] ?? '') === 'featured')>Featured</option>
                        <option value="best_selling" @selected(($filters['sort'] ?? '') === 'best_selling')>Best Selling</option>
                        <option value="price_asc" @selected(($filters['sort'] ?? '') === 'price_asc')>Price: Low to High</option>
                        <option value="price_desc" @selected(($filters['sort'] ?? '') === 'price_desc')>Price: High to Low</option>
                    </select>
                </form>
            </div>
        </div>

        {{-- Active Filter Chips --}}
        @if ($hasActiveFilters)
            <div class="mt-4 flex flex-wrap items-center gap-2 text-xs">
                <span class="text-zinc-500">Active filters:</span>
                @if (! empty($filters['q']))
                    <span class="rounded-full bg-zinc-100 px-3 py-1 font-medium text-zinc-800">Query: "{{ $filters['q'] }}"</span>
                @endif
                @if (! empty($filters['min_price']) || ! empty($filters['max_price']))
                    <span class="rounded-full bg-zinc-100 px-3 py-1 font-medium text-zinc-800">
                        Price: ৳{{ $filters['min_price'] ?? 0 }} – ৳{{ $filters['max_price'] ?? '∞' }}
                    </span>
                @endif
                @if (! empty($filters['in_stock']))
                    <span class="rounded-full bg-zinc-100 px-3 py-1 font-medium text-zinc-800">In Stock Only</span>
                @endif
                <a href="{{ $baseAction }}" class="font-semibold text-zinc-950 underline underline-offset-2">Clear All</a>
            </div>
        @endif

        <div class="mt-8 grid grid-cols-1 gap-10 lg:grid-cols-4">
            {{-- Filter Sidebar --}}
            <aside :class="filterDrawer ? 'block' : 'hidden lg:block'" class="space-y-7">
                <form method="GET" action="{{ $baseAction }}" class="space-y-6">
                    @if (! empty($filters['q']))
                        <input type="hidden" name="q" value="{{ $filters['q'] }}">
                    @endif

                    {{-- Nested Categories --}}
                    @if ($categories->isNotEmpty())
                        <div>
                            <h2 class="text-xs font-semibold uppercase tracking-wider text-zinc-950">Categories</h2>
                            <ul class="mt-3 space-y-1.5 text-sm">
                                @foreach ($categories as $cat)
                                    <li>
                                        <a href="{{ route('shop.category', $cat->slug) }}" @class(['hover:text-zinc-950', 'font-semibold text-zinc-950' => $activeCategory?->id === $cat->id, 'text-zinc-600' => $activeCategory?->id !== $cat->id])>
                                            {{ $cat->name }}
                                        </a>
                                        @if ($cat->children->isNotEmpty())
                                            <ul class="mt-1 space-y-1 border-l border-zinc-200 pl-3 text-xs">
                                                @foreach ($cat->children as $child)
                                                    <li>
                                                        <a href="{{ route('shop.category', $child->slug) }}" @class(['hover:text-zinc-950', 'font-semibold text-zinc-950' => $activeCategory?->id === $child->id, 'text-zinc-500' => $activeCategory?->id !== $child->id])>
                                                            {{ $child->name }}
                                                        </a>
                                                    </li>
                                                @endforeach
                                            </ul>
                                        @endif
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    {{-- Price Range --}}
                    <div class="border-t border-zinc-200 pt-5">
                        <h2 class="text-xs font-semibold uppercase tracking-wider text-zinc-950">Price Range (BDT)</h2>
                        <div class="mt-3 grid grid-cols-2 gap-2">
                            <input type="number" name="min_price" min="0" value="{{ $filters['min_price'] ?? '' }}" placeholder="Min ৳" class="rounded-lg border border-zinc-200 px-3 py-1.5 text-xs">
                            <input type="number" name="max_price" min="0" value="{{ $filters['max_price'] ?? '' }}" placeholder="Max ৳" class="rounded-lg border border-zinc-200 px-3 py-1.5 text-xs">
                        </div>
                    </div>

                    {{-- Brands --}}
                    @if (! $activeBrand && $brands->isNotEmpty())
                        <div class="border-t border-zinc-200 pt-5">
                            <h2 class="text-xs font-semibold uppercase tracking-wider text-zinc-950">Brand</h2>
                            <div class="mt-3 space-y-2 text-xs text-zinc-700">
                                @php $selectedBrands = (array) ($filters['brand'] ?? []); @endphp
                                @foreach ($brands as $b)
                                    <label class="flex items-center gap-2">
                                        <input type="checkbox" name="brand[]" value="{{ $b->slug }}" @checked(in_array($b->slug, $selectedBrands, true)) class="h-3.5 w-3.5 rounded border-zinc-300">
                                        <span>{{ $b->name }}</span>
                                    </label>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    {{-- Filterable Attributes (Size, Color, Fabric, etc.) --}}
                    @php $selectedAttrIds = array_map('intval', (array) ($filters['attr'] ?? [])); @endphp
                    @foreach ($filterableAttributes as $attr)
                        @if ($attr->values->isNotEmpty())
                            <div class="border-t border-zinc-200 pt-5">
                                <h2 class="text-xs font-semibold uppercase tracking-wider text-zinc-950">{{ $attr->name }}</h2>
                                <div class="mt-3 flex flex-wrap gap-2">
                                    @foreach ($attr->values as $val)
                                        <label class="inline-flex cursor-pointer items-center gap-1.5 rounded-full border border-zinc-200 px-2.5 py-1 text-xs has-[:checked]:border-zinc-950 has-[:checked]:bg-zinc-950 has-[:checked]:text-white">
                                            <input type="checkbox" name="attr[]" value="{{ $val->id }}" @checked(in_array($val->id, $selectedAttrIds, true)) class="sr-only">
                                            @if ($val->color_hex)
                                                <span class="h-2.5 w-2.5 rounded-full border border-black/15" style="background:{{ $val->color_hex }}"></span>
                                            @endif
                                            <span>{{ $val->value }}</span>
                                        </label>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    @endforeach

                    <div class="border-t border-zinc-200 pt-5">
                        <label class="flex items-center gap-2 text-xs font-medium text-zinc-700">
                            <input type="checkbox" name="in_stock" value="1" @checked(! empty($filters['in_stock'])) class="h-4 w-4 rounded border-zinc-300">
                            <span>In Stock Only</span>
                        </label>
                    </div>

                    <button type="submit" class="w-full rounded-lg bg-zinc-950 py-2.5 text-xs font-semibold text-white hover:bg-zinc-800">
                        Apply Filters
                    </button>
                </form>
            </aside>

            {{-- Product Grid --}}
            <div class="lg:col-span-3">
                @if ($products->isNotEmpty())
                    <div class="grid grid-cols-2 gap-x-4 gap-y-8 sm:grid-cols-3">
                        @foreach ($products as $product)
                            <x-storefront.product-card :product="$product" :wishlist-ids="$wishlistProductIds" />
                        @endforeach
                    </div>

                    @if ($products->hasPages())
                        <div class="mt-10 border-t border-zinc-200 pt-6">
                            {{ $products->links() }}
                        </div>
                    @endif
                @else
                    <div class="rounded-2xl border border-dashed border-zinc-300 bg-surface-subtle p-14 text-center">
                        <p class="text-base font-medium text-zinc-900">No products match your filters</p>
                        <p class="mt-1 text-sm text-zinc-500">Try adjusting or clearing your filter selection.</p>
                        <a href="{{ route('shop.index') }}" class="mt-5 inline-block rounded-lg bg-zinc-950 px-5 py-2.5 text-xs font-semibold text-white">Browse All Products</a>
                    </div>
                @endif
            </div>
        </div>
    </div>
@endsection

