@props([
    'title',
    'accent' => null,
    'subtitle' => null,
    'url' => null,
    'linkLabel' => 'View All',
])

<div {{ $attributes->class('mb-6 flex flex-wrap items-end justify-between gap-4') }}>
    <div class="min-w-0">
        <h2 class="text-xl font-extrabold tracking-tight text-ink sm:text-2xl">
            {{ $title }}
            @if ($accent)
                <span class="font-accent font-semibold italic text-brand">{{ $accent }}</span>
            @endif
        </h2>
        @if ($subtitle)
            <p class="mt-1 text-xs text-slate-500 sm:text-sm">{{ $subtitle }}</p>
        @endif
    </div>

    <div class="flex items-center gap-2">
        {{ $slot }}

        @if ($url)
            <a href="{{ $url }}" class="inline-flex items-center gap-1.5 rounded-full bg-brand px-4 py-2 text-xs font-bold text-white transition hover:bg-brand-dark">
                {{ $linkLabel }}
                <i data-lucide="arrow-right" class="h-3.5 w-3.5"></i>
            </a>
        @endif
    </div>
</div>
