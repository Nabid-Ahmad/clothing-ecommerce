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

    <div class="mx-auto max-w-[1360px] px-4 py-10 sm:px-6 lg:px-8">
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
            class="grid grid-cols-1 gap-10 lg:grid-cols-12"
        >
            {{-- Left: Image Gallery --}}
            <div class="lg:col-span-7">
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-5">
                    @if ($product->images->count() > 1)
                        <div class="order-2 flex gap-2.5 overflow-x-auto sm:order-1 sm:flex-col">
                            @foreach ($product->images as $img)
                                <button
                                    type="button"
                                    @click="activeImage = '{{ $img->url('detail') }}'"
                                    class="h-20 w-16 shrink-0 overflow-hidden rounded-lg border border-zinc-200 bg-surface-subtle focus:border-zinc-950"
                                >
                                    <img src="{{ $img->url('thumb') }}" alt="{{ $img->alt_text ?: $product->name }}" class="h-full w-full object-cover">
                                </button>
                            @endforeach
                        </div>
                    @endif

                    <div class="{{ $product->images->count() > 1 ? 'sm:col-span-4' : 'sm:col-span-5' }} order-1 aspect-[4/5] overflow-hidden rounded-2xl bg-surface-subtle sm:order-2">
                        @if ($product->images->isNotEmpty())
                            <img :src="activeImage" alt="{{ $product->images->first()->alt_text ?: $product->name }}" fetchpriority="high" class="h-full w-full object-cover">
                        @else
                            <div class="flex h-full items-center justify-center text-sm text-zinc-400">No Product Image</div>
                        @endif
                    </div>
                </div>
            </div>

            {{-- Right: Sticky Buy Box --}}
            <div class="lg:col-span-5">
                <div class="lg:sticky lg:top-24">
                    @if ($product->brand)
                        <a href="{{ route('shop.brand', $product->brand->slug) }}" class="text-xs font-semibold uppercase tracking-widest text-zinc-500 hover:text-zinc-950">
                            {{ $product->brand->name }}
                        </a>
                    @endif

                    <h1 class="mt-2 text-2xl font-semibold tracking-tight text-zinc-950 sm:text-3xl">{{ $product->name }}</h1>
                    <p class="mt-1 font-mono text-xs text-zinc-500">SKU: <span x-text="displaySku"></span></p>

                    <div class="mt-4 flex items-baseline gap-3 tabular-nums">
                        <span class="text-2xl font-semibold text-zinc-950" x-text="$store.cart.formatMoney(displayPrice)"></span>
                        <span x-show="displayCompareAt" x-cloak class="text-base text-zinc-400 line-through" x-text="$store.cart.formatMoney(displayCompareAt)">{{ $summary['compare_at'] !== null ? \App\Support\Money::catalog($summary['compare_at']) : '' }}</span>
                        <span x-show="displayDiscount > 0" x-cloak class="rounded-full bg-red-50 px-2.5 py-0.5 text-xs font-semibold text-red-700" x-text="'Save ' + displayDiscount + '%'">{{ $summary['discount_percent'] > 0 ? 'Save '.$summary['discount_percent'].'%' : '' }}</span>
                    </div>

                    @if ($product->short_description)
                        <p class="mt-4 text-sm leading-relaxed text-zinc-600">{{ $product->short_description }}</p>
                    @endif

                    {{-- Variable Product Selectors --}}
                    <div x-show="isVariable" class="mt-6 space-y-5 border-t border-zinc-200 pt-6">
                        <template x-for="group in groups" :key="group.id">
                            <div>
                                <p class="text-xs font-semibold uppercase tracking-wider text-zinc-700" x-text="group.name"></p>
                                <div class="mt-2.5 flex flex-wrap gap-2">
                                    <template x-for="val in group.values" :key="val.id">
                                        <button
                                            type="button"
                                            @click="selectAttr(group.id, val.id)"
                                            :class="selectedAttrs[group.id] === val.id ? 'border-zinc-950 bg-zinc-950 text-white' : 'border-zinc-300 bg-white text-zinc-800 hover:border-zinc-950'"
                                            class="inline-flex items-center gap-2 rounded-lg border px-3.5 py-2 text-xs font-medium transition"
                                        >
                                            <span x-show="val.color_hex" class="h-3 w-3 rounded-full border border-black/20" :style="`background:${val.color_hex}`"></span>
                                            <span x-text="val.value"></span>
                                        </button>
                                    </template>
                                </div>
                            </div>
                        </template>

                        {{-- Fallback Direct Variant List if attributes weren't linked --}}
                        <template x-if="groups.length === 0 && variants.length > 0">
                            <div>
                                <label class="block text-xs font-semibold uppercase tracking-wider text-zinc-700">Select Option</label>
                                <select x-model.number="selectedVariantId" class="mt-2 w-full rounded-lg border border-zinc-300 px-3 py-2 text-sm">
                                    <option value="">Choose an option...</option>
                                    <template x-for="v in variants" :key="v.id">
                                        <option :value="v.id" :disabled="!v.in_stock" x-text="`${v.name} — ${v.in_stock ? 'In Stock (' + v.stock_quantity + ')' : 'Out of Stock'}`"></option>
                                    </template>
                                </select>
                            </div>
                        </template>

                        <div class="text-xs">
                            <template x-if="activeVariant && activeVariant.in_stock">
                                <span class="font-medium text-emerald-700" x-text="`In stock (${activeVariant.stock_quantity} available)`"></span>
                            </template>
                            <template x-if="activeVariant && !activeVariant.in_stock">
                                <span class="font-medium text-rose-600">Selected combination is out of stock.</span>
                            </template>
                            <template x-if="!activeVariant">
                                <span class="text-zinc-500">Select all options above to check availability.</span>
                            </template>
                        </div>
                    </div>

                    {{-- Simple Product Availability --}}
                    <div x-show="!isVariable" class="mt-5 text-xs">
                        @if ($product->isOutOfStock())
                            <span class="font-semibold text-rose-600">Currently out of stock</span>
                        @else
                            <span class="font-semibold text-emerald-700">In stock ({{ $product->stock_quantity }} available)</span>
                        @endif
                    </div>

                    {{-- Quantity + Add to Cart + Wishlist --}}
                    <div class="mt-6 flex items-center gap-3">
                        <div class="inline-flex items-center rounded-lg border border-zinc-300">
                            <button type="button" @click="quantity = Math.max(1, quantity - 1)" class="px-3.5 py-3 text-sm text-zinc-700 hover:bg-zinc-50" aria-label="Decrease quantity">−</button>
                            <input type="number" min="1" max="99" x-model.number="quantity" class="w-12 border-0 text-center text-sm font-medium tabular-nums focus:outline-none">
                            <button type="button" @click="quantity = Math.min(99, quantity + 1)" class="px-3.5 py-3 text-sm text-zinc-700 hover:bg-zinc-50" aria-label="Increase quantity">+</button>
                        </div>

                        <button
                            type="button"
                            @click="addToBag()"
                            :disabled="!canPurchase || $store.cart.loading"
                            class="flex-1 rounded-lg bg-zinc-950 py-3.5 text-sm font-semibold text-white transition hover:bg-zinc-800 disabled:cursor-not-allowed disabled:bg-zinc-300"
                        >
                            <span x-text="canPurchase ? 'Add to Bag' : (isVariable ? 'Select Available Option' : 'Out of Stock')"></span>
                        </button>

                        @auth('web')
                            <form method="POST" action="{{ route('wishlist.toggle') }}">
                                @csrf
                                <input type="hidden" name="product_id" value="{{ $product->id }}">
                                <button type="submit" class="flex h-12 w-12 items-center justify-center rounded-lg border border-zinc-300 hover:border-zinc-950" aria-label="Toggle wishlist">
                                    <i data-lucide="heart" class="h-5 w-5 {{ $isWishlisted ? 'fill-red-600 text-red-600' : '' }}"></i>
                                </button>
                            </form>
                        @endauth
                    </div>

                    {{-- Specifications & Delivery --}}
                    @if ($product->attributeValues->isNotEmpty())
                        <div class="mt-8 border-t border-zinc-200 pt-6">
                            <h2 class="text-xs font-semibold uppercase tracking-wider text-zinc-950">Specifications</h2>
                            <dl class="mt-3 divide-y divide-zinc-100 text-sm">
                                @foreach ($product->attributeValues->groupBy(fn ($v) => $v->attribute?->name ?? 'Attribute') as $attrName => $vals)
                                    <div class="flex justify-between py-2">
                                        <dt class="text-zinc-500">{{ $attrName }}</dt>
                                        <dd class="font-medium text-zinc-900">{{ $vals->pluck('value')->join(', ') }}</dd>
                                    </div>
                                @endforeach
                            </dl>
                        </div>
                    @endif

                    <div class="mt-6 rounded-xl bg-surface-subtle p-4 text-xs leading-relaxed text-zinc-600">
                        <p><strong class="text-zinc-900">Delivery in Bangladesh:</strong> Inside Dhaka ৳{{ $storeSettings['shipping.inside_dhaka_fee'] ?? 70 }} (1–2 days) · Outside Dhaka ৳{{ $storeSettings['shipping.outside_dhaka_fee'] ?? 130 }} (2–4 days).</p>
                    </div>
                </div>
            </div>
        </div>

        {{-- Full Description & Reviews Foundation --}}
        <section class="mt-16 grid grid-cols-1 gap-10 border-t border-zinc-200 pt-12 lg:grid-cols-3">
            <div class="lg:col-span-2">
                <h2 class="text-lg font-semibold text-zinc-950">Product Description</h2>
                <div class="mt-4 prose prose-sm max-w-none text-zinc-600 leading-relaxed whitespace-pre-line">
                    {{ $product->description ?: 'Crafted with attention to everyday comfort and lasting form.' }}
                </div>
            </div>
            <div id="reviews" class="rounded-2xl border border-zinc-200 p-6">
                <h2 class="text-base font-semibold text-zinc-950">Customer Reviews</h2>
                @if ($product->reviews_count > 0)
                    <p class="mt-2 flex items-center gap-2 text-sm text-zinc-600">
                        <span class="text-lg font-semibold text-zinc-950">{{ number_format((float) $product->avg_rating, 1) }}</span>
                        <span class="text-amber-500">{{ str_repeat('★', (int) round((float) $product->avg_rating)) }}{{ str_repeat('☆', 5 - (int) round((float) $product->avg_rating)) }}</span>
                        <span class="text-xs text-zinc-500">({{ $product->reviews_count }})</span>
                    </p>
                @else
                    <p class="mt-2 text-sm text-zinc-500">No reviews yet.</p>
                @endif

                @if (session('review_status'))
                    <p class="mt-3 rounded-lg bg-emerald-50 px-3 py-2 text-xs text-emerald-800">{{ session('review_status') }}</p>
                @endif
                @error('review')
                    <p class="mt-3 rounded-lg bg-rose-50 px-3 py-2 text-xs text-rose-700">{{ $message }}</p>
                @enderror

                <ul class="mt-4 space-y-4">
                    @foreach ($reviews as $review)
                        <li class="border-t border-zinc-100 pt-4 text-sm">
                            <p class="text-amber-500">{{ str_repeat('★', $review->rating) }}{{ str_repeat('☆', 5 - $review->rating) }}</p>
                            @if ($review->title)<p class="mt-1 font-semibold text-zinc-900">{{ $review->title }}</p>@endif
                            <p class="mt-1 whitespace-pre-line text-zinc-600">{{ $review->body }}</p>
                            <p class="mt-1 text-xs text-zinc-400">{{ \Illuminate\Support\Str::before($review->user?->name ?? 'Customer', ' ') }} · Verified purchase · {{ $review->created_at?->format('M d, Y') }}</p>
                        </li>
                    @endforeach
                </ul>

                @if ($canReview)
                    <form method="POST" action="{{ route('product.reviews.store', $product->slug) }}" class="mt-6 space-y-3 border-t border-zinc-100 pt-4">
                        @csrf
                        <p class="text-sm font-semibold text-zinc-950">Write a review</p>
                        <select name="rating" required class="w-full rounded-lg border border-zinc-300 px-3 py-2 text-sm">
                            <option value="">Rating…</option>
                            @for ($i = 5; $i >= 1; $i--)
                                <option value="{{ $i }}" @selected((int) old('rating') === $i)>{{ str_repeat('★', $i) }} ({{ $i }})</option>
                            @endfor
                        </select>
                        <input type="text" name="title" value="{{ old('title') }}" maxlength="120" placeholder="Headline (optional)" class="w-full rounded-lg border border-zinc-300 px-3 py-2 text-sm">
                        <textarea name="body" rows="3" required minlength="10" maxlength="2000" placeholder="How was the fit and quality?" class="w-full rounded-lg border border-zinc-300 px-3 py-2 text-sm">{{ old('body') }}</textarea>
                        @foreach (['rating', 'body'] as $field)
                            @error($field)<p class="text-xs text-rose-600">{{ $message }}</p>@enderror
                        @endforeach
                        <button type="submit" class="rounded-lg bg-zinc-950 px-4 py-2 text-xs font-semibold text-white">Submit review</button>
                    </form>
                @elseif (auth('web')->check())
                    <p class="mt-4 text-xs text-zinc-500">Reviews are open to customers who received this product.</p>
                @endif
            </div>
        </section>

        {{-- Related Products --}}
        @if ($relatedProducts->isNotEmpty())
            <section class="mt-16 border-t border-zinc-200 pt-12">
                <h2 class="text-xl font-semibold tracking-tight text-zinc-950">You May Also Like</h2>
                <div class="mt-7 grid grid-cols-2 gap-x-4 gap-y-8 sm:grid-cols-4">
                    @foreach ($relatedProducts as $related)
                        <x-storefront.product-card :product="$related" :wishlist-ids="$wishlistProductIds" />
                    @endforeach
                </div>
            </section>
        @endif
    </div>
@endsection

