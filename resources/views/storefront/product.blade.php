@extends('layouts.storefront')

@section('title', $product->seoMeta?->meta_title ?: $product->name)
@section('meta_description', $product->seoMeta?->meta_description ?: Str::limit(strip_tags((string) ($product->short_description ?: $product->description)), 155))
@section('canonical', $product->seoMeta?->canonical_url ?: route('product.show', $product->slug))

@section('content')
    @php
        $breadcrumbs = [['label' => 'Home', 'url' => route('home')]];
        if ($product->category) {
            if ($product->category->parent) {
                $breadcrumbs[] = ['label' => $product->category->parent->name, 'url' => route('shop.category', $product->category->parent->slug)];
            }
            $breadcrumbs[] = ['label' => $product->category->name, 'url' => route('shop.category', $product->category->slug)];
        }
        $breadcrumbs[] = ['label' => $product->name, 'url' => null];
        $summary = $product->priceSummary();
        $isWishlisted = in_array($product->id, $wishlistProductIds, true);
    @endphp

    <div class="mx-auto max-w-[1360px] px-4 py-8 sm:px-6 lg:px-8 lg:py-10">
        <x-storefront.breadcrumb :items="$breadcrumbs" />

        <div
            x-data="{
                activeImage: '{{ $product->images->first()?->url('detail') ?? '' }}',
                isVariable: @js($product->isVariable()),
                variants: @js($variantsJson),
                groups: @js($variationGroups),
                selectedAttrs: {},
                selectedVariantId: null,
                quantity: 1,
                selectAttr(attrId, valId) {
                    this.selectedAttrs[attrId] = valId;
                    this.resolveVariant();
                },
                resolveVariant() {
                    const selectedIds = Object.values(this.selectedAttrs);
                    if (selectedIds.length < this.groups.length) {
                        this.selectedVariantId = null;
                        return;
                    }
                    const match = this.variants.find(v =>
                        selectedIds.every(id => v.attribute_value_ids.includes(id))
                    );
                    this.selectedVariantId = match ? match.id : null;
                },
                get activeVariant() {
                    return this.variants.find(v => v.id === this.selectedVariantId) || null;
                },
                get allOptionsSelected() {
                    return this.groups.length > 0 && Object.keys(this.selectedAttrs).length >= this.groups.length;
                },
                get displayPrice() {
                    return this.activeVariant ? this.activeVariant.effective_price : {{ $summary['price'] }};
                },
                get displayCompareAt() {
                    if (this.activeVariant) {
                        return this.activeVariant.regular_price > this.activeVariant.effective_price ? this.activeVariant.regular_price : null;
                    }
                    return {{ $summary['compare_at'] ?? 'null' }};
                },
                get displayDiscount() {
                    const compare = this.displayCompareAt;
                    return compare ? Math.round(((compare - this.displayPrice) / compare) * 100) : 0;
                },
                get displaySku() {
                    return this.activeVariant ? this.activeVariant.sku : '{{ $product->sku }}';
                },
                get canPurchase() {
                    if (this.isVariable) {
                        return this.activeVariant !== null && this.activeVariant.in_stock;
                    }
                    return {{ $product->isOutOfStock() ? 'false' : 'true' }};
                },
                async addToBag() {
                    if (!this.canPurchase) {
                        $store.toast.push('Please select an available variant.', 'error');
                        return;
                    }
                    await $store.cart.add({{ $product->id }}, this.quantity, this.isVariable ? this.selectedVariantId : null);
                }
            }"
            class="mt-4 grid grid-cols-1 gap-8 lg:grid-cols-12 lg:gap-12"
        >
            {{-- Left: Image Gallery --}}
            <div class="lg:col-span-7">
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-5">
                    @if ($product->images->count() > 1)
                        <div class="order-2 flex gap-2.5 overflow-x-auto pb-1 sm:order-1 sm:flex-col sm:pb-0">
                            @foreach ($product->images as $img)
                                @php $imgDetailUrl = $img->url('detail'); @endphp
                                <button
                                    type="button"
                                    @click="activeImage = '{{ $imgDetailUrl }}'"
                                    :class="activeImage === '{{ $imgDetailUrl }}' ? 'border-brand ring-2 ring-brand/20' : 'border-slate-200 opacity-75 hover:opacity-100 hover:border-slate-400'"
                                    class="h-20 w-16 shrink-0 overflow-hidden rounded-xl border bg-surface-subtle transition sm:h-24 sm:w-full"
                                >
                                    <img src="{{ $img->url('thumb') }}" alt="{{ $img->alt_text ?: $product->name }}" class="h-full w-full object-cover">
                                </button>
                            @endforeach
                        </div>
                    @endif

                    <div class="{{ $product->images->count() > 1 ? 'sm:col-span-4' : 'sm:col-span-5' }} group relative order-1 aspect-[4/5] overflow-hidden rounded-2xl border border-slate-200/80 bg-surface-subtle shadow-xs sm:order-2">
                        <span
                            x-show="displayDiscount > 0"
                            x-cloak
                            class="absolute left-4 top-4 z-10 rounded-full bg-rose-600 px-3 py-1 text-xs font-bold text-white shadow-sm"
                            x-text="`-${displayDiscount}% OFF`"
                        ></span>

                        @if ($product->images->isNotEmpty())
                            <img :src="activeImage" alt="{{ $product->images->first()->alt_text ?: $product->name }}" fetchpriority="high" class="h-full w-full object-cover transition duration-700 group-hover:scale-[1.03]">
                        @else
                            <div class="flex h-full items-center justify-center text-sm text-slate-400">No Product Image</div>
                        @endif
                    </div>
                </div>
            </div>

            {{-- Right: Sticky Buy Box --}}
            <div class="lg:col-span-5">
                <div class="rounded-2xl border border-slate-200/80 bg-white p-6 shadow-xs sm:p-7 lg:sticky lg:top-24">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        @if ($product->brand)
                            <a href="{{ route('shop.brand', $product->brand->slug) }}" class="inline-flex items-center rounded-full bg-brand-soft px-3 py-1 text-[11px] font-bold uppercase tracking-wider text-brand transition hover:bg-brand hover:text-white">
                                {{ $product->brand->name }}
                            </a>
                        @endif

                        @if ($product->reviews_count > 0)
                            <a href="#reviews" class="inline-flex items-center gap-1 text-xs font-semibold text-slate-600 hover:text-brand">
                                <i data-lucide="star" class="h-3.5 w-3.5 fill-amber-400 text-amber-400"></i>
                                <span>{{ number_format((float) $product->avg_rating, 1) }}</span>
                                <span class="text-slate-400">({{ $product->reviews_count }} {{ Str::plural('review', $product->reviews_count) }})</span>
                            </a>
                        @endif
                    </div>

                    <h1 class="mt-3 font-display text-2xl font-extrabold tracking-tight text-ink sm:text-3xl">{{ $product->name }}</h1>
                    <p class="mt-1 font-mono text-[11px] text-slate-400">SKU: <span x-text="displaySku"></span></p>

                    <div class="mt-4 flex flex-wrap items-baseline gap-3 border-b border-slate-100 pb-5 tabular-nums">
                        <span class="text-3xl font-extrabold text-ink" x-text="$store.cart.formatMoney(displayPrice)"></span>
                        <span x-show="displayCompareAt" x-cloak class="text-base text-slate-400 line-through" x-text="$store.cart.formatMoney(displayCompareAt)">{{ $summary['compare_at'] !== null ? \App\Support\Money::catalog($summary['compare_at']) : '' }}</span>
                        <span x-show="displayDiscount > 0" x-cloak class="rounded-full bg-rose-50 px-2.5 py-0.5 text-xs font-bold text-rose-600" x-text="'Save ' + displayDiscount + '%'">{{ $summary['discount_percent'] > 0 ? 'Save '.$summary['discount_percent'].'%' : '' }}</span>
                    </div>

                    @if ($product->short_description)
                        <p class="mt-4 text-sm leading-relaxed text-slate-600">{{ $product->short_description }}</p>
                    @endif

                    {{-- Variable Product Selectors --}}
                    <div x-show="isVariable" class="mt-6 space-y-5">
                        <template x-for="group in groups" :key="group.id">
                            <div>
                                <p class="text-xs font-bold uppercase tracking-wider text-slate-700" x-text="group.name"></p>
                                <div class="mt-2.5 flex flex-wrap gap-2">
                                    <template x-for="val in group.values" :key="val.id">
                                        <button
                                            type="button"
                                            @click="selectAttr(group.id, val.id)"
                                            :class="selectedAttrs[group.id] === val.id ? 'border-brand bg-brand text-white shadow-xs' : 'border-slate-200 bg-white text-slate-800 hover:border-brand hover:text-brand'"
                                            class="inline-flex items-center gap-2 rounded-xl border px-3.5 py-2 text-xs font-semibold transition"
                                        >
                                            <span x-show="val.color_hex" class="h-3.5 w-3.5 rounded-full border border-black/20 shadow-2xs" :style="`background:${val.color_hex}`"></span>
                                            <span x-text="val.value"></span>
                                        </button>
                                    </template>
                                </div>
                            </div>
                        </template>

                        {{-- Fallback Direct Variant List if attributes weren't linked --}}
                        <template x-if="groups.length === 0 && variants.length > 0">
                            <div>
                                <label class="block text-xs font-bold uppercase tracking-wider text-slate-700">Select Option</label>
                                <select x-model.number="selectedVariantId" class="mt-2 w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm">
                                    <option value="">Choose an option...</option>
                                    <template x-for="v in variants" :key="v.id">
                                        <option :value="v.id" :disabled="!v.in_stock" x-text="`${v.name} — ${v.in_stock ? 'In Stock (' + v.stock_quantity + ')' : 'Out of Stock'}`"></option>
                                    </template>
                                </select>
                            </div>
                        </template>

                        <div class="text-xs">
                            <template x-if="activeVariant && activeVariant.in_stock">
                                <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-3 py-1 font-semibold text-emerald-700">
                                    <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                                    <span x-text="`In stock (${activeVariant.stock_quantity} available)`"></span>
                                </span>
                            </template>
                            <template x-if="(activeVariant && !activeVariant.in_stock) || (!activeVariant && allOptionsSelected)">
                                <span class="inline-flex items-center gap-1.5 rounded-full bg-rose-50 px-3 py-1 font-semibold text-rose-600">
                                    Out of Stock
                                </span>
                            </template>
                            <template x-if="!activeVariant && !allOptionsSelected">
                                <span class="text-slate-500">Select all options above to check availability.</span>
                            </template>
                        </div>
                    </div>

                    {{-- Simple Product Availability --}}
                    <div x-show="!isVariable" class="mt-5 text-xs">
                        @if ($product->isOutOfStock())
                            <span class="inline-flex items-center gap-1.5 rounded-full bg-rose-50 px-3 py-1 font-semibold text-rose-600">Out of Stock</span>
                        @else
                            <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-3 py-1 font-semibold text-emerald-700">
                                <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                                In stock ({{ $product->stock_quantity }} available)
                            </span>
                        @endif
                    </div>

                    {{-- Quantity + Add to Bag + Wishlist --}}
                    <div class="mt-6 flex items-center gap-3">
                        <div class="inline-flex h-12 items-center rounded-xl border border-slate-200 bg-surface-subtle">
                            <button type="button" @click="quantity = Math.max(1, quantity - 1)" class="px-3.5 py-2 text-sm font-semibold text-slate-700 hover:text-brand" aria-label="Decrease quantity">−</button>
                            <input type="number" min="1" max="99" x-model.number="quantity" class="w-11 border-0 bg-transparent text-center text-sm font-bold tabular-nums text-ink focus:outline-none">
                            <button type="button" @click="quantity = Math.min(99, quantity + 1)" class="px-3.5 py-2 text-sm font-semibold text-slate-700 hover:text-brand" aria-label="Increase quantity">+</button>
                        </div>

                        <button
                            type="button"
                            @click="addToBag()"
                            :disabled="!canPurchase || $store.cart.loading"
                            class="inline-flex h-12 flex-1 items-center justify-center gap-2 rounded-xl bg-brand px-5 text-sm font-bold text-white shadow-sm transition hover:bg-brand-dark disabled:cursor-not-allowed disabled:bg-slate-200 disabled:text-slate-400"
                        >
                            <i data-lucide="shopping-bag" class="h-4 w-4"></i>
                            <span x-text="canPurchase ? 'Add to Bag' : (isVariable ? (allOptionsSelected ? 'Out of Stock' : 'Select Available Option') : 'Out of Stock')"></span>
                        </button>

                        @auth('web')
                            <form method="POST" action="{{ route('wishlist.toggle') }}">
                                @csrf
                                <input type="hidden" name="product_id" value="{{ $product->id }}">
                                <button type="submit" class="flex h-12 w-12 items-center justify-center rounded-xl border border-slate-200 transition hover:border-brand hover:text-brand" aria-label="Toggle wishlist">
                                    <i data-lucide="heart" class="h-5 w-5 {{ $isWishlisted ? 'fill-red-600 text-red-600' : '' }}"></i>
                                </button>
                            </form>
                        @endauth
                    </div>

                    {{-- Trust & Delivery Highlights --}}
                    <div class="mt-6 grid grid-cols-1 gap-2.5 border-t border-slate-100 pt-5 sm:grid-cols-2">
                        <div class="flex items-start gap-2.5 rounded-xl bg-surface-subtle p-3">
                            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-brand-soft text-brand">
                                <i data-lucide="truck" class="h-4 w-4"></i>
                            </span>
                            <div class="text-[11px] leading-snug">
                                <p class="font-bold text-ink">Fast Delivery</p>
                                <p class="text-slate-500">Dhaka ৳{{ $storeSettings['shipping.inside_dhaka_fee'] ?? 70 }} · Outside ৳{{ $storeSettings['shipping.outside_dhaka_fee'] ?? 130 }}</p>
                            </div>
                        </div>
                        <div class="flex items-start gap-2.5 rounded-xl bg-surface-subtle p-3">
                            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-brand-soft text-brand">
                                <i data-lucide="banknote" class="h-4 w-4"></i>
                            </span>
                            <div class="text-[11px] leading-snug">
                                <p class="font-bold text-ink">Cash on Delivery</p>
                                <p class="text-slate-500">Pay when you receive</p>
                            </div>
                        </div>
                        <div class="flex items-start gap-2.5 rounded-xl bg-surface-subtle p-3">
                            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-brand-soft text-brand">
                                <i data-lucide="badge-check" class="h-4 w-4"></i>
                            </span>
                            <div class="text-[11px] leading-snug">
                                <p class="font-bold text-ink">100% Authentic</p>
                                <p class="text-slate-500">Quality checked apparel</p>
                            </div>
                        </div>
                        <div class="flex items-start gap-2.5 rounded-xl bg-surface-subtle p-3">
                            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-brand-soft text-brand">
                                <i data-lucide="refresh-ccw" class="h-4 w-4"></i>
                            </span>
                            <div class="text-[11px] leading-snug">
                                <p class="font-bold text-ink">Easy Exchange</p>
                                <p class="text-slate-500">Hassle-free returns</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Full Description, Specifications & Reviews --}}
        <section class="mt-14 grid grid-cols-1 gap-8 border-t border-slate-200 pt-10 lg:grid-cols-3">
            <div class="space-y-8 lg:col-span-2">
                <div class="rounded-2xl border border-slate-200/80 bg-white p-6 sm:p-7">
                    <h2 class="font-display text-lg font-bold text-ink">Product Description</h2>
                    <div class="mt-3 whitespace-pre-line text-sm leading-relaxed text-slate-600">
                        {{ $product->description ?: 'Crafted with attention to everyday comfort and lasting form.' }}
                    </div>
                </div>

                @if ($product->attributeValues->isNotEmpty())
                    <div class="rounded-2xl border border-slate-200/80 bg-white p-6 sm:p-7">
                        <h2 class="font-display text-lg font-bold text-ink">Specifications</h2>
                        <dl class="mt-4 divide-y divide-slate-100 text-sm">
                            @foreach ($product->attributeValues->groupBy(fn ($v) => $v->attribute?->name ?? 'Attribute') as $attrName => $vals)
                                <div class="flex items-center justify-between gap-4 py-3">
                                    <dt class="text-slate-500">{{ $attrName }}</dt>
                                    <dd class="font-semibold text-ink">{{ $vals->pluck('value')->join(', ') }}</dd>
                                </div>
                            @endforeach
                        </dl>
                    </div>
                @endif
            </div>

            <div id="reviews" class="rounded-2xl border border-slate-200/80 bg-white p-6 sm:p-7">
                <h2 class="font-display text-lg font-bold text-ink">Customer Reviews</h2>
                @if ($product->reviews_count > 0)
                    <div class="mt-3 flex items-center gap-3 rounded-xl bg-surface-subtle p-3.5">
                        <span class="text-2xl font-extrabold text-ink">{{ number_format((float) $product->avg_rating, 1) }}</span>
                        <div>
                            <div class="text-sm text-amber-500">{{ str_repeat('★', (int) round((float) $product->avg_rating)) }}{{ str_repeat('☆', 5 - (int) round((float) $product->avg_rating)) }}</div>
                            <p class="text-xs text-slate-500">Based on {{ $product->reviews_count }} {{ Str::plural('review', $product->reviews_count) }}</p>
                        </div>
                    </div>
                @else
                    <p class="mt-2 text-sm text-slate-500">No reviews yet.</p>
                @endif

                @if (session('review_status'))
                    <p class="mt-3 rounded-xl bg-emerald-50 px-3.5 py-2.5 text-xs font-medium text-emerald-800">{{ session('review_status') }}</p>
                @endif
                @error('review')
                    <p class="mt-3 rounded-xl bg-rose-50 px-3.5 py-2.5 text-xs font-medium text-rose-700">{{ $message }}</p>
                @enderror

                <ul class="mt-4 space-y-4">
                    @foreach ($reviews as $review)
                        <li class="border-t border-slate-100 pt-4 text-sm">
                            <p class="text-amber-500">{{ str_repeat('★', $review->rating) }}{{ str_repeat('☆', 5 - $review->rating) }}</p>
                            @if ($review->title)<p class="mt-1 font-semibold text-ink">{{ $review->title }}</p>@endif
                            <p class="mt-1 whitespace-pre-line text-slate-600">{{ $review->body }}</p>
                            <p class="mt-1.5 text-xs text-slate-400">{{ \Illuminate\Support\Str::before($review->user?->name ?? 'Customer', ' ') }} · Verified purchase · {{ $review->created_at?->format('M d, Y') }}</p>
                        </li>
                    @endforeach
                </ul>

                @if ($canReview)
                    <form method="POST" action="{{ route('product.reviews.store', $product->slug) }}" class="mt-6 space-y-3 border-t border-slate-100 pt-5">
                        @csrf
                        <p class="text-sm font-bold text-ink">Write a review</p>
                        <select name="rating" required class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
                            <option value="">Rating…</option>
                            @for ($i = 5; $i >= 1; $i--)
                                <option value="{{ $i }}" @selected((int) old('rating') === $i)>{{ str_repeat('★', $i) }} ({{ $i }})</option>
                            @endfor
                        </select>
                        <input type="text" name="title" value="{{ old('title') }}" maxlength="120" placeholder="Headline (optional)" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
                        <textarea name="body" rows="3" required minlength="10" maxlength="2000" placeholder="How was the fit and quality?" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">{{ old('body') }}</textarea>
                        @foreach (['rating', 'body'] as $field)
                            @error($field)<p class="text-xs text-rose-600">{{ $message }}</p>@enderror
                        @endforeach
                        <button type="submit" class="rounded-xl bg-brand px-4 py-2 text-xs font-bold text-white hover:bg-brand-dark">Submit review</button>
                    </form>
                @elseif (auth('web')->check())
                    <p class="mt-4 text-xs text-slate-500">Reviews are open to customers who received this product.</p>
                @endif
            </div>
        </section>

        {{-- Related Products --}}
        @if ($relatedProducts->isNotEmpty())
            <section class="mt-16 border-t border-slate-200 pt-12">
                <h2 class="font-display text-xl font-bold tracking-tight text-ink">You May Also Like</h2>
                <div class="mt-7 grid grid-cols-2 gap-x-4 gap-y-8 sm:grid-cols-4">
                    @foreach ($relatedProducts as $related)
                        <x-storefront.product-card :product="$related" :wishlist-ids="$wishlistProductIds" />
                    @endforeach
                </div>
            </section>
        @endif
    </div>
@endsection
