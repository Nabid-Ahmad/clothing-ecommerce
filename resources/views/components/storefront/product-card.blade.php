@props([
    'product',
    'wishlistIds' => [],
    'badge' => null,
])

@php
    $primaryImage = $product->images->firstWhere('is_primary', true) ?? $product->images->first();
    $hoverImage = $product->images->skip(1)->first();
    $priceSummary = $product->priceSummary();
    $discount = $priceSummary['discount_percent'];
    $isWishlisted = in_array($product->id, $wishlistIds, true);
    $quickViewPayload = [
        'id' => $product->id,
        'name' => $product->name,
        'url' => route('product.show', $product->slug),
        'brand' => $product->brand?->name,
        'category' => $product->category?->name,
        'sku' => $product->sku,
        'short_description' => $product->short_description,
        'price' => $priceSummary['price'],
        'regular_price' => $priceSummary['compare_at'] ?? $priceSummary['price'],
        'discount' => $discount,
        'image' => $primaryImage?->url('card'),
        'is_simple' => $product->isSimple(),
        'in_stock' => ! $product->isOutOfStock(),
        'stock_quantity' => $product->stock_quantity,
    ];
@endphp

<article data-reveal class="group flex flex-col overflow-hidden rounded-2xl border border-zinc-200/80 bg-white transition-all duration-300 ease-out hover:-translate-y-1 hover:border-brand/30 hover:shadow-[0_12px_30px_-12px_rgba(22,78,54,0.35)]">
    {{-- Full-bleed image with overlaid badges and actions --}}
    <div class="relative">
        <a href="{{ route('product.show', $product->slug) }}" class="relative block aspect-[4/5] overflow-hidden bg-[#F5F6F8]">
            @if ($primaryImage)
                <img
                    src="{{ $primaryImage->url('card') }}"
                    alt="{{ $primaryImage->alt_text ?: $product->name }}"
                    width="{{ $primaryImage->width ?? 600 }}"
                    height="{{ $primaryImage->height ?? 750 }}"
                    loading="lazy"
                    class="h-full w-full object-cover object-center transition-all duration-500 ease-out group-hover:scale-105 {{ $hoverImage ? 'group-hover:opacity-0' : '' }}"
                >
                @if ($hoverImage)
                    <img
                        src="{{ $hoverImage->url('card') }}"
                        alt="{{ $hoverImage->alt_text ?: $product->name }}"
                        width="{{ $hoverImage->width ?? 600 }}"
                        height="{{ $hoverImage->height ?? 750 }}"
                        loading="lazy"
                        class="absolute inset-0 h-full w-full object-cover object-center opacity-0 transition-all duration-500 ease-out group-hover:scale-105 group-hover:opacity-100"
                    >
                @endif
            @else
                <div class="flex h-full w-full items-center justify-center text-xs font-medium uppercase tracking-widest text-zinc-300">
                    {{ substr($product->name, 0, 2) }}
                </div>
            @endif
        </a>

        <div class="pointer-events-none absolute inset-x-0 top-0 flex items-start justify-between gap-1 p-2.5">
            <div class="flex flex-col items-start gap-1">
                @if ($product->isOutOfStock())
                    <span class="rounded-md bg-zinc-900 px-2 py-0.5 text-[10px] font-semibold uppercase tracking-wide text-white">Sold Out</span>
                @elseif ($discount > 0)
                    <span class="rounded-md bg-red-600 px-2 py-0.5 text-[10px] font-bold uppercase tracking-wide text-white">-{{ $discount }}%</span>
                @endif
                @if ($badge)
                    <span class="rounded-md bg-brand px-2 py-0.5 text-[10px] font-bold uppercase tracking-wide text-white">{{ $badge }}</span>
                @elseif ($product->is_featured)
                    <span class="rounded-md bg-brand px-2 py-0.5 text-[10px] font-bold uppercase tracking-wide text-white">Top Pick</span>
                @endif
            </div>

            <div class="pointer-events-auto flex flex-col items-center gap-1.5">
                @auth('web')
                    <form method="POST" action="{{ route('wishlist.toggle') }}">
                        @csrf
                        <input type="hidden" name="product_id" value="{{ $product->id }}">
                        <button
                            type="submit"
                            aria-label="{{ $isWishlisted ? 'Remove from wishlist' : 'Add to wishlist' }}"
                            class="flex h-8 w-8 items-center justify-center rounded-full bg-white/90 text-zinc-600 shadow-sm backdrop-blur transition hover:bg-white hover:text-zinc-950"
                        >
                            <i data-lucide="heart" class="h-4 w-4 {{ $isWishlisted ? 'fill-red-500 text-red-500' : '' }}"></i>
                        </button>
                    </form>
                @endauth

                <button
                    type="button"
                    @click="$store.quickView.show(@js($quickViewPayload))"
                    aria-label="Quick view {{ $product->name }}"
                    class="flex h-8 w-8 items-center justify-center rounded-full bg-white/90 text-zinc-600 shadow-sm backdrop-blur transition hover:bg-white hover:text-zinc-950 lg:translate-x-2 lg:opacity-0 lg:group-hover:translate-x-0 lg:group-hover:opacity-100 lg:focus:translate-x-0 lg:focus:opacity-100"
                >
                    <i data-lucide="eye" class="h-4 w-4"></i>
                </button>
            </div>
        </div>
    </div>

    {{-- Product meta --}}
    <div class="flex flex-1 flex-col p-3 sm:p-3.5">
        <p class="truncate text-[10px] font-medium uppercase tracking-wide text-zinc-400">
            {{ $product->brand?->name ?? $product->category?->name ?? 'Studio' }}
        </p>

        <h3 class="mt-1 text-xs font-semibold leading-snug text-zinc-900 line-clamp-2 sm:text-[13px]">
            <a href="{{ route('product.show', $product->slug) }}" class="hover:text-brand">
                {{ $product->name }}
            </a>
        </h3>

        <div class="mt-2 flex flex-wrap items-center justify-between gap-x-2 gap-y-1">
            <div class="flex flex-wrap items-baseline gap-1.5 tabular-nums">
                <span class="text-sm font-extrabold text-brand sm:text-base">@if ($priceSummary['is_range'])<span class="mr-0.5 text-[10px] font-medium text-zinc-500">From</span>@endif{{ \App\Support\Money::catalog($priceSummary['price']) }}</span>
                @if ($priceSummary['compare_at'] !== null)
                    <span class="text-[11px] text-zinc-400 line-through">{{ \App\Support\Money::catalog($priceSummary['compare_at']) }}</span>
                @endif
            </div>

            @if ($product->reviews_count > 0)
                <div class="flex items-center gap-1 text-[11px] text-zinc-500">
                    <i data-lucide="star" class="h-3 w-3 fill-amber-400 text-amber-400"></i>
                    <span class="font-semibold text-zinc-700">{{ number_format((float) $product->avg_rating, 1) }}</span>
                    <span>({{ $product->reviews_count }})</span>
                </div>
            @endif
        </div>

        {{-- Full-width action --}}
        <div class="mt-auto pt-3">
            @if ($product->isOutOfStock())
                <span class="flex h-9 w-full items-center justify-center rounded-full bg-slate-100 text-xs font-bold text-slate-400">
                    Out of Stock
                </span>
            @elseif ($product->isSimple())
                <button
                    type="button"
                    @click="$store.cart.add({{ $product->id }}, 1, null)"
                    class="flex h-9 w-full items-center justify-center gap-1.5 rounded-full bg-brand text-xs font-bold text-white transition hover:bg-brand-dark"
                >
                    <i data-lucide="shopping-bag" class="h-3.5 w-3.5"></i>
                    Add to Bag
                </button>
            @else
                <a
                    href="{{ route('product.show', $product->slug) }}"
                    class="flex h-9 w-full items-center justify-center gap-1.5 rounded-full border border-brand bg-white text-xs font-bold text-brand transition hover:bg-brand hover:text-white"
                >
                    Select Options
                    <i data-lucide="arrow-right" class="h-3.5 w-3.5"></i>
                </a>
            @endif
        </div>
    </div>
</article>
