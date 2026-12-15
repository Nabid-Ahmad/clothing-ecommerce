@extends('layouts.admin')

@section('title', 'Inventory Management')
@section('breadcrumb', 'Inventory / Stock Overview')

@section('content')
    <x-admin.page-header title="Inventory Management" subtitle="Auditable stock levels, low-stock alerts, and transactional Stock In / Stock Out adjustments.">
        <x-slot:actions>
            <a href="{{ route('admin.inventory.movements') }}" class="rounded-lg border border-zinc-200 px-3.5 py-2 text-sm font-medium hover:bg-zinc-50 dark:border-zinc-800 dark:hover:bg-zinc-800">View Stock Ledger</a>
            @can('inventory.manage', 'admin')
                <a href="{{ route('admin.inventory.export') }}" class="inline-flex items-center gap-2 rounded-lg bg-zinc-950 px-4 py-2 text-sm font-medium text-white hover:bg-zinc-800 dark:bg-white dark:text-zinc-950">
                    <i data-lucide="download" class="h-4 w-4"></i>
                    Export CSV
                </a>
            @endcan
        </x-slot:actions>
    </x-admin.page-header>

    {{-- KPI Cards --}}
    <div class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <x-admin.stat-card label="Total Units" :value="number_format($summary['total_units'])" icon="boxes" hint="Across all tracked SKUs" />
        <x-admin.stat-card label="Low Stock Alerts" :value="$summary['low_stock_count']" icon="alert-triangle" hint="At or below reorder threshold" />
        <x-admin.stat-card label="Out of Stock" :value="$summary['out_of_stock_count']" icon="alert-circle" hint="Requires immediate restock" />
        <x-admin.stat-card label="Inventory Valuation" :value="'৳'.number_format($summary['valuation'], 2)" icon="layers" hint="Estimated at cost price" />
    </div>

    <div
        class="grid grid-cols-1 gap-6 lg:grid-cols-3"
        x-data="{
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
            quickSelect(productId, variantId = '') {
                this.selectedProductId = String(productId);
                this.$nextTick(() => {
                    this.selectedVariantId = variantId ? String(variantId) : '';
                    document.getElementById('stock-qty-input')?.focus();
                });
            }
        }"
    >
        {{-- Stock Movement Form --}}
        @can('inventory.adjust', 'admin')
            <div>
                <x-admin.card title="Record Stock Movement" description="Every change is locked transactionally and appended to the stock ledger.">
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
                            <label class="block text-xs font-medium uppercase tracking-wider text-zinc-500">Variant *</label>
                            <select name="product_variant_id" x-model="selectedVariantId" class="mt-1.5 w-full rounded-lg border border-zinc-200 px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950">
                                <option value="">— Select Variant —</option>
                                <template x-for="v in (currentProduct ? currentProduct.variants : [])" :key="v.id">
                                    <option :value="v.id" x-text="v.label"></option>
                                </template>
                            </select>
                        </div>

                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-medium uppercase tracking-wider text-zinc-500">Movement Type *</label>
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
                            <input type="text" name="reason" value="{{ old('reason') }}" required placeholder="e.g. Supplier restock #INV-102, Damaged" class="mt-1.5 w-full rounded-lg border border-zinc-200 px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950">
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
                            <label class="block text-xs font-medium uppercase tracking-wider text-zinc-500">Note</label>
                            <textarea name="note" rows="2" class="mt-1.5 w-full rounded-lg border border-zinc-200 px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950">{{ old('note') }}</textarea>
                        </div>

                        <button type="submit" class="w-full rounded-lg bg-zinc-950 px-4 py-2.5 text-sm font-medium text-white hover:bg-zinc-800 dark:bg-white dark:text-zinc-950">
                            Apply Stock Movement
                        </button>
                    </form>
                </x-admin.card>
            </div>
        @endcan

        {{-- Stock Levels Table --}}
        <div class="lg:col-span-2">
            <x-admin.card :padded="false">
                <form method="GET" action="{{ route('admin.inventory.index') }}" class="flex flex-wrap items-center gap-2.5 border-b border-zinc-200/80 px-5 py-3.5 dark:border-zinc-800">
                    <input type="search" name="search" value="{{ $search }}" placeholder="Search product or variant SKU..." class="flex-1 min-w-[180px] rounded-lg border border-zinc-200 px-3 py-2 text-sm dark:border-zinc-800 dark:bg-zinc-950">
                    <select name="stock_status" class="rounded-lg border border-zinc-200 bg-white px-3 py-2 text-sm dark:border-zinc-800 dark:bg-zinc-950">
                        <option value="">All Stock States</option>
                        <option value="out" @selected($stockFilter === 'out')>Out of Stock</option>
                        <option value="low" @selected($stockFilter === 'low')>Low Stock</option>
                        <option value="in" @selected($stockFilter === 'in')>Healthy Stock</option>
                    </select>
                    <button type="submit" class="rounded-lg border border-zinc-200 px-3.5 py-2 text-sm font-medium hover:bg-zinc-50 dark:border-zinc-800 dark:hover:bg-zinc-800">Filter</button>
                </form>

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-zinc-200 text-sm dark:divide-zinc-800">
                        <thead class="bg-zinc-50/70 text-left text-xs font-medium uppercase tracking-wider text-zinc-500 dark:bg-zinc-950/50">
                            <tr>
                                <th class="px-5 py-3">Product / Variants</th>
                                <th class="px-5 py-3">SKU</th>
                                <th class="px-5 py-3">Stock</th>
                                <th class="px-5 py-3">Health</th>
                                <th class="px-5 py-3 text-right">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-zinc-200/70 dark:divide-zinc-800/70">
                            @forelse ($products as $product)
                                <tr>
                                    <td class="px-5 py-3.5">
                                        <div class="font-medium text-zinc-950 dark:text-white">{{ $product->name }}</div>
                                        @if ($product->isVariable() && $product->variants->isNotEmpty())
                                            <div class="mt-1.5 flex flex-wrap gap-1.5">
                                                @foreach ($product->variants as $v)
                                                    @php
                                                        $pillColor = $v->isOutOfStock()
                                                            ? 'border-rose-300 bg-rose-50 text-rose-700 dark:border-rose-800 dark:bg-rose-950/40 dark:text-rose-300'
                                                            : ($v->isLowStock()
                                                                ? 'border-amber-300 bg-amber-50 text-amber-800 dark:border-amber-800 dark:bg-amber-950/40 dark:text-amber-300'
                                                                : 'border-zinc-200 text-zinc-700 dark:border-zinc-700 dark:text-zinc-300');
                                                    @endphp
                                                    <button
                                                        type="button"
                                                        @click="quickSelect({{ $product->id }}, {{ $v->id }})"
                                                        title="Click to adjust {{ $v->name }}"
                                                        class="rounded border px-2 py-0.5 text-[11px] tabular-nums transition hover:border-zinc-950 {{ $pillColor }}"
                                                    >
                                                        {{ $v->name }}: <strong>{{ $v->stock_quantity }}</strong>
                                                    </button>
                                                @endforeach
                                            </div>
                                        @endif
                                    </td>
                                    <td class="px-5 py-3.5 font-mono text-xs text-zinc-500">{{ $product->sku }}</td>
                                    <td class="px-5 py-3.5 font-semibold tabular-nums">{{ $product->stock_quantity }}</td>
                                    <td class="px-5 py-3.5">
                                        @if ($product->isOutOfStock())
                                            <x-admin.badge variant="danger">Out of Stock</x-admin.badge>
                                        @elseif ($product->isLowStock())
                                            <x-admin.badge variant="warning">Low Stock</x-admin.badge>
                                        @else
                                            <x-admin.badge variant="success">In Stock</x-admin.badge>
                                        @endif
                                    </td>
                                    <td class="px-5 py-3.5 text-right">
                                        @can('inventory.adjust', 'admin')
                                            <button
                                                type="button"
                                                @click="quickSelect({{ $product->id }}, '{{ $product->variants->first()?->id ?? '' }}')"
                                                class="rounded-md border border-zinc-200 px-2.5 py-1 text-xs font-medium text-zinc-700 hover:bg-zinc-100 dark:border-zinc-700 dark:text-zinc-300 dark:hover:bg-zinc-800"
                                            >
                                                Adjust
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
        </div>
    </div>
@endsection

