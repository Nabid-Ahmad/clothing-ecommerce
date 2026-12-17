@props([
    'products',
    'title',
    'accent' => null,
    'subtitle' => null,
    'url' => null,
    'linkLabel' => 'View All',
    'badge' => null,
    'wishlistIds' => [],
])

@if ($products->isNotEmpty())
    <section x-data="{ scrollBy(direction) { this.$refs.rail.scrollBy({ left: direction * this.$refs.rail.clientWidth * 0.8, behavior: 'smooth' }); } }">
        <x-storefront.section-heading :title="$title" :accent="$accent" :subtitle="$subtitle" :url="$url" :link-label="$linkLabel">
            <div class="hidden items-center gap-1.5 sm:flex">
                <button type="button" @click="scrollBy(-1)" class="flex h-9 w-9 items-center justify-center rounded-full border border-slate-200 bg-white text-slate-700 transition hover:border-brand hover:bg-brand hover:text-white" aria-label="Scroll {{ $title }} left">
                    <i data-lucide="chevron-left" class="h-4 w-4"></i>
                </button>
                <button type="button" @click="scrollBy(1)" class="flex h-9 w-9 items-center justify-center rounded-full border border-slate-200 bg-white text-slate-700 transition hover:border-brand hover:bg-brand hover:text-white" aria-label="Scroll {{ $title }} right">
                    <i data-lucide="chevron-right" class="h-4 w-4"></i>
                </button>
            </div>
        </x-storefront.section-heading>

        <div
            x-ref="rail"
            class="scroll-rail -mx-1 grid auto-cols-[calc((100%-0.75rem)/2)] grid-flow-col gap-3 overflow-x-auto px-1 pb-2 sm:auto-cols-[calc((100%-2rem)/3)] sm:gap-4 lg:auto-cols-[calc((100%-4rem)/5)]"
        >
            @foreach ($products as $product)
                <x-storefront.product-card :product="$product" :wishlist-ids="$wishlistIds" :badge="$badge" />
            @endforeach
        </div>
    </section>
@endif
