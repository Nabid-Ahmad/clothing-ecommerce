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
            <aside :class="filterDrawer ? 'block' : 'hidden lg:block'" class="lg:self-start lg:sticky lg:top-24">
                <form method="GET" action="{{ $baseAction }}" class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-[0_8px_28px_-18px_rgba(15,23,42,0.18)]">
                    @if (! empty($filters['q']))
                        <input type="hidden" name="q" value="{{ $filters['q'] }}">
                    @endif

                    {{-- Sidebar Header --}}
                    <div class="flex items-center justify-between border-b border-slate-100 bg-slate-50/70 px-5 py-4">
                        <div class="flex items-center gap-2">
                            <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-brand-soft text-brand">
                                <i data-lucide="sliders-horizontal" class="h-3.5 w-3.5"></i>
                            </span>
                            <span class="text-sm font-bold tracking-tight text-ink">Filters</span>
                        </div>
                        @if ($hasActiveFilters)
                            <a href="{{ $baseAction }}" class="text-xs font-semibold text-brand transition hover:underline">Reset</a>
                        @endif
                    </div>

                    <div class="divide-y divide-slate-100">
                        {{-- Nested Categories --}}
                        @if ($categories->isNotEmpty())
                            <div x-data="{ open: true }" class="px-5 py-4">
                                <button type="button" @click="open = !open" class="flex w-full items-center justify-between text-left">
                                    <span class="text-[11px] font-bold uppercase tracking-[0.12em] text-slate-500">Categories</span>
                                    <i data-lucide="chevron-down" class="h-4 w-4 text-slate-400 transition-transform duration-200" :class="open && 'rotate-180'"></i>
                                </button>
                                <ul x-show="open" x-collapse class="mt-3 space-y-1">
                                    @foreach ($categories as $cat)
                                        @php
                                            $isParentActive = $activeCategory?->id === $cat->id;
                                            $isChildActive = $cat->children->contains('id', $activeCategory?->id);
                                        @endphp
                                        <li x-data="{ expanded: {{ ($isParentActive || $isChildActive) ? 'true' : 'false' }} }">
                                            <div class="flex items-center gap-1">
                                                <a
                                                    href="{{ route('shop.category', $cat->slug) }}"
                                                    @class([
                                                        'flex flex-1 items-center justify-between rounded-xl px-3 py-2 text-[13px] transition',
                                                        'bg-brand font-semibold text-white shadow-xs' => $isParentActive,
                                                        'bg-brand-soft/60 font-semibold text-brand' => ! $isParentActive && $isChildActive,
                                                        'font-medium text-slate-700 hover:bg-slate-50 hover:text-brand' => ! $isParentActive && ! $isChildActive,
                                                    ])
                                                >
                                                    <span>{{ $cat->name }}</span>
                                                    @if ($isParentActive)
                                                        <span class="h-1.5 w-1.5 rounded-full bg-white/90"></span>
                                                    @endif
                                                </a>
                                                @if ($cat->children->isNotEmpty())
                                                    <button
                                                        type="button"
                                                        @click="expanded = !expanded"
                                                        class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg text-slate-400 transition hover:bg-slate-100 hover:text-slate-700"
                                                        aria-label="Toggle {{ $cat->name }} subcategories"
                                                    >
                                                        <i data-lucide="chevron-down" class="h-3.5 w-3.5 transition-transform duration-200" :class="expanded && 'rotate-180'"></i>
                                                    </button>
                                                @endif
                                            </div>
                                            @if ($cat->children->isNotEmpty())
                                                <ul x-show="expanded" x-collapse class="ml-3.5 mt-1 space-y-0.5 border-l-2 border-slate-100 pl-2.5">
                                                    @foreach ($cat->children as $child)
                                                        @php $childSelected = $activeCategory?->id === $child->id; @endphp
                                                        <li>
                                                            <a
                                                                href="{{ route('shop.category', $child->slug) }}"
                                                                @class([
                                                                    'block rounded-lg px-2.5 py-1.5 text-xs transition',
                                                                    'bg-brand-soft font-semibold text-brand' => $childSelected,
                                                                    'font-medium text-slate-500 hover:bg-slate-50 hover:text-ink' => ! $childSelected,
                                                                ])
                                                            >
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
                        <div x-data="{ open: true }" class="px-5 py-4">
                            <button type="button" @click="open = !open" class="flex w-full items-center justify-between text-left">
                                <span class="text-[11px] font-bold uppercase tracking-[0.12em] text-slate-500">Price Range (BDT)</span>
                                <i data-lucide="chevron-down" class="h-4 w-4 text-slate-400 transition-transform duration-200" :class="open && 'rotate-180'"></i>
                            </button>
                            <div x-show="open" x-collapse class="mt-3 grid grid-cols-2 gap-2.5">
                                <div class="flex items-center rounded-xl border border-slate-200 bg-slate-50/50 px-2.5 py-2 transition focus-within:border-brand focus-within:bg-white focus-within:ring-2 focus-within:ring-brand/15">
                                    <span class="mr-1 text-xs font-semibold text-slate-400">৳</span>
                                    <input type="number" name="min_price" min="0" value="{{ $filters['min_price'] ?? '' }}" placeholder="Min" class="w-full min-w-0 bg-transparent text-xs font-medium text-ink placeholder:text-slate-400 focus:outline-none">
                                </div>
                                <div class="flex items-center rounded-xl border border-slate-200 bg-slate-50/50 px-2.5 py-2 transition focus-within:border-brand focus-within:bg-white focus-within:ring-2 focus-within:ring-brand/15">
                                    <span class="mr-1 text-xs font-semibold text-slate-400">৳</span>
                                    <input type="number" name="max_price" min="0" value="{{ $filters['max_price'] ?? '' }}" placeholder="Max" class="w-full min-w-0 bg-transparent text-xs font-medium text-ink placeholder:text-slate-400 focus:outline-none">
                                </div>
                            </div>
                        </div>

                        {{-- Brands --}}
                        @if (! $activeBrand && $brands->isNotEmpty())
                            <div x-data="{ open: true }" class="px-5 py-4">
                                <button type="button" @click="open = !open" class="flex w-full items-center justify-between text-left">
                                    <span class="text-[11px] font-bold uppercase tracking-[0.12em] text-slate-500">Brand</span>
                                    <i data-lucide="chevron-down" class="h-4 w-4 text-slate-400 transition-transform duration-200" :class="open && 'rotate-180'"></i>
                                </button>
                                <div x-show="open" x-collapse class="mt-2.5 space-y-1">
                                    @php $selectedBrands = (array) ($filters['brand'] ?? []); @endphp
                                    @foreach ($brands as $b)
                                        <label class="flex cursor-pointer items-center gap-2.5 rounded-xl px-2.5 py-1.5 text-xs font-medium text-slate-700 transition hover:bg-slate-50 has-[:checked]:bg-brand-soft/60 has-[:checked]:font-semibold has-[:checked]:text-brand">
                                            <input type="checkbox" name="brand[]" value="{{ $b->slug }}" @checked(in_array($b->slug, $selectedBrands, true)) class="h-3.5 w-3.5 rounded border-slate-300 accent-brand">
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
                                <div x-data="{ open: true }" class="px-5 py-4">
                                    <button type="button" @click="open = !open" class="flex w-full items-center justify-between text-left">
                                        <span class="text-[11px] font-bold uppercase tracking-[0.12em] text-slate-500">{{ $attr->name }}</span>
                                        <i data-lucide="chevron-down" class="h-4 w-4 text-slate-400 transition-transform duration-200" :class="open && 'rotate-180'"></i>
                                    </button>
                                    <div x-show="open" x-collapse class="mt-3 flex flex-wrap gap-1.5">
                                        @foreach ($attr->values as $val)
                                            <label class="inline-flex cursor-pointer items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-2.5 py-1.5 text-xs font-medium text-slate-700 transition hover:border-brand/40 hover:text-brand has-[:checked]:border-brand has-[:checked]:bg-brand has-[:checked]:text-white">
                                                <input type="checkbox" name="attr[]" value="{{ $val->id }}" @checked(in_array($val->id, $selectedAttrIds, true)) class="sr-only">
                                                @if ($val->color_hex)
                                                    <span class="h-3 w-3 rounded-full ring-1 ring-black/15" style="background:{{ $val->color_hex }}"></span>
                                                @endif
                                                <span>{{ $val->value }}</span>
                                            </label>
                                        @endforeach
                                    </div>
                                </div>
                            @endif
                        @endforeach

                        {{-- Availability --}}
                        <div class="px-5 py-4">
                            <label class="flex cursor-pointer items-center justify-between rounded-xl border border-slate-200 bg-slate-50/70 px-3 py-2.5 text-xs font-semibold text-slate-700 transition hover:border-brand/40 has-[:checked]:border-brand/40 has-[:checked]:bg-brand-soft/50 has-[:checked]:text-brand">
                                <span>In Stock Only</span>
                                <input type="checkbox" name="in_stock" value="1" @checked(! empty($filters['in_stock'])) class="h-4 w-4 rounded border-slate-300 accent-brand">
                            </label>
                        </div>
                    </div>

                    {{-- Apply Action --}}
                    <div class="border-t border-slate-100 bg-slate-50/60 p-4">
                        <button type="submit" class="flex w-full items-center justify-center gap-2 rounded-xl bg-brand py-2.5 text-xs font-bold tracking-wide text-white shadow-xs transition hover:bg-brand-dark">
                            <i data-lucide="check" class="h-3.5 w-3.5"></i>
                            Apply Filters
                        </button>
                    </div>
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

