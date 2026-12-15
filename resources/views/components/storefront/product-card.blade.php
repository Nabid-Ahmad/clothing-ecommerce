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

<article data-reveal class="group flex flex-col overflow-hidden rounded-xl bg-[#F5F6F8] p-3.5 transition-all duration-300 ease-out hover:-translate-y-1.5 hover:bg-[#EFEFF2] hover:shadow-md">
    {{-- Top Row: Amber Pill Badge + Wishlist / Quick View --}}
    <div class="mb-2 flex items-center justify-between gap-1">
        <div>
            @if ($product->isOutOfStock())
                <span class="inline-block rounded-sm bg-zinc-800 px-2 py-0.5 text-[10px] font-semibold uppercase tracking-wide text-white">Sold Out</span>
            @elseif ($discount > 0)
                <span class="inline-block rounded-sm bg-amber-400 px-2 py-0.5 text-[10px] font-bold uppercase tracking-wide text-zinc-950">-{{ $discount }}%</span>
            @elseif ($badge)
                <span class="inline-block rounded-sm bg-amber-400 px-2 py-0.5 text-[10px] font-bold uppercase tracking-wide text-zinc-950">{{ $badge }}</span>
            @elseif ($product->is_featured)
                <span class="inline-block rounded-sm bg-amber-400 px-2 py-0.5 text-[10px] font-bold uppercase tracking-wide text-zinc-950">Top Pick</span>
            @else
                <span class="inline-block h-4"></span>
            @endif
        </div>

        <div class="flex items-center gap-1">
            @auth('web')
                <form method="POST" action="{{ route('wishlist.toggle') }}">
                    @csrf
                    <input type="hidden" name="product_id" value="{{ $product->id }}">
                    <button
                        type="submit"
                        aria-label="{{ $isWishlisted ? 'Remove from wishlist' : 'Add to wishlist' }}"
                        class="flex h-7 w-7 items-center justify-center rounded-full bg-white/80 text-zinc-600 transition hover:bg-white hover:text-zinc-950"
                    >
                        <i data-lucide="heart" class="h-3.5 w-3.5 {{ $isWishlisted ? 'fill-red-500 text-red-500' : '' }}"></i>
                    </button>
                </form>
            @endauth

            <button
                type="button"
                @click="$store.quickView.show(@js($quickViewPayload))"
                aria-label="Quick view {{ $product->name }}"
                class="flex h-7 w-7 items-center justify-center rounded-full bg-white/80 text-zinc-600 transition hover:bg-white hover:text-zinc-950"
            >
                <i data-lucide="eye" class="h-3.5 w-3.5"></i>
            </button>
        </div>
    </div>

    {{-- Clean Studio Image --}}
    <a href="{{ route('product.show', $product->slug) }}" class="relative block aspect-[4/5] overflow-hidden rounded-lg bg-white">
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

    {{-- Compact Product Meta --}}
    <div class="mt-3 flex flex-1 flex-col">
        <p class="truncate text-[10px] font-medium text-zinc-400">
            {{ $product->brand?->name ?? $product->category?->name ?? 'Studio' }}
        </p>

        <h3 class="mt-0.5 text-xs font-semibold leading-snug text-zinc-900 line-clamp-2 sm:text-[13px]">
            <a href="{{ route('product.show', $product->slug) }}" class="hover:underline">
                {{ $product->name }}
            </a>
        </h3>

        @if ($product->reviews_count > 0)
            <div class="mt-1.5 flex items-center gap-1 text-[11px] text-zinc-500">
                <i data-lucide="star" class="h-3 w-3 fill-amber-400 text-amber-400"></i>
                <span class="font-semibold text-zinc-700">{{ number_format((float) $product->avg_rating, 1) }}</span>
                <span>({{ $product->reviews_count }})</span>
            </div>
        @endif

        {{-- Price + Quick Add --}}
        <div class="mt-auto flex items-center justify-between gap-2 pt-3">
            <div class="flex flex-wrap items-baseline gap-1.5 tabular-nums">
                <span class="text-sm font-bold text-zinc-950">@if ($priceSummary['is_range'])<span class="mr-0.5 text-[10px] font-medium text-zinc-500">From</span>@endif{{ \App\Support\Money::catalog($priceSummary['price']) }}</span>
                @if ($priceSummary['compare_at'] !== null)
                    <span class="text-[11px] text-zinc-400 line-through">{{ \App\Support\Money::catalog($priceSummary['compare_at']) }}</span>
                @endif
            </div>

            @if (! $product->isOutOfStock())
                @if ($product->isSimple())
                    <button
                        type="button"
                        @click="$store.cart.add({{ $product->id }}, 1, null)"
                        title="Add to bag"
                        class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full border border-zinc-300 bg-white text-zinc-800 transition hover:border-zinc-950 hover:bg-zinc-950 hover:text-white"
                    >
                        <i data-lucide="plus" class="h-3.5 w-3.5"></i>
                    </button>
                @else
                    <a
                        href="{{ route('product.show', $product->slug) }}"
                        title="Select size & color"
                        class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full border border-zinc-300 bg-white text-zinc-800 transition hover:border-zinc-950 hover:bg-zinc-950 hover:text-white"
                    >
                        <i data-lucide="arrow-right" class="h-3.5 w-3.5"></i>
                    </a>
                @endif
            @endif
        </div>
    </div>
</article>
