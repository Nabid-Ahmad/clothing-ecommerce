@extends('layouts.admin')

@section('title', 'Products')
@section('breadcrumb', 'Catalog / Products')

@section('content')
    <x-admin.page-header title="Products" subtitle="Manage simple and variable apparel products, pricing, and availability.">
        <x-slot:actions>
            @can('products.create', 'admin')
                <a href="{{ route('admin.products.create') }}" class="inline-flex items-center gap-2 rounded-lg bg-zinc-950 px-4 py-2 text-sm font-medium text-white hover:bg-zinc-800 dark:bg-white dark:text-zinc-950 dark:hover:bg-zinc-200">
                    <i data-lucide="plus" class="h-4 w-4"></i>
                    New Product
                </a>
            @endcan
        </x-slot:actions>
    </x-admin.page-header>

    <x-admin.card :padded="false" x-data="{ selected: [], toggleAll(e) { this.selected = e.target.checked ? @js($products->pluck('id')->all()) : []; } }">
        {{-- Filter Bar --}}
        <form method="GET" action="{{ route('admin.products.index') }}" class="flex flex-wrap items-center gap-2.5 border-b border-zinc-200/80 px-5 py-3.5 dark:border-zinc-800">
            <div class="relative flex-1 min-w-[200px]">
                <i data-lucide="search" class="pointer-events-none absolute left-3 top-2.5 h-4 w-4 text-zinc-400"></i>
                <input type="search" name="search" value="{{ $filters['search'] }}" placeholder="Search name, SKU, or slug..." class="w-full rounded-lg border border-zinc-200 bg-zinc-50/50 py-2 pl-9 pr-3 text-sm dark:border-zinc-800 dark:bg-zinc-950 dark:text-white">
            </div>
            <select name="category_id" class="rounded-lg border border-zinc-200 bg-white px-3 py-2 text-sm dark:border-zinc-800 dark:bg-zinc-950 dark:text-white">
                <option value="">All Categories</option>
                @foreach ($categories as $cat)
                    <option value="{{ $cat->id }}" @selected($filters['category_id'] == $cat->id)>{{ str_repeat('— ', (int) ($cat->depth ?? 0)) }}{{ $cat->name }}</option>
                @endforeach
            </select>
            <select name="brand_id" class="rounded-lg border border-zinc-200 bg-white px-3 py-2 text-sm dark:border-zinc-800 dark:bg-zinc-950 dark:text-white">
                <option value="">All Brands</option>
                @foreach ($brands as $b)
                    <option value="{{ $b->id }}" @selected($filters['brand_id'] == $b->id)>{{ $b->name }}</option>
                @endforeach
            </select>
            <select name="type" class="rounded-lg border border-zinc-200 bg-white px-3 py-2 text-sm dark:border-zinc-800 dark:bg-zinc-950 dark:text-white">
                <option value="">All Types</option>
                @foreach ($types as $t)
                    <option value="{{ $t->value }}" @selected($filters['type'] === $t->value)>{{ $t->label() }}</option>
                @endforeach
            </select>
            <select name="status" class="rounded-lg border border-zinc-200 bg-white px-3 py-2 text-sm dark:border-zinc-800 dark:bg-zinc-950 dark:text-white">
                <option value="">All Statuses</option>
                @foreach ($statuses as $s)
                    <option value="{{ $s->value }}" @selected($filters['status'] === $s->value)>{{ $s->label() }}</option>
                @endforeach
            </select>
            <button type="submit" class="rounded-lg border border-zinc-200 px-3.5 py-2 text-sm font-medium hover:bg-zinc-50 dark:border-zinc-800 dark:hover:bg-zinc-800">Filter</button>
            @if (array_filter($filters))
                <a href="{{ route('admin.products.index') }}" class="text-xs font-medium text-zinc-500 hover:text-zinc-900 dark:hover:text-white">Reset</a>
            @endif
        </form>

        {{-- Bulk Action Bar --}}
        <form method="POST" action="{{ route('admin.products.bulk') }}" x-show="selected.length > 0" x-cloak class="flex items-center justify-between gap-3 border-b border-zinc-200 bg-zinc-50 px-5 py-2.5 text-xs dark:border-zinc-800 dark:bg-zinc-800/60">
            @csrf
            <template x-for="id in selected" :key="id">
                <input type="hidden" name="ids[]" :value="id">
            </template>
            <span class="font-medium text-zinc-700 dark:text-zinc-200"><span x-text="selected.length"></span> selected</span>
            <div class="flex items-center gap-2">
                <select name="action" required class="rounded-md border border-zinc-300 bg-white px-2.5 py-1 text-xs dark:border-zinc-700 dark:bg-zinc-900">
                    <option value="">Choose action...</option>
                    @can('products.publish', 'admin')
                        <option value="publish">Publish Selected</option>
                    @endcan
                    <option value="draft">Move to Draft</option>
                    <option value="archive">Archive Selected</option>
                    @can('products.delete', 'admin')
                        <option value="delete">Delete Selected</option>
                    @endcan
                </select>
                <button type="submit" class="rounded-md bg-zinc-900 px-3 py-1 font-medium text-white dark:bg-white dark:text-zinc-900">Apply</button>
            </div>
        </form>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-zinc-200 text-sm dark:divide-zinc-800">
                <thead class="bg-zinc-50/70 text-left text-xs font-medium uppercase tracking-wider text-zinc-500 dark:bg-zinc-950/50 dark:text-zinc-400">
                    <tr>
                        <th class="w-10 px-5 py-3"><input type="checkbox" @change="toggleAll($event)" class="h-4 w-4 rounded border-zinc-300"></th>
                        <th class="px-5 py-3">Product</th>
                        <th class="px-5 py-3">Category / Brand</th>
                        <th class="px-5 py-3">Price (BDT)</th>
                        <th class="px-5 py-3">Stock</th>
                        <th class="px-5 py-3">Status</th>
                        <th class="px-5 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-200/70 dark:divide-zinc-800/70">
                    @forelse ($products as $product)
                        <tr class="hover:bg-zinc-50/70 dark:hover:bg-zinc-800/30">
                            <td class="px-5 py-3.5">
                                <input type="checkbox" :value="{{ $product->id }}" x-model.number="selected" class="h-4 w-4 rounded border-zinc-300">
                            </td>
                            <td class="px-5 py-3.5">
                                <div class="flex items-center gap-3">
                                    @if ($product->primaryImage)
                                        <img src="{{ $product->primaryImage->url('thumb') }}" alt="{{ $product->primaryImage->alt_text ?? $product->name }}" class="h-12 w-10 rounded-md object-cover border border-zinc-200 dark:border-zinc-800">
                                    @else
                                        <span class="flex h-12 w-10 items-center justify-center rounded-md bg-zinc-100 text-zinc-400 dark:bg-zinc-800">
                                            <i data-lucide="image" class="h-4 w-4"></i>
                                        </span>
                                    @endif
                                    <div>
                                        <div class="font-medium text-zinc-950 dark:text-white">{{ $product->name }}</div>
                                        <div class="mt-0.5 flex items-center gap-2 text-xs text-zinc-500">
                                            <span class="font-mono">{{ $product->sku }}</span>
                                            <span>·</span>
                                            <span>{{ $product->product_type->label() }}@if($product->isVariable()) ({{ $product->variants_count }})@endif</span>
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td class="px-5 py-3.5 text-xs text-zinc-600 dark:text-zinc-300">
                                <div>{{ $product->category?->name ?? 'Uncategorized' }}</div>
                                <div class="text-zinc-400">{{ $product->brand?->name ?? '—' }}</div>
                            </td>
                            <td class="px-5 py-3.5 tabular-nums">
                                @if ($product->sale_price !== null)
                                    <div class="font-medium text-zinc-950 dark:text-white">৳{{ number_format((float) $product->sale_price, 2) }}</div>
                                    <div class="text-xs text-zinc-400 line-through">৳{{ number_format((float) $product->regular_price, 2) }}</div>
                                @else
                                    <div class="font-medium text-zinc-950 dark:text-white">৳{{ number_format((float) $product->regular_price, 2) }}</div>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 tabular-nums">
                                @if ($product->isOutOfStock())
                                    <x-admin.badge variant="danger">Out (0)</x-admin.badge>
                                @elseif ($product->isLowStock())
                                    <x-admin.badge variant="warning">Low ({{ $product->stock_quantity }})</x-admin.badge>
                                @else
                                    <x-admin.badge variant="success">{{ $product->stock_quantity }} in stock</x-admin.badge>
                                @endif
                            </td>
                            <td class="px-5 py-3.5">
                                <x-admin.badge :variant="$product->status === \App\Enums\ProductStatus::Published ? 'success' : ($product->status === \App\Enums\ProductStatus::Archived ? 'danger' : 'neutral')">
                                    {{ $product->status->label() }}
                                </x-admin.badge>
                            </td>
                            <td class="px-5 py-3.5 text-right">
                                <div class="inline-flex items-center gap-1.5">
                                    @can('products.edit', 'admin')
                                        <a href="{{ route('admin.products.edit', $product) }}" class="rounded-md p-1.5 text-zinc-500 hover:bg-zinc-100 hover:text-zinc-900 dark:hover:bg-zinc-800 dark:hover:text-white" title="Edit">
                                            <i data-lucide="pencil" class="h-4 w-4"></i>
                                        </a>
                                    @endcan
                                    @can('products.delete', 'admin')
                                        <form method="POST" action="{{ route('admin.products.destroy', $product) }}" onsubmit="return confirm('Delete product {{ addslashes($product->name) }}? Stock history will be preserved.')">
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
                            <td colspan="7" class="px-5 py-12 text-center text-sm text-zinc-500">
                                No products found. Click "New Product" to add your first item.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($products->hasPages())
            <div class="border-t border-zinc-200/80 px-5 py-3 dark:border-zinc-800">{{ $products->links() }}</div>
        @endif
    </x-admin.card>
@endsection

