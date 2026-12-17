@props([
    'banner',
    'priority' => false,
    'showAbout' => false,
    'aboutLabel' => 'About Us',
])

@php
    $hasText = $banner->hasOverlayText();
    $hasLink = filled($banner->link_url);
    $wrapperTag = $hasLink && ! $hasText ? 'a' : 'div';
    $altText = $banner->title ?? $banner->highlight ?? config('app.name');
@endphp

{{-- Image-only banners keep their exact proportions; banners with text use the image as a background on phones so the text has room. --}}
<{{ $wrapperTag }}
    @if ($wrapperTag === 'a') href="{{ $banner->link_url }}" @endif
    {{ $attributes->class(['relative block', 'max-sm:min-h-[280px]' => $hasText]) }}
>
    <img
        src="{{ $banner->imageUrl() }}"
        @if ($banner->imageSrcset()) srcset="{{ $banner->imageSrcset() }}" sizes="(min-width: 1320px) 1272px, 100vw" @endif
        alt="{{ $altText }}"
        width="{{ $banner->image_width ?? 1920 }}"
        height="{{ $banner->image_height ?? 520 }}"
        @if ($priority) fetchpriority="high" @else loading="lazy" @endif
        @class([
            'block h-auto w-full',
            'max-sm:absolute max-sm:inset-0 max-sm:h-full max-sm:object-cover' => $hasText,
        ])
    >

    @if ($hasText)
        <div class="absolute inset-0 bg-gradient-to-r from-black/75 via-black/35 to-transparent max-sm:bg-gradient-to-t max-sm:from-black/85 max-sm:via-black/40"></div>
        <div class="absolute inset-0 flex items-end px-6 pb-10 sm:items-center sm:px-10 sm:pb-0 lg:px-16">
            <div class="max-w-[70%] max-sm:max-w-full">
                @if ($banner->title)
                    <h2 class="text-2xl font-semibold leading-[1.12] tracking-tight text-white sm:text-2xl md:text-3xl lg:text-[44px]">{{ $banner->title }}</h2>
                @endif
                @if ($banner->highlight)
                    <p class="text-2xl font-extrabold leading-[1.12] tracking-tight text-emerald-400 sm:text-2xl md:text-3xl lg:text-[44px]">{{ $banner->highlight }}</p>
                @endif
                @if ($showAbout || ($hasLink && filled($banner->button_label)))
                    <div class="mt-4 flex flex-wrap items-center gap-3 md:mt-6">
                        @if ($showAbout)
                            <a href="{{ route('pages.about') }}" class="inline-flex items-center gap-2 rounded-full border border-white/40 bg-white/15 px-5 py-2.5 text-xs font-bold text-white shadow-lg backdrop-blur-sm transition hover:bg-white hover:text-night md:px-6 md:py-3 md:text-sm">
                                {{ $aboutLabel }}
                            </a>
                        @endif
                        @if ($hasLink && filled($banner->button_label))
                            <a href="{{ $banner->link_url }}" class="inline-flex items-center gap-2 rounded-full bg-emerald-400 px-5 py-2.5 text-xs font-bold text-night shadow-lg transition hover:brightness-110 md:px-6 md:py-3 md:text-sm">
                                {{ $banner->button_label }}
                                <i data-lucide="arrow-right" class="h-4 w-4"></i>
                            </a>
                        @endif
                    </div>
                @endif
            </div>
        </div>
    @endif
</{{ $wrapperTag }}>
