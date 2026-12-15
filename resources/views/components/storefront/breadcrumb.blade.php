@props(['items' => []])

<nav aria-label="Breadcrumb" class="mb-6">
    <ol class="flex flex-wrap items-center gap-1.5 text-xs text-zinc-500" itemscope itemtype="https://schema.org/BreadcrumbList">
        @foreach ($items as $index => $item)
            <li class="inline-flex items-center gap-1.5" itemprop="itemListElement" itemscope itemtype="https://schema.org/ListItem">
                @if (! empty($item['url']) && ! $loop->last)
                    <a href="{{ $item['url'] }}" itemprop="item" class="hover:text-zinc-950">
                        <span itemprop="name">{{ $item['label'] }}</span>
                    </a>
                    <i data-lucide="chevron-right" class="h-3.5 w-3.5 text-zinc-300"></i>
                @else
                    <span class="font-medium text-zinc-900" itemprop="name">{{ $item['label'] }}</span>
                @endif
                <meta itemprop="position" content="{{ $index + 1 }}">
            </li>
        @endforeach
    </ol>
</nav>

