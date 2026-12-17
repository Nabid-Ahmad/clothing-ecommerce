@extends('layouts.admin')

@section('title', 'Banners')
@section('breadcrumb', 'Content / Banners')

@section('content')
    <x-admin.page-header title="Banners" subtitle="Manage the home page hero slider and promo banner images.">
        <x-slot:actions>
            <a href="{{ route('admin.banners.create', ['placement' => $placement?->value]) }}" class="inline-flex items-center gap-2 rounded-lg bg-zinc-950 px-4 py-2 text-sm font-medium text-white hover:bg-zinc-800 dark:bg-white dark:text-zinc-950 dark:hover:bg-zinc-200">
                <i data-lucide="plus" class="h-4 w-4"></i>
                New Banner
            </a>
        </x-slot:actions>
    </x-admin.page-header>

    <x-admin.card :padded="false">
        <div class="flex flex-wrap items-center gap-2 border-b border-zinc-200/80 px-5 py-3.5 dark:border-zinc-800">
            <a href="{{ route('admin.banners.index') }}" class="rounded-lg px-3 py-1.5 text-sm font-medium {{ $placement === null ? 'bg-zinc-950 text-white dark:bg-white dark:text-zinc-950' : 'text-zinc-600 hover:bg-zinc-100 dark:text-zinc-300 dark:hover:bg-zinc-800' }}">All</a>
            @foreach (\App\Enums\BannerPlacement::cases() as $placementOption)
                <a href="{{ route('admin.banners.index', ['placement' => $placementOption->value]) }}" class="rounded-lg px-3 py-1.5 text-sm font-medium {{ $placement === $placementOption ? 'bg-zinc-950 text-white dark:bg-white dark:text-zinc-950' : 'text-zinc-600 hover:bg-zinc-100 dark:text-zinc-300 dark:hover:bg-zinc-800' }}">{{ $placementOption->label() }}</a>
            @endforeach
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-zinc-200 text-sm dark:divide-zinc-800">
                <thead class="bg-zinc-50/70 text-left text-xs font-medium uppercase tracking-wider text-zinc-500 dark:bg-zinc-950/50 dark:text-zinc-400">
                    <tr>
                        <th class="px-5 py-3">Banner</th>
                        <th class="px-5 py-3">Placement</th>
                        <th class="px-5 py-3">Position</th>
                        <th class="px-5 py-3">Status</th>
                        <th class="px-5 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-200/70 dark:divide-zinc-800/70">
                    @forelse ($banners as $banner)
                        <tr class="hover:bg-zinc-50/70 dark:hover:bg-zinc-800/30">
                            <td class="px-5 py-3.5">
                                <div class="flex items-center gap-4">
                                    <img src="{{ $banner->imageUrl() }}" alt="{{ $banner->image_alt }}" class="h-12 w-44 shrink-0 rounded-lg border border-zinc-200 object-cover dark:border-zinc-800">
                                    <div class="min-w-0">
                                        <p class="truncate font-medium text-zinc-950 dark:text-white">
                                            {{ $banner->title ?: 'Banner #'.$banner->id }}
                                        </p>
                                        <p class="truncate text-xs text-zinc-500">{{ $banner->link_url ?: 'No link' }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-5 py-3.5 text-zinc-600 dark:text-zinc-300">{{ $banner->placement->label() }}</td>
                            <td class="px-5 py-3.5 tabular-nums text-zinc-600 dark:text-zinc-300">{{ $banner->sort_order }}</td>
                            <td class="px-5 py-3.5">
                                <x-admin.badge :variant="$banner->is_active ? 'success' : 'neutral'">
                                    {{ $banner->is_active ? 'Visible' : 'Hidden' }}
                                </x-admin.badge>
                            </td>
                            <td class="px-5 py-3.5 text-right">
                                <div class="inline-flex items-center gap-1.5">
                                    <a href="{{ route('admin.banners.edit', $banner) }}" class="rounded-md p-1.5 text-zinc-500 hover:bg-zinc-100 hover:text-zinc-900 dark:hover:bg-zinc-800 dark:hover:text-white" aria-label="Edit banner">
                                        <i data-lucide="pencil" class="h-4 w-4"></i>
                                    </a>
                                    <form method="POST" action="{{ route('admin.banners.destroy', $banner) }}" onsubmit="return confirm('Delete this banner and its images?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="rounded-md p-1.5 text-zinc-500 hover:bg-rose-50 hover:text-rose-600 dark:hover:bg-rose-950/40" aria-label="Delete banner">
                                            <i data-lucide="trash-2" class="h-4 w-4"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-12 text-center text-sm text-zinc-500">
                                No banners yet. The home page shows automatic banners built from your products until you add one.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($banners->hasPages())
            <div class="border-t border-zinc-200/80 px-5 py-3 dark:border-zinc-800">{{ $banners->links() }}</div>
        @endif
    </x-admin.card>
@endsection
