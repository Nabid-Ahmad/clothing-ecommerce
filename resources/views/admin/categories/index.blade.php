@extends('layouts.admin')

@section('title', 'Categories')
@section('breadcrumb', 'Catalog / Categories')

@section('content')
    <x-admin.page-header title="Categories" subtitle="Organize your catalog with unlimited parent-child category hierarchies.">
        <x-slot:actions>
            @can('categories.create', 'admin')
                <a href="{{ route('admin.categories.create') }}" class="inline-flex items-center gap-2 rounded-lg bg-zinc-950 px-4 py-2 text-sm font-medium text-white hover:bg-zinc-800 dark:bg-white dark:text-zinc-950 dark:hover:bg-zinc-200">
                    <i data-lucide="plus" class="h-4 w-4"></i>
                    New Category
                </a>
            @endcan
        </x-slot:actions>
    </x-admin.page-header>

    <x-admin.card :padded="false">
        <form method="GET" action="{{ route('admin.categories.index') }}" class="flex flex-wrap items-center gap-3 border-b border-zinc-200/80 px-5 py-3.5 dark:border-zinc-800">
            <div class="relative flex-1 min-w-[220px]">
                <i data-lucide="search" class="pointer-events-none absolute left-3 top-2.5 h-4 w-4 text-zinc-400"></i>
                <input
                    type="search"
                    name="search"
                    value="{{ $search }}"
                    placeholder="Search categories by name or slug..."
                    class="w-full rounded-lg border border-zinc-200 bg-zinc-50/50 py-2 pl-9 pr-3 text-sm focus:border-zinc-900 focus:bg-white focus:outline-none dark:border-zinc-800 dark:bg-zinc-950 dark:text-white"
                >
            </div>
            <select name="status" class="rounded-lg border border-zinc-200 bg-white px-3 py-2 text-sm dark:border-zinc-800 dark:bg-zinc-950 dark:text-white">
                <option value="">All Statuses</option>
                <option value="active" @selected($status === 'active')>Active</option>
                <option value="inactive" @selected($status === 'inactive')>Inactive</option>
                <option value="featured" @selected($status === 'featured')>Featured</option>
            </select>
            <button type="submit" class="rounded-lg border border-zinc-200 px-3.5 py-2 text-sm font-medium hover:bg-zinc-50 dark:border-zinc-800 dark:hover:bg-zinc-800">Filter</button>
            @if ($search !== '' || $status !== '')
                <a href="{{ route('admin.categories.index') }}" class="text-xs font-medium text-zinc-500 hover:text-zinc-900 dark:hover:text-white">Reset</a>
            @endif
        </form>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-zinc-200 text-sm dark:divide-zinc-800">
                <thead class="bg-zinc-50/70 text-left text-xs font-medium uppercase tracking-wider text-zinc-500 dark:bg-zinc-950/50 dark:text-zinc-400">
                    <tr>
                        <th class="px-5 py-3">Category</th>
                        <th class="px-5 py-3">Slug</th>
                        <th class="px-5 py-3">Products</th>
                        <th class="px-5 py-3">Order</th>
                        <th class="px-5 py-3">Status</th>
                        <th class="px-5 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-200/70 dark:divide-zinc-800/70">
                    @forelse ($categories as $category)
                        @php $depth = $isTreeMode ? (int) ($category->depth ?? 0) : 0; @endphp
                        <tr class="hover:bg-zinc-50/70 dark:hover:bg-zinc-800/30">
                            <td class="px-5 py-3.5">
                                <div class="flex items-center gap-3" style="padding-left: {{ $depth * 22 }}px;">
                                    @if ($depth > 0)
                                        <span class="text-zinc-300 dark:text-zinc-700">└─</span>
                                    @endif
                                    @if ($category->image_path)
                                        <img src="{{ Storage::disk(config('ecommerce.media.disk', 'public'))->url($category->image_path) }}" alt="{{ $category->image_alt ?? $category->name }}" class="h-9 w-9 rounded-lg object-cover border border-zinc-200 dark:border-zinc-800">
                                    @else
                                        <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-zinc-100 text-zinc-400 dark:bg-zinc-800">
                                            <i data-lucide="folder-tree" class="h-4 w-4"></i>
                                        </span>
                                    @endif
                                    <div>
                                        <div class="font-medium text-zinc-950 dark:text-white">
                                            {{ $category->name }}
                                            @if ($category->is_featured)
                                                <x-admin.badge variant="warning" class="ml-1.5">Featured</x-admin.badge>
                                            @endif
                                        </div>
                                        @if (! $isTreeMode && $category->parent)
                                            <div class="text-xs text-zinc-500">Parent: {{ $category->parent->name }}</div>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td class="px-5 py-3.5 font-mono text-xs text-zinc-500">{{ $category->slug }}</td>
                            <td class="px-5 py-3.5 tabular-nums text-zinc-600 dark:text-zinc-300">{{ $category->products_count }}</td>
                            <td class="px-5 py-3.5 tabular-nums text-zinc-500">{{ $category->sort_order }}</td>
                            <td class="px-5 py-3.5">
                                <x-admin.badge :variant="$category->is_active ? 'success' : 'neutral'">
                                    {{ $category->is_active ? 'Active' : 'Inactive' }}
                                </x-admin.badge>
                            </td>
                            <td class="px-5 py-3.5 text-right">
                                <div class="inline-flex items-center gap-1.5">
                                    @can('categories.edit', 'admin')
                                        <a href="{{ route('admin.categories.edit', $category) }}" class="rounded-md p-1.5 text-zinc-500 hover:bg-zinc-100 hover:text-zinc-900 dark:hover:bg-zinc-800 dark:hover:text-white" title="Edit">
                                            <i data-lucide="pencil" class="h-4 w-4"></i>
                                        </a>
                                    @endcan
                                    @can('categories.delete', 'admin')
                                        <form method="POST" action="{{ route('admin.categories.destroy', $category) }}" onsubmit="return confirm('Delete category {{ addslashes($category->name) }}?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="rounded-md p-1.5 text-zinc-500 hover:bg-rose-50 hover:text-rose-600 dark:hover:bg-rose-950/40" title="Delete">
                                                <i data-lucide="trash-2" class="h-4 w-4"></i>
                                            </button>
                                        </form>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-12 text-center text-sm text-zinc-500">
                                No categories found. Create your first category to organize products.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-admin.card>
@endsection

