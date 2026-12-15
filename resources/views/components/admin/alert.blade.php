@props([
    'type' => 'info',
])

@php
    $styles = match ($type) {
        'success' => 'border-emerald-200 bg-emerald-50 text-emerald-800 dark:border-emerald-900/60 dark:bg-emerald-950/40 dark:text-emerald-300',
        'error' => 'border-rose-200 bg-rose-50 text-rose-800 dark:border-rose-900/60 dark:bg-rose-950/40 dark:text-rose-300',
        default => 'border-zinc-200 bg-zinc-50 text-zinc-800 dark:border-zinc-800 dark:bg-zinc-900 dark:text-zinc-200',
    };
    $icon = $type === 'success' ? 'check-circle-2' : 'alert-circle';
@endphp

<div role="alert" {{ $attributes->merge(['class' => "flex items-start gap-3 rounded-lg border px-4 py-3 text-sm {$styles}"]) }}>
    <i data-lucide="{{ $icon }}" class="mt-0.5 h-4 w-4 shrink-0"></i>
    <div class="flex-1">{{ $slot }}</div>
</div>

