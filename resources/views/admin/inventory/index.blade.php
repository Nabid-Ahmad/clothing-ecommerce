@extends('layouts.admin')

@section('title', 'Inventory Management')
@section('breadcrumb', 'Inventory / Stock Overview')

@section('content')
    <div
        x-data="{
            showModal: {{ $errors->any() ? 'true' : 'false' }},
            products: @js($adjustableProducts->map(fn ($p) => [
                'id' => $p->id,
                'name' => $p->name,
                'sku' => $p->sku,
                'type' => $p->product_type->value,
                'variants' => $p->variants->map(fn ($v) => ['id' => $v->id, 'label' => $v->name.' ('.$v->sku.') — Qty: '.$v->stock_quantity])->values()->all(),
            ])->values()->all()),
            selectedProductId: '{{ old('product_id', $preselectedProductId ?? '') }}',
            selectedVariantId: '{{ old('product_variant_id', '') }}',
            get currentProduct() {
                return this.products.find(p => String(p.id) === String(this.selectedProductId)) || null;
            },
            openAdjust(productId = '', variantId = '') {
                if (productId !== '') {
                    this.selectedProductId = String(productId);
                }
                this.showModal = true;
                this.$nextTick(() => {
                    if (variantId !== '') {
                        this.selectedVariantId = String(variantId);
                    } else if (productId !== '') {
                        this.selectedVariantId = '';
                    }
                    document.getElementById('stock-qty-input')?.focus();
                });
            }
        }"
        @keydown.escape.window="showModal = false"
    >
        <x-admin.page-header title="Stock Overview" subtitle="Check your current stock, spot low-stock items, and add or update quantities.">
            <x-slot:actions>
                @can('inventory.adjust', 'admin')
                    <button
                        type="button"
                        @click="openAdjust()"
                        class="inline-flex items-center gap-2 rounded-lg bg-zinc-950 px-4 py-2 text-sm font-medium text-white hover:bg-zinc-800 dark:bg-white dark:text-zinc-950 dark:hover:bg-zinc-200"
                    >
                        <i data-lucide="plus" class="h-4 w-4"></i>
                        Update Stock
                    </button>
                @endcan
                <a href="{{ route('admin.inventory.movements') }}" class="rounded-lg border border-zinc-200 px-3.5 py-2 text-sm font-medium hover:bg-zinc-50 dark:border-zinc-800 dark:hover:bg-zinc-800">View Stock Ledger</a>
                @can('inventory.manage', 'admin')
                    <a href="{{ route('admin.inventory.export') }}" class="inline-flex items-center gap-2 rounded-lg border border-zinc-200 px-3.5 py-2 text-sm font-medium hover:bg-zinc-50 dark:border-zinc-800 dark:hover:bg-zinc-800">
                        <i data-lucide="download" class="h-4 w-4"></i>
                        Export CSV
                    </a>
                @endcan
            </x-slot:actions>
        </x-admin.page-header>

        {{-- KPI Cards --}}
        <div class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <x-admin.stat-card label="Total Stock Units" :value="number_format($summary['total_units'])" icon="boxes" hint="Total pieces available" />
            <x-admin.stat-card label="Low Stock Alerts" :value="$summary['low_stock_count']" icon="alert-triangle" hint="Needs restock soon" />
            <x-admin.stat-card label="Out of Stock" :value="$summary['out_of_stock_count']" icon="alert-circle" hint="0 items left" />
            <x-admin.stat-card label="Stock Value" :value="'৳'.number_format($summary['valuation'], 2)" icon="layers" hint="Cost value of current stock" />
        </div>

        {{-- Full-Width Stock Levels Table --}}
        <x-admin.card :padded="false">
            <form method="GET" action="{{ route('admin.inventory.index') }}" class="flex flex-wrap items-center gap-2.5 border-b border-zinc-200/80 px-5 py-3.5 dark:border-zinc-800">
                <div class="relative min-w-[220px] flex-1">
                    <i data-lucide="search" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-zinc-400"></i>
                    <input type="search" name="search" value="{{ $search }}" placeholder="Search product name or SKU..." class="w-full rounded-lg border border-zinc-200 py-2 pl-9 pr-3 text-sm dark:border-zinc-800 dark:bg-zinc-950">
                </div>
                <select name="stock_status" class="rounded-lg border border-zinc-200 bg-white px-3 py-2 text-sm dark:border-zinc-800 dark:bg-zinc-950">
                    <option value="">All Stock States</option>
                    <option value="out" @selected($stockFilter === 'out')>Out of Stock</option>
                    <option value="low" @selected($stockFilter === 'low')>Low Stock</option>
                    <option value="in" @selected($stockFilter === 'in')>In Stock</option>
                </select>
                <button type="submit" class="rounded-lg bg-zinc-950 px-4 py-2 text-sm font-medium text-white hover:bg-zinc-800 dark:bg-white dark:text-zinc-950 dark:hover:bg-zinc-200">Filter</button>
                @if ($search !== '' || $stockFilter !== '')
                    <a href="{{ route('admin.inventory.index') }}" class="rounded-lg border border-zinc-200 px-3 py-2 text-sm font-medium text-zinc-600 hover:bg-zinc-50 dark:border-zinc-800 dark:text-zinc-300 dark:hover:bg-zinc-800">Clear</a>
                @endif
            </form>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-zinc-200 text-sm dark:divide-zinc-800">
                    <thead class="bg-zinc-50/70 text-left text-xs font-medium uppercase tracking-wider text-zinc-500 dark:bg-zinc-950/50">
                        <tr>
                            <th class="w-12 px-4 py-3 text-center">#</th>
                            <th class="px-5 py-3">Product &amp; Sizes / Colors</th>
                            <th class="whitespace-nowrap px-5 py-3">Total Stock</th>
                            <th class="whitespace-nowrap px-5 py-3">Status</th>
                            <th class="whitespace-nowrap px-5 py-3 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-200/70 dark:divide-zinc-800/70">
                        @forelse ($products as $product)
                            <tr class="hover:bg-zinc-50/70 dark:hover:bg-zinc-900/40">
                                <td class="w-12 px-4 py-4 text-center text-xs font-medium tabular-nums text-zinc-400">
                                    {{ ($products->firstItem() ?? 1) + $loop->index }}
                                </td>
                                <td class="px-5 py-4">
                                    <div class="font-semibold text-zinc-950 dark:text-white">{{ $product->name }}</div>
                                    <div class="mt-0.5 font-mono text-[11px] text-zinc-400">SKU: {{ $product->sku }}</div>
                                    @if ($product->isVariable() && $product->variants->isNotEmpty())
                                        <div class="mt-2 flex flex-wrap gap-1.5">
                                            @foreach ($product->variants as $v)
                                                @php
                                                    $pillColor = $v->isOutOfStock()
                                                        ? 'border-rose-300 bg-rose-50 text-rose-700 dark:border-rose-800 dark:bg-rose-950/40 dark:text-rose-300'
                                                        : ($v->isLowStock()
                                                            ? 'border-amber-300 bg-amber-50 text-amber-800 dark:border-amber-800 dark:bg-amber-950/40 dark:text-amber-300'
                                                            : 'border-zinc-200 bg-zinc-50 text-zinc-700 dark:border-zinc-700 dark:bg-zinc-800/70 dark:text-zinc-300');
                                                @endphp
                                                <button
                                                    type="button"
                                                    @click="openAdjust({{ $product->id }}, {{ $v->id }})"
                                                    title="Click to update {{ $v->name }}"
                                                    class="rounded-md border px-2.5 py-0.5 text-[11px] tabular-nums transition hover:border-zinc-950 dark:hover:border-white {{ $pillColor }}"
                                                >
                                                    {{ $v->name }}: <strong>{{ $v->stock_quantity }}</strong>
                                                </button>
                                            @endforeach
                                        </div>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-5 py-4 font-semibold tabular-nums text-zinc-950 dark:text-white">
                                    {{ $product->stock_quantity }} pcs
                                </td>
                                <td class="whitespace-nowrap px-5 py-4">
                                    @if ($product->isOutOfStock())
                                        <x-admin.badge variant="danger">Out of Stock</x-admin.badge>
                                    @elseif ($product->isLowStock())
                                        <x-admin.badge variant="warning">Low Stock</x-admin.badge>
                                    @else
                                        <x-admin.badge variant="success">In Stock</x-admin.badge>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-5 py-4 text-right">
                                    @can('inventory.adjust', 'admin')
                                        <button
                                            type="button"
                                            @click="openAdjust({{ $product->id }}, '{{ $product->variants->first()?->id ?? '' }}')"
                                            class="rounded-md border border-zinc-200 px-3 py-1.5 text-xs font-medium text-zinc-700 hover:bg-zinc-100 dark:border-zinc-700 dark:text-zinc-300 dark:hover:bg-zinc-800"
                                        >
                                            Update
                                        </button>
                                    @endcan
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-5 py-10 text-center text-sm text-zinc-500">No inventory records match your filter.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($products->hasPages())
                <div class="border-t border-zinc-200/80 px-5 py-3 dark:border-zinc-800">{{ $products->links() }}</div>
            @endif
        </x-admin.card>

        {{-- Update Stock Popup Modal --}}
        @can('inventory.adjust', 'admin')
            <div
                x-show="showModal"
                x-cloak
                x-transition.opacity
                class="fixed inset-0 z-50 flex items-center justify-center bg-zinc-950/60 p-4 backdrop-blur-xs"
                @click.self="showModal = false"
            >
                <div
                    x-show="showModal"
                    x-transition
                    class="w-full max-w-lg rounded-2xl border border-zinc-200 bg-white p-6 shadow-xl dark:border-zinc-800 dark:bg-zinc-900"
                >
                    <div class="mb-4 flex items-start justify-between gap-3 border-b border-zinc-200/80 pb-3 dark:border-zinc-800">
                        <div>
                            <h2 class="text-base font-semibold text-zinc-950 dark:text-white">Update Stock</h2>
                            <p class="mt-0.5 text-xs text-zinc-500 dark:text-zinc-400">Add new stock, remove damaged items, or fix stock count.</p>
                        </div>
                        <button
                            type="button"
                            @click="showModal = false"
                            class="rounded-lg p-1.5 text-zinc-400 hover:bg-zinc-100 hover:text-zinc-700 dark:hover:bg-zinc-800 dark:hover:text-zinc-200"
                            aria-label="Close modal"
                        >
                            <i data-lucide="x" class="h-4 w-4"></i>
                        </button>
                    </div>

                    <form method="POST" action="{{ route('admin.inventory.adjust') }}" class="space-y-4">
                        @csrf
                        <div>
                            <label class="block text-xs font-medium uppercase tracking-wider text-zinc-500">Product *</label>
                            <select name="product_id" x-model="selectedProductId" @change="selectedVariantId = ''" required class="mt-1.5 w-full rounded-lg border border-zinc-200 px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950">
                                <option value="">— Select Product —</option>
                                @foreach ($adjustableProducts as $p)
                                    <option value="{{ $p->id }}">{{ $p->name }} ({{ $p->sku }})</option>
                                @endforeach
                            </select>
                        </div>

                        <div x-show="currentProduct && currentProduct.type === 'variable'" x-cloak>
                            <label class="block text-xs font-medium uppercase tracking-wider text-zinc-500">Size / Color *</label>
                            <select name="product_variant_id" x-model="selectedVariantId" class="mt-1.5 w-full rounded-lg border border-zinc-200 px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950">
                                <option value="">— Select Size / Color —</option>
                                <template x-for="v in (currentProduct ? currentProduct.variants : [])" :key="v.id">
                                    <option :value="v.id" x-text="v.label"></option>
                                </template>
                            </select>
                        </div>

                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-medium uppercase tracking-wider text-zinc-500">Action Type *</label>
                                <select name="type" required class="mt-1.5 w-full rounded-lg border border-zinc-200 px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950">
                                    @foreach ($movementTypes as $mt)
                                        <option value="{{ $mt->value }}" @selected(old('type') === $mt->value)>{{ $mt->label() }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-medium uppercase tracking-wider text-zinc-500">Quantity *</label>
                                <input id="stock-qty-input" type="number" name="quantity" value="{{ old('quantity', 1) }}" required class="mt-1.5 w-full rounded-lg border border-zinc-200 px-3 py-2 text-sm tabular-nums dark:border-zinc-700 dark:bg-zinc-950">
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-medium uppercase tracking-wider text-zinc-500">Reason *</label>
                            <input type="text" name="reason" value="{{ old('reason') }}" required placeholder="e.g. New shipment arrived, Damaged item" class="mt-1.5 w-full rounded-lg border border-zinc-200 px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950">
                        </div>

                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-medium uppercase tracking-wider text-zinc-500">Unit Cost (Optional)</label>
                                <input type="number" step="0.01" min="0" name="unit_cost" value="{{ old('unit_cost') }}" class="mt-1.5 w-full rounded-lg border border-zinc-200 px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950">
                            </div>
                            <div class="flex items-end pb-2">
                                <label class="flex items-center gap-2 text-xs">
                                    <input type="checkbox" name="is_absolute_target" value="1" class="h-4 w-4 rounded border-zinc-300">
                                    <span>Set exact stock</span>
                                </label>
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-medium uppercase tracking-wider text-zinc-500">Note (Optional)</label>
                            <textarea name="note" rows="2" placeholder="Any extra details..." class="mt-1.5 w-full rounded-lg border border-zinc-200 px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950">{{ old('note') }}</textarea>
                        </div>

                        <div class="flex items-center justify-end gap-2 pt-2">
                            <button
                                type="button"
                                @click="showModal = false"
                                class="rounded-lg border border-zinc-200 px-4 py-2 text-sm font-medium text-zinc-700 hover:bg-zinc-50 dark:border-zinc-700 dark:text-zinc-300 dark:hover:bg-zinc-800"
                            >
                                Cancel
                            </button>
                            <button
                                type="submit"
                                class="rounded-lg bg-zinc-950 px-5 py-2 text-sm font-medium text-white hover:bg-zinc-800 dark:bg-white dark:text-zinc-950"
                            >
                                Update Stock
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        @endcan
    </div>
@endsection
