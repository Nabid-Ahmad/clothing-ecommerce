@props([
    'label',
    'value',
    'icon' => 'activity',
    'hint' => null,
])

<div class="rounded-xl border border-zinc-200/80 bg-white p-5 transition-colors dark:border-zinc-800 dark:bg-zinc-900">
    <div class="flex items-center justify-between">
        <span class="text-xs font-medium uppercase tracking-wider text-zinc-500 dark:text-zinc-400">{{ $label }}</span>
        <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-zinc-100 text-zinc-700 dark:bg-zinc-800 dark:text-zinc-300">
            <i data-lucide="{{ $icon }}" class="h-4 w-4"></i>
        </span>
    </div>
    <div class="mt-3 text-2xl font-semibold tracking-tight tabular-nums text-zinc-950 dark:text-white">
        {{ $value }}
    </div>
    @if ($hint)
        <p class="mt-1 text-xs text-zinc-500 dark:text-zinc-400">{{ $hint }}</p>
    @endif
</div>

