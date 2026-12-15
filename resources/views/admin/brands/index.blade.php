@extends('layouts.admin')

@section('title', 'Brands')
@section('breadcrumb', 'Catalog / Brands')

@section('content')
    <x-admin.page-header title="Brands" subtitle="Manage apparel labels and brand metadata.">
        <x-slot:actions>
            @can('brands.create', 'admin')
                <a href="{{ route('admin.brands.create') }}" class="inline-flex items-center gap-2 rounded-lg bg-zinc-950 px-4 py-2 text-sm font-medium text-white hover:bg-zinc-800 dark:bg-white dark:text-zinc-950 dark:hover:bg-zinc-200">
                    <i data-lucide="plus" class="h-4 w-4"></i>
                    New Brand
                </a>
            @endcan
        </x-slot:actions>
    </x-admin.page-header>

    <x-admin.card :padded="false">
        <form method="GET" action="{{ route('admin.brands.index') }}" class="flex flex-wrap items-center gap-3 border-b border-zinc-200/80 px-5 py-3.5 dark:border-zinc-800">
            <div class="relative flex-1 min-w-[220px]">
                <i data-lucide="search" class="pointer-events-none absolute left-3 top-2.5 h-4 w-4 text-zinc-400"></i>
                <input type="search" name="search" value="{{ $search }}" placeholder="Search brands..." class="w-full rounded-lg border border-zinc-200 bg-zinc-50/50 py-2 pl-9 pr-3 text-sm dark:border-zinc-800 dark:bg-zinc-950 dark:text-white">
            </div>
            <select name="status" class="rounded-lg border border-zinc-200 bg-white px-3 py-2 text-sm dark:border-zinc-800 dark:bg-zinc-950 dark:text-white">
                <option value="">All Statuses</option>
                <option value="active" @selected($status === 'active')>Active</option>
                <option value="inactive" @selected($status === 'inactive')>Inactive</option>
            </select>
            <button type="submit" class="rounded-lg border border-zinc-200 px-3.5 py-2 text-sm font-medium hover:bg-zinc-50 dark:border-zinc-800 dark:hover:bg-zinc-800">Filter</button>
        </form>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-zinc-200 text-sm dark:divide-zinc-800">
                <thead class="bg-zinc-50/70 text-left text-xs font-medium uppercase tracking-wider text-zinc-500 dark:bg-zinc-950/50 dark:text-zinc-400">
                    <tr>
                        <th class="px-5 py-3">Brand</th>
                        <th class="px-5 py-3">Slug</th>
                        <th class="px-5 py-3">Products</th>
                        <th class="px-5 py-3">Status</th>
                        <th class="px-5 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-200/70 dark:divide-zinc-800/70">
                    @forelse ($brands as $brand)
                        <tr class="hover:bg-zinc-50/70 dark:hover:bg-zinc-800/30">
                            <td class="px-5 py-3.5">
                                <div class="flex items-center gap-3">
                                    @if ($brand->logo_path)
                                        <img src="{{ Storage::disk(config('ecommerce.media.disk', 'public'))->url($brand->logo_path) }}" alt="{{ $brand->logo_alt ?? $brand->name }}" class="h-9 w-9 rounded-lg object-contain border border-zinc-200 bg-white p-1 dark:border-zinc-800">
                                    @else
                                        <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-zinc-100 text-zinc-400 dark:bg-zinc-800">
                                            <i data-lucide="tags" class="h-4 w-4"></i>
                                        </span>
                                    @endif
                                    <span class="font-medium text-zinc-950 dark:text-white">{{ $brand->name }}</span>
                                </div>
                            </td>
                            <td class="px-5 py-3.5 font-mono text-xs text-zinc-500">{{ $brand->slug }}</td>
                            <td class="px-5 py-3.5 tabular-nums text-zinc-600 dark:text-zinc-300">{{ $brand->products_count }}</td>
                            <td class="px-5 py-3.5">
                                <x-admin.badge :variant="$brand->is_active ? 'success' : 'neutral'">
                                    {{ $brand->is_active ? 'Active' : 'Inactive' }}
                                </x-admin.badge>
                            </td>
                            <td class="px-5 py-3.5 text-right">
                                <div class="inline-flex items-center gap-1.5">
                                    @can('brands.edit', 'admin')
                                        <a href="{{ route('admin.brands.edit', $brand) }}" class="rounded-md p-1.5 text-zinc-500 hover:bg-zinc-100 hover:text-zinc-900 dark:hover:bg-zinc-800 dark:hover:text-white">
                                            <i data-lucide="pencil" class="h-4 w-4"></i>
                                        </a>
                                    @endcan
                                    @can('brands.delete', 'admin')
                                        <form method="POST" action="{{ route('admin.brands.destroy', $brand) }}" onsubmit="return confirm('Delete brand {{ addslashes($brand->name) }}?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="rounded-md p-1.5 text-zinc-500 hover:bg-rose-50 hover:text-rose-600 dark:hover:bg-rose-950/40">
                                                <i data-lucide="trash-2" class="h-4 w-4"></i>
                                            </button>
                                        </form>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-12 text-center text-sm text-zinc-500">No brands found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($brands->hasPages())
            <div class="border-t border-zinc-200/80 px-5 py-3 dark:border-zinc-800">{{ $brands->links() }}</div>
        @endif
    </x-admin.card>
@endsection

