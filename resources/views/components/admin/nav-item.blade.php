@props([
    'href',
    'icon' => 'layout-dashboard',
    'active' => false,
    'badge' => null,
])

<a
    href="{{ $href }}"
    @class([
        'group flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium transition-colors',
        'bg-zinc-900 text-white dark:bg-white dark:text-zinc-950' => $active,
        'text-zinc-600 hover:bg-zinc-100 hover:text-zinc-950 dark:text-zinc-400 dark:hover:bg-zinc-800/70 dark:hover:text-zinc-100' => ! $active,
    ])
>
    <i data-lucide="{{ $icon }}" class="h-4 w-4 shrink-0"></i>
    <span x-show="!sidebarCollapsed" x-transition.opacity class="truncate flex-1">{{ $slot }}</span>
    @if ($badge !== null)
        <span
            x-show="!sidebarCollapsed"
            class="rounded-full bg-zinc-200/80 px-2 py-0.5 text-[11px] font-medium text-zinc-700 dark:bg-zinc-800 dark:text-zinc-300"
        >
            {{ $badge }}
        </span>
    @endif
</a>

