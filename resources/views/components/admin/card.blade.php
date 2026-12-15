@props([
    'title' => null,
    'description' => null,
    'padded' => true,
])

<div {{ $attributes->merge(['class' => 'rounded-xl border border-zinc-200/80 bg-white dark:border-zinc-800 dark:bg-zinc-900']) }}>
    @if ($title || isset($header))
        <div class="flex items-center justify-between border-b border-zinc-200/80 px-5 py-4 dark:border-zinc-800">
            <div>
                @if ($title)
                    <h2 class="text-sm font-semibold text-zinc-950 dark:text-white">{{ $title }}</h2>
                @endif
                @if ($description)
                    <p class="mt-0.5 text-xs text-zinc-500 dark:text-zinc-400">{{ $description }}</p>
                @endif
            </div>
            @isset($header)
                <div>{{ $header }}</div>
            @endisset
        </div>
    @endif

    <div @class(['p-5' => $padded])>
        {{ $slot }}
    </div>
</div>

