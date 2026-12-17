@extends('layouts.admin')

@section('title', $product->exists ? 'Edit Product' : 'New Product')
@section('breadcrumb', 'Catalog / Products / '.($product->exists ? 'Edit' : 'Create'))

@php
    $existingVariants = old('variants', $product->exists ? $product->variants->map(fn ($v) => [
        'id' => $v->id,
        'sku' => $v->sku,
        'name' => $v->name,
        'regular_price' => $v->regular_price,
        'sale_price' => $v->sale_price,
        'cost_price' => $v->cost_price,
        'stock_quantity' => $v->stock_quantity,
        'stock' => $v->stock_quantity,
        'stock_original' => $v->stock_quantity,
        'low_stock_threshold' => $v->low_stock_threshold,
        'weight_grams' => $v->weight_grams,
        'is_active' => $v->is_active,
        'attribute_value_ids' => $v->attributeValues->pluck('id')->all(),
    ])->values()->all() : []);

    $variationAttributes = $attributes->where('is_variation', true)->values()->map(fn ($a) => [
        'id' => $a->id,
        'name' => $a->name,
        'values' => $a->values->map(fn ($v) => ['id' => $v->id, 'value' => $v->value, 'color_hex' => $v->color_hex])->values()->all(),
    ])->all();
@endphp

@section('content')
    <x-admin.page-header
        :title="$product->exists ? 'Edit: '.$product->name : 'Create Product'"
        subtitle="Organized into 7 focused sections for clean product authoring."
    >
        <x-slot:actions>
            <a href="{{ route('admin.products.index') }}" class="rounded-lg border border-zinc-200 px-3.5 py-2 text-sm font-medium hover:bg-zinc-50 dark:border-zinc-800 dark:hover:bg-zinc-800">Back to Products</a>
        </x-slot:actions>
    </x-admin.page-header>

    <div
        x-data="{
            tab: 'basic',
            productType: '{{ old('product_type', $product->product_type?->value ?? 'simple') }}',
            baseSku: '{{ old('sku', $product->sku ?? '') }}',
            basePrice: '{{ old('regular_price', $product->regular_price ?? '') }}',
            baseSalePrice: '{{ old('sale_price', $product->sale_price ?? '') }}',
            init() {
                {{-- Combinations still on the product price pick up the product sale price too. --}}
                this.variants.forEach(v => {
                    if (this.sameAmount(v.regular_price, this.basePrice) && (v.sale_price ?? '') === '') {
                        v.sale_price = this.baseSalePrice;
                    }
                });
                this.$watch('basePrice', (now, before) => this.followProductPrice('regular_price', now, before));
                this.$watch('baseSalePrice', (now, before) => this.followProductPrice('sale_price', now, before));
            },
            sameAmount(a, b) {
                return a !== '' && a !== null && b !== '' && b !== null && Number(a) === Number(b);
            },
            followProductPrice(field, now, before) {
                {{-- Rows that matched the old product price (or were empty) follow the new one; custom prices stay. --}}
                this.variants.forEach(v => {
                    if ((v[field] ?? '') === '' || this.sameAmount(v[field], before)) {
                        v[field] = now;
                    }
                });
            },
            useProductPriceForAll() {
                this.variants.forEach(v => {
                    v.regular_price = this.basePrice;
                    v.sale_price = this.baseSalePrice;
                });
            },
            newImagePreviews: [],
            variants: @js($existingVariants),
            variationAttributes: @js($variationAttributes),
            selectedAttrValues: {},
            bulkStock: '',
            get valueLookup() {
                const map = {};
                this.variationAttributes.forEach(attr => attr.values.forEach(val => {
                    map[val.id] = { ...val, attribute: attr.name };
                }));
                return map;
            },
            get totalStock() {
                return this.variants.reduce((sum, v) => sum + (parseInt(v.stock, 10) || 0), 0);
            },
            chipsFor(variant) {
                return (variant.attribute_value_ids || []).map(id => this.valueLookup[id]).filter(Boolean);
            },
            applyBulkStock() {
                if (this.bulkStock === '' || this.bulkStock < 0) return;
                this.variants.forEach(v => v.stock = parseInt(this.bulkStock, 10));
            },
            handleFiles(event) {
                this.newImagePreviews = Array.from(event.target.files).map(file => ({
                    name: file.name,
                    url: URL.createObjectURL(file)
                }));
            },
            toggleAttrValue(attrId, val) {
                if (!this.selectedAttrValues[attrId]) this.selectedAttrValues[attrId] = [];
                const idx = this.selectedAttrValues[attrId].findIndex(v => v.id === val.id);
                if (idx >= 0) this.selectedAttrValues[attrId].splice(idx, 1);
                else this.selectedAttrValues[attrId].push(val);
            },
            isSelected(attrId, valId) {
                return (this.selectedAttrValues[attrId] || []).some(v => v.id === valId);
            },
            generateMatrix() {
                const groups = Object.values(this.selectedAttrValues).filter(g => g.length > 0);
                if (groups.length === 0) return;
                const cartesian = groups.reduce((acc, group) => acc.flatMap(a => group.map(b => [...a, b])), [[]]);
                const existingKeys = new Set(this.variants.map(v => (v.attribute_value_ids || []).slice().sort().join('-')));
                cartesian.forEach((combo, idx) => {
                    const ids = combo.map(c => c.id);
                    const key = ids.slice().sort().join('-');
                    if (existingKeys.has(key)) return;
                    const label = combo.map(c => c.value).join(' / ');
                    const suffix = combo.map(c => c.value.replace(/[^A-Za-z0-9]/g, '').toUpperCase().slice(0, 3)).join('-');
                    const prefix = (this.baseSku || 'SKU').toUpperCase();
                    this.variants.push({
                        id: '',
                        sku: `${prefix}-${suffix}`,
                        name: label,
                        regular_price: this.basePrice || '',
                        sale_price: this.baseSalePrice || '',
                        cost_price: '',
                        stock_quantity: 0,
                        stock: 0,
                        stock_original: '',
                        low_stock_threshold: 5,
                        weight_grams: '',
                        is_active: true,
                        attribute_value_ids: ids,
                    });
                });
            },
            addBlankVariant() {
                this.variants.push({
                    id: '',
                    sku: `${(this.baseSku || 'SKU').toUpperCase()}-V${this.variants.length + 1}`,
                    name: '',
                    regular_price: this.basePrice || '',
                    sale_price: this.baseSalePrice || '',
                    cost_price: '',
                    stock_quantity: 0,
                    stock: 0,
                    stock_original: '',
                    low_stock_threshold: 5,
                    weight_grams: '',
                    is_active: true,
                    attribute_value_ids: [],
                });
            },
            removeVariant(index) {
                if (this.variants[index].id && !confirm('Remove this size/colour combination? Its stock will be removed too.')) return;
                this.variants.splice(index, 1);
            }
        }"
    >
        {{-- 7-Tab Navigation Bar --}}
        <div class="mb-6 flex flex-wrap gap-1.5 border-b border-zinc-200 pb-3 dark:border-zinc-800">
            @foreach ([
                'basic' => '1. Basic Information',
                'images' => '2. Product Images',
                'pricing' => '3. Pricing',
                'inventory' => '4. Inventory',
                'variants' => '5. Size, Colour & Stock',
                'related' => '6. Related Products',
                'seo' => '7. SEO Information',
            ] as $key => $label)
                <button
                    type="button"
                    @click="tab = '{{ $key }}'"
                    :class="tab === '{{ $key }}' ? 'bg-zinc-950 text-white dark:bg-white dark:text-zinc-950' : 'text-zinc-600 hover:bg-zinc-100 dark:text-zinc-400 dark:hover:bg-zinc-800'"
                    class="rounded-lg px-3.5 py-2 text-xs font-medium transition-colors"
                >
                    {{ $label }}
                </button>
            @endforeach
        </div>

        <form
            id="product-form"
            method="POST"
            action="{{ $product->exists ? route('admin.products.update', $product) : route('admin.products.store') }}"
            enctype="multipart/form-data"
            class="space-y-6 pb-20"
        >
            @csrf
            @if ($product->exists)
                @method('PUT')
            @endif

            {{-- TAB 1: Basic Information --}}
            <div x-show="tab === 'basic'" class="grid grid-cols-1 gap-6 lg:grid-cols-3">
                <div class="space-y-6 lg:col-span-2">
                    <x-admin.card title="Core Product Details">
                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div class="sm:col-span-2">
                                <label class="block text-xs font-medium uppercase tracking-wider text-zinc-500">Product Name *</label>
                                <input type="text" name="name" value="{{ old('name', $product->name) }}" required class="mt-1.5 w-full rounded-lg border border-zinc-200 px-3.5 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950">
                            </div>
                            <div>
                                <label class="block text-xs font-medium uppercase tracking-wider text-zinc-500">Master SKU *</label>
                                <input type="text" name="sku" x-model="baseSku" required class="mt-1.5 w-full rounded-lg border border-zinc-200 px-3.5 py-2 font-mono text-sm uppercase dark:border-zinc-700 dark:bg-zinc-950">
                            </div>
                            <div>
                                <label class="block text-xs font-medium uppercase tracking-wider text-zinc-500">URL Slug</label>
                                <input type="text" name="slug" value="{{ old('slug', $product->slug) }}" placeholder="Auto-generated if empty" class="mt-1.5 w-full rounded-lg border border-zinc-200 px-3.5 py-2 font-mono text-sm dark:border-zinc-700 dark:bg-zinc-950">
                            </div>
                            <div class="sm:col-span-2">
                                <label class="block text-xs font-medium uppercase tracking-wider text-zinc-500">Short Description</label>
                                <textarea name="short_description" rows="2" class="mt-1.5 w-full rounded-lg border border-zinc-200 px-3.5 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950">{{ old('short_description', $product->short_description) }}</textarea>
                            </div>
                            <div class="sm:col-span-2">
                                <label class="block text-xs font-medium uppercase tracking-wider text-zinc-500">Full Description</label>
                                <textarea name="description" rows="6" class="mt-1.5 w-full rounded-lg border border-zinc-200 px-3.5 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950">{{ old('description', $product->description) }}</textarea>
                            </div>
                        </div>
                    </x-admin.card>
                </div>

                <div class="space-y-6">
                    <x-admin.card title="Classification & Publishing">
                        <div class="space-y-4">
                            <div>
                                <label class="block text-xs font-medium uppercase tracking-wider text-zinc-500">Product Type *</label>
                                <select name="product_type" x-model="productType" class="mt-1.5 w-full rounded-lg border border-zinc-200 px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950">
                                    @foreach ($types as $t)
                                        <option value="{{ $t->value }}">{{ $t->label() }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-medium uppercase tracking-wider text-zinc-500">Status *</label>
                                <select name="status" class="mt-1.5 w-full rounded-lg border border-zinc-200 px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950">
                                    @foreach ($statuses as $s)
                                        <option value="{{ $s->value }}" @selected(old('status', $product->status?->value ?? 'draft') === $s->value)>{{ $s->label() }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-medium uppercase tracking-wider text-zinc-500">Primary Category</label>
                                <select name="category_id" class="mt-1.5 w-full rounded-lg border border-zinc-200 px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950">
                                    <option value="">— Select Category —</option>
                                    @foreach ($categories as $cat)
                                        <option value="{{ $cat->id }}" @selected(old('category_id', $product->category_id) == $cat->id)>{{ str_repeat('— ', (int) ($cat->depth ?? 0)) }}{{ $cat->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-medium uppercase tracking-wider text-zinc-500">Brand</label>
                                <select name="brand_id" class="mt-1.5 w-full rounded-lg border border-zinc-200 px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950">
                                    <option value="">— Select Brand —</option>
                                    @foreach ($brands as $b)
                                        <option value="{{ $b->id }}" @selected(old('brand_id', $product->brand_id) == $b->id)>{{ $b->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <label class="flex items-center gap-2 text-sm">
                                <input type="checkbox" name="is_featured" value="1" @checked(old('is_featured', $product->is_featured)) class="h-4 w-4 rounded border-zinc-300">
                                <span>Featured Product</span>
                            </label>
                        </div>
                    </x-admin.card>
                </div>
            </div>

            {{-- TAB 2: Product Images --}}
            <div x-show="tab === 'images'" x-cloak class="space-y-6">
                <x-admin.card title="Upload Product Images" description="Uploaded images are automatically validated, stripped of EXIF, compressed to WebP, and resized into thumb, card, and detail variants.">
                    <input
                        type="file"
                        name="images[]"
                        multiple
                        accept="image/jpeg,image/png,image/webp,image/avif"
                        @change="handleFiles($event)"
                        class="block w-full text-sm text-zinc-500 file:mr-4 file:rounded-lg file:border-0 file:bg-zinc-950 file:px-4 file:py-2 file:text-xs file:font-medium file:text-white dark:file:bg-white dark:file:text-zinc-950"
                    >
                    <div x-show="newImagePreviews.length > 0" class="mt-4 grid grid-cols-2 gap-4 sm:grid-cols-4">
                        <template x-for="(img, idx) in newImagePreviews" :key="idx">
                            <div class="rounded-lg border border-zinc-200 p-2 dark:border-zinc-800">
                                <img :src="img.url" class="aspect-[4/5] w-full rounded object-cover">
                                <input type="text" :name="`image_alts[${idx}]`" placeholder="ALT text..." class="mt-2 w-full rounded border border-zinc-200 px-2 py-1 text-xs dark:border-zinc-700 dark:bg-zinc-950">
                            </div>
                        </template>
                    </div>
                </x-admin.card>

                @if ($product->exists && $product->images->isNotEmpty())
                    <x-admin.card title="Existing Gallery">
                        <div class="grid grid-cols-2 gap-4 sm:grid-cols-4">
                            @foreach ($product->images as $img)
                                <div class="rounded-xl border border-zinc-200 p-2.5 dark:border-zinc-800">
                                    <div class="relative">
                                        <img src="{{ $img->url('card') }}" alt="{{ $img->alt_text }}" class="aspect-[4/5] w-full rounded-lg object-cover">
                                        @if ($img->is_primary)
                                            <span class="absolute left-2 top-2 rounded-full bg-zinc-950/90 px-2 py-0.5 text-[10px] font-semibold text-white">Main</span>
                                        @endif
                                    </div>
                                    <input type="text" name="existing_image_alts[{{ $img->id }}]" value="{{ $img->alt_text }}" placeholder="ALT text" class="mt-2 w-full rounded-md border border-zinc-200 px-2 py-1 text-xs dark:border-zinc-700 dark:bg-zinc-950">
                                    <div class="mt-2 flex items-center justify-between text-xs">
                                        @if (! $img->is_primary)
                                            <button type="submit" form="set-primary-{{ $img->id }}" class="font-medium text-zinc-600 hover:text-zinc-950 dark:text-zinc-400 dark:hover:text-white">Set Main</button>
                                        @else
                                            <span class="text-emerald-600 font-medium">Primary</span>
                                        @endif
                                        <button type="submit" form="delete-image-{{ $img->id }}" class="text-rose-600 hover:underline">Delete</button>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </x-admin.card>
                @endif
            </div>

            {{-- TAB 3: Pricing --}}
            <div x-show="tab === 'pricing'" x-cloak>
                <x-admin.card title="Pricing (BDT)">
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                        <div>
                            <label class="block text-xs font-medium uppercase tracking-wider text-zinc-500">Regular Price (৳) *</label>
                            <input type="number" step="0.01" min="0" name="regular_price" x-model="basePrice" required class="mt-1.5 w-full rounded-lg border border-zinc-200 px-3.5 py-2 text-sm tabular-nums dark:border-zinc-700 dark:bg-zinc-950">
                        </div>
                        <div>
                            <label class="block text-xs font-medium uppercase tracking-wider text-zinc-500">Sale Price (৳)</label>
                            <input type="number" step="0.01" min="0" name="sale_price" x-model="baseSalePrice" class="mt-1.5 w-full rounded-lg border border-zinc-200 px-3.5 py-2 text-sm tabular-nums dark:border-zinc-700 dark:bg-zinc-950">
                        </div>
                        <div>
                            <label class="block text-xs font-medium uppercase tracking-wider text-zinc-500">Sale Starts</label>
                            <input type="datetime-local" name="sale_starts_at" value="{{ old('sale_starts_at', $product->sale_starts_at?->format('Y-m-d\TH:i')) }}" class="mt-1.5 w-full rounded-lg border border-zinc-200 px-3.5 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950">
                        </div>
                        <div>
                            <label class="block text-xs font-medium uppercase tracking-wider text-zinc-500">Sale Ends</label>
                            <input type="datetime-local" name="sale_ends_at" value="{{ old('sale_ends_at', $product->sale_ends_at?->format('Y-m-d\TH:i')) }}" class="mt-1.5 w-full rounded-lg border border-zinc-200 px-3.5 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950">
                            <p class="mt-1 text-[11px] text-zinc-500">Leave both empty for a sale with no schedule. The sale price applies to variants too.</p>
                        </div>
                        <div>
                            <label class="block text-xs font-medium uppercase tracking-wider text-zinc-500">Cost Price (Admin Only, ৳)</label>
                            <input type="number" step="0.01" min="0" name="cost_price" value="{{ old('cost_price', $product->cost_price) }}" class="mt-1.5 w-full rounded-lg border border-zinc-200 px-3.5 py-2 text-sm tabular-nums dark:border-zinc-700 dark:bg-zinc-950">
                        </div>
                    </div>
                </x-admin.card>
            </div>

            {{-- TAB 4: Inventory & Shipping Dimensions --}}
            <div x-show="tab === 'inventory'" x-cloak>
                <x-admin.card title="Inventory & Shipping Specifications">
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                        @if (! $product->exists)
                            <div x-show="productType === 'simple'">
                                <label class="block text-xs font-medium uppercase tracking-wider text-zinc-500">Initial Stock (Recorded in Ledger)</label>
                                <input type="number" min="0" name="initial_stock" value="{{ old('initial_stock', 0) }}" class="mt-1.5 w-full rounded-lg border border-zinc-200 px-3.5 py-2 text-sm tabular-nums dark:border-zinc-700 dark:bg-zinc-950">
                            </div>
                            <div x-show="productType === 'variable'" x-cloak class="sm:col-span-3 flex flex-wrap items-center justify-between gap-3 rounded-xl border border-zinc-200 bg-zinc-50 px-4 py-3 text-xs text-zinc-600 dark:border-zinc-800 dark:bg-zinc-950/60 dark:text-zinc-300">
                                <span><strong>Variable Product:</strong> Stock is set for each size &amp; colour combination (e.g. XL / Black = 10). The product total is calculated automatically.</span>
                                <button type="button" @click="tab = 'variants'" class="rounded-lg bg-zinc-950 px-3 py-1.5 font-semibold text-white hover:bg-zinc-800 dark:bg-white dark:text-zinc-950">
                                    Set Size &amp; Colour Stock →
                                </button>
                            </div>
                        @else
                            <div>
                                <label class="block text-xs font-medium uppercase tracking-wider text-zinc-500">Current Stock (Managed via Inventory)</label>
                                <div class="mt-1.5 flex items-center justify-between rounded-lg border border-zinc-200 bg-zinc-50 px-3.5 py-2 text-sm tabular-nums dark:border-zinc-800 dark:bg-zinc-900">
                                    <span>{{ $product->stock_quantity }} units</span>
                                    <a href="{{ route('admin.inventory.index', ['product_id' => $product->id, 'search' => $product->sku]) }}" class="text-xs font-medium underline">Adjust</a>
                                </div>
                            </div>
                        @endif
                        <div>
                            <label class="block text-xs font-medium uppercase tracking-wider text-zinc-500">Low Stock Threshold</label>
                            <input type="number" min="0" name="low_stock_threshold" value="{{ old('low_stock_threshold', $product->low_stock_threshold ?? 5) }}" class="mt-1.5 w-full rounded-lg border border-zinc-200 px-3.5 py-2 text-sm tabular-nums dark:border-zinc-700 dark:bg-zinc-950">
                        </div>
                        <div>
                            <label class="block text-xs font-medium uppercase tracking-wider text-zinc-500">Barcode (EAN/UPC)</label>
                            <input type="text" name="barcode" value="{{ old('barcode', $product->barcode) }}" class="mt-1.5 w-full rounded-lg border border-zinc-200 px-3.5 py-2 font-mono text-sm dark:border-zinc-700 dark:bg-zinc-950">
                        </div>
                        <div>
                            <label class="block text-xs font-medium uppercase tracking-wider text-zinc-500">Weight (grams)</label>
                            <input type="number" min="0" name="weight_grams" value="{{ old('weight_grams', $product->weight_grams) }}" class="mt-1.5 w-full rounded-lg border border-zinc-200 px-3.5 py-2 text-sm tabular-nums dark:border-zinc-700 dark:bg-zinc-950">
                        </div>
                        <div class="sm:col-span-2 grid grid-cols-3 gap-3">
                            <div>
                                <label class="block text-xs font-medium uppercase tracking-wider text-zinc-500">Length (cm)</label>
                                <input type="number" step="0.01" min="0" name="length_cm" value="{{ old('length_cm', $product->length_cm) }}" class="mt-1.5 w-full rounded-lg border border-zinc-200 px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950">
                            </div>
                            <div>
                                <label class="block text-xs font-medium uppercase tracking-wider text-zinc-500">Width (cm)</label>
                                <input type="number" step="0.01" min="0" name="width_cm" value="{{ old('width_cm', $product->width_cm) }}" class="mt-1.5 w-full rounded-lg border border-zinc-200 px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950">
                            </div>
                            <div>
                                <label class="block text-xs font-medium uppercase tracking-wider text-zinc-500">Height (cm)</label>
                                <input type="number" step="0.01" min="0" name="height_cm" value="{{ old('height_cm', $product->height_cm) }}" class="mt-1.5 w-full rounded-lg border border-zinc-200 px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950">
                            </div>
                        </div>
                        <div class="sm:col-span-3 flex flex-wrap gap-6 pt-2 text-sm">
                            <label class="flex items-center gap-2">
                                <input type="checkbox" name="track_inventory" value="1" @checked(old('track_inventory', $product->track_inventory ?? true)) class="h-4 w-4 rounded border-zinc-300">
                                <span>Track inventory for this product</span>
                            </label>
                            <label class="flex items-center gap-2">
                                <input type="checkbox" name="allow_backorder" value="1" @checked(old('allow_backorder', $product->allow_backorder)) class="h-4 w-4 rounded border-zinc-300">
                                <span>Allow backorder (negative stock explicitly permitted)</span>
                            </label>
                        </div>
                    </div>
                </x-admin.card>
            </div>

            {{-- TAB 5: Size, Colour & Stock --}}
            <div x-show="tab === 'variants'" x-cloak class="space-y-6">
                {{-- Simple product: explain how to enable size/colour stock --}}
                <div x-show="productType !== 'variable'" class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900 dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-amber-200">
                    <span>This is a <strong>Simple</strong> product with one stock number. To keep stock per size and colour (e.g. XL / Black = 10), switch it to <strong>Variable</strong>.</span>
                    <button type="button" @click="productType = 'variable'" class="rounded-lg bg-zinc-950 px-3.5 py-1.5 text-xs font-semibold text-white hover:bg-zinc-800 dark:bg-white dark:text-zinc-950">
                        Switch to Variable
                    </button>
                </div>

                <div x-show="productType === 'variable'" class="space-y-6">
                    {{-- Step 1: choose sizes & colours --}}
                    <x-admin.card title="Step 1 — Choose sizes and colours" description="Tick the sizes and colours you have, then click Create Combinations.">
                        <div class="space-y-5">
                            <template x-for="attr in variationAttributes" :key="attr.id">
                                <div>
                                    <p class="text-xs font-semibold uppercase tracking-wider text-zinc-500" x-text="attr.name"></p>
                                    <div class="mt-2 flex flex-wrap gap-2">
                                        <template x-for="val in attr.values" :key="val.id">
                                            <button
                                                type="button"
                                                @click="toggleAttrValue(attr.id, val)"
                                                :class="isSelected(attr.id, val.id) ? 'border-zinc-950 bg-zinc-950 text-white dark:border-white dark:bg-white dark:text-zinc-950' : 'border-zinc-200 bg-white text-zinc-700 hover:border-zinc-400 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-300'"
                                                class="inline-flex items-center gap-1.5 rounded-full border px-3.5 py-1.5 text-sm font-medium transition-colors"
                                            >
                                                <span x-show="val.color_hex" class="h-3 w-3 rounded-full border border-black/20" :style="`background:${val.color_hex}`"></span>
                                                <span x-text="val.value"></span>
                                            </button>
                                        </template>
                                    </div>
                                </div>
                            </template>
                            <div class="flex flex-wrap items-center gap-3 border-t border-zinc-100 pt-4 dark:border-zinc-800">
                                <button type="button" @click="generateMatrix()" class="inline-flex items-center gap-1.5 rounded-lg bg-zinc-950 px-4 py-2 text-sm font-medium text-white hover:bg-zinc-800 dark:bg-white dark:text-zinc-950">
                                    <i data-lucide="plus" class="h-4 w-4"></i>
                                    Create Combinations
                                </button>
                                <button type="button" @click="addBlankVariant()" class="text-xs font-medium text-zinc-500 underline hover:text-zinc-900 dark:hover:text-white">
                                    Add a custom row instead
                                </button>
                            </div>
                        </div>
                    </x-admin.card>

                    {{-- Step 2: stock per combination --}}
                    <x-admin.card title="Step 2 — Stock for each combination" :padded="false">
                        <div x-show="variants.length > 0" class="flex flex-wrap items-center justify-between gap-3 border-b border-zinc-200/80 px-4 py-3 dark:border-zinc-800">
                            <div class="flex items-center gap-2 text-sm">
                                <span class="text-zinc-500">Set the same stock for all:</span>
                                <input type="number" min="0" x-model="bulkStock" placeholder="e.g. 10" class="w-24 rounded-lg border border-zinc-200 px-2.5 py-1.5 text-sm tabular-nums dark:border-zinc-700 dark:bg-zinc-950">
                                <button type="button" @click="applyBulkStock()" class="rounded-lg border border-zinc-200 px-3 py-1.5 text-xs font-medium hover:bg-zinc-50 dark:border-zinc-700 dark:hover:bg-zinc-800">Apply</button>
                            </div>
                            <button type="button" @click="useProductPriceForAll()" class="rounded-lg border border-zinc-200 px-3 py-1.5 text-xs font-medium hover:bg-zinc-50 dark:border-zinc-700 dark:hover:bg-zinc-800" :title="`Set every row to ৳${basePrice || 0}${baseSalePrice ? ' / sale ৳' + baseSalePrice : ''}`">
                                Use product price for all
                            </button>
                            <p class="text-sm text-zinc-600 dark:text-zinc-300">
                                Total stock: <strong class="tabular-nums text-zinc-950 dark:text-white" x-text="totalStock"></strong> pcs
                            </p>
                        </div>

                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-zinc-200 text-sm dark:divide-zinc-800">
                                <thead class="bg-zinc-50 text-left text-xs font-medium uppercase tracking-wider text-zinc-500 dark:bg-zinc-950">
                                    <tr>
                                        <th class="px-4 py-3">Size / Colour</th>
                                        <th class="px-4 py-3">Stock (pcs) *</th>
                                        <th class="px-4 py-3">Price (৳)</th>
                                        <th class="px-4 py-3">Sale (৳)</th>
                                        <th class="px-4 py-3">SKU</th>
                                        <th class="px-4 py-3">Visible</th>
                                        <th class="px-4 py-3"></th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-zinc-200/70 dark:divide-zinc-800/70">
                                    <template x-for="(variant, index) in variants" :key="index">
                                        <tr :class="!variant.is_active && 'opacity-50'">
                                            <td class="px-4 py-3">
                                                <input type="hidden" :name="`variants[${index}][id]`" :value="variant.id">
                                                <input type="hidden" :name="`variants[${index}][stock_original]`" :value="variant.stock_original">
                                                <template x-for="valId in (variant.attribute_value_ids || [])" :key="valId">
                                                    <input type="hidden" :name="`variants[${index}][attribute_value_ids][]`" :value="valId">
                                                </template>

                                                <template x-if="chipsFor(variant).length > 0">
                                                    <div class="flex flex-wrap items-center gap-1.5">
                                                        <input type="hidden" :name="`variants[${index}][name]`" :value="variant.name">
                                                        <template x-for="chip in chipsFor(variant)" :key="chip.id">
                                                            <span class="inline-flex items-center gap-1.5 rounded-full border border-zinc-200 bg-white px-2.5 py-1 text-xs font-semibold text-zinc-800 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100">
                                                                <span x-show="chip.color_hex" class="h-3 w-3 rounded-full border border-black/20" :style="`background:${chip.color_hex}`"></span>
                                                                <span x-text="chip.value"></span>
                                                            </span>
                                                        </template>
                                                    </div>
                                                </template>
                                                <template x-if="chipsFor(variant).length === 0">
                                                    <input type="text" :name="`variants[${index}][name]`" x-model="variant.name" required placeholder="e.g. XL / Black" class="w-40 rounded-lg border border-zinc-200 px-2.5 py-1.5 text-sm dark:border-zinc-700 dark:bg-zinc-950">
                                                </template>
                                            </td>
                                            <td class="px-4 py-3">
                                                <input type="number" min="0" :name="`variants[${index}][stock]`" x-model.number="variant.stock" required class="w-24 rounded-lg border-2 border-zinc-300 px-2.5 py-1.5 text-sm font-semibold tabular-nums focus:border-zinc-950 focus:outline-none dark:border-zinc-600 dark:bg-zinc-950">
                                                <p x-show="variant.id && variant.stock !== variant.stock_original" class="mt-1 text-[11px] text-amber-600" x-text="`was ${variant.stock_original}`"></p>
                                            </td>
                                            <td class="px-4 py-3">
                                                <input type="number" step="0.01" min="0" :name="`variants[${index}][regular_price]`" x-model="variant.regular_price" :placeholder="basePrice || 'Product price'" class="w-24 rounded-lg border border-zinc-200 px-2.5 py-1.5 text-sm tabular-nums dark:border-zinc-700 dark:bg-zinc-950">
                                            </td>
                                            <td class="px-4 py-3">
                                                <input type="number" step="0.01" min="0" :name="`variants[${index}][sale_price]`" x-model="variant.sale_price" :placeholder="baseSalePrice || '—'" class="w-24 rounded-lg border border-zinc-200 px-2.5 py-1.5 text-sm tabular-nums dark:border-zinc-700 dark:bg-zinc-950">
                                            </td>
                                            <td class="px-4 py-3">
                                                <input type="text" :name="`variants[${index}][sku]`" x-model="variant.sku" required class="w-36 rounded-lg border border-zinc-200 px-2.5 py-1.5 font-mono text-xs uppercase text-zinc-500 dark:border-zinc-700 dark:bg-zinc-950">
                                            </td>
                                            <td class="px-4 py-3">
                                                <input type="checkbox" :name="`variants[${index}][is_active]`" value="1" x-model="variant.is_active" class="h-4 w-4 rounded border-zinc-300" title="Uncheck to hide this combination from customers">
                                            </td>
                                            <td class="px-4 py-3 text-right">
                                                <button type="button" @click="removeVariant(index)" class="rounded-md p-1.5 text-zinc-400 hover:bg-rose-50 hover:text-rose-600 dark:hover:bg-rose-950/40" aria-label="Remove combination">
                                                    <i data-lucide="trash-2" class="h-4 w-4"></i>
                                                </button>
                                            </td>
                                        </tr>
                                    </template>
                                    <tr x-show="variants.length === 0">
                                        <td colspan="7" class="px-4 py-10 text-center text-sm text-zinc-500">No combinations yet. Choose sizes and colours in Step 1, then click <strong>Create Combinations</strong>.</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                        <p x-show="variants.length > 0" class="border-t border-zinc-200/80 px-4 py-3 text-xs text-zinc-500 dark:border-zinc-800">
                            Price and Sale come from the Pricing tab and follow it when you change it there. Type a different amount to give one combination its own price. Every stock change is recorded in the stock ledger.
                        </p>
                    </x-admin.card>
                </div>

                <x-admin.card title="Product Specification Attributes" description="Assign reusable attributes (e.g. Fabric, Fit, Season) for storefront filtering.">
                    @php $selectedSpecIds = old('attribute_value_ids', $product->exists ? $product->attributeValues->pluck('id')->all() : []); @endphp
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        @foreach ($attributes as $attr)
                            <div class="rounded-lg border border-zinc-200 p-3.5 dark:border-zinc-800">
                                <p class="text-xs font-semibold uppercase tracking-wider text-zinc-500">{{ $attr->name }}</p>
                                <div class="mt-2 flex flex-wrap gap-2">
                                    @foreach ($attr->values as $val)
                                        <label class="inline-flex items-center gap-1.5 text-xs">
                                            <input type="checkbox" name="attribute_value_ids[]" value="{{ $val->id }}" @checked(in_array($val->id, $selectedSpecIds)) class="h-3.5 w-3.5 rounded border-zinc-300">
                                            <span>{{ $val->value }}</span>
                                        </label>
                                    @endforeach
                                </div>
                            </div>
                        @endforeach
                    </div>
                </x-admin.card>
            </div>

            {{-- TAB 6: Related Products --}}
            <div x-show="tab === 'related'" x-cloak>
                <x-admin.card title="Related Products" description="Select companion items for cross-selling on the product detail page.">
                    @php $selectedRelated = old('related_product_ids', $product->exists ? $product->relatedProducts->pluck('id')->all() : []); @endphp
                    <div class="grid grid-cols-1 gap-2 sm:grid-cols-2 lg:grid-cols-3">
                        @forelse ($relatedCandidates as $candidate)
                            <label class="flex items-center gap-2.5 rounded-lg border border-zinc-200 px-3 py-2 text-sm dark:border-zinc-800">
                                <input type="checkbox" name="related_product_ids[]" value="{{ $candidate->id }}" @checked(in_array($candidate->id, $selectedRelated)) class="h-4 w-4 rounded border-zinc-300">
                                <span class="truncate">{{ $candidate->name }} <span class="font-mono text-xs text-zinc-400">({{ $candidate->sku }})</span></span>
                            </label>
                        @empty
                            <p class="text-sm text-zinc-500">Create additional products first to link related items.</p>
                        @endforelse
                    </div>
                </x-admin.card>
            </div>

            {{-- TAB 7: SEO Information --}}
            <div x-show="tab === 'seo'" x-cloak>
                <x-admin.card title="Search Engine Optimization">
                    <div class="space-y-4">
                        <div>
                            <label class="block text-xs font-medium uppercase tracking-wider text-zinc-500">Meta Title (Target 50–60 chars)</label>
                            <input type="text" name="meta_title" maxlength="160" value="{{ old('meta_title', $product->seoMeta?->meta_title) }}" class="mt-1.5 w-full rounded-lg border border-zinc-200 px-3.5 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950">
                        </div>
                        <div>
                            <label class="block text-xs font-medium uppercase tracking-wider text-zinc-500">Meta Description (Target 140–160 chars)</label>
                            <textarea name="meta_description" rows="3" maxlength="320" class="mt-1.5 w-full rounded-lg border border-zinc-200 px-3.5 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950">{{ old('meta_description', $product->seoMeta?->meta_description) }}</textarea>
                        </div>
                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div>
                                <label class="block text-xs font-medium uppercase tracking-wider text-zinc-500">Canonical URL</label>
                                <input type="url" name="canonical_url" value="{{ old('canonical_url', $product->seoMeta?->canonical_url) }}" class="mt-1.5 w-full rounded-lg border border-zinc-200 px-3.5 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950">
                            </div>
                            <div>
                                <label class="block text-xs font-medium uppercase tracking-wider text-zinc-500">Robots Directive</label>
                                <select name="robots" class="mt-1.5 w-full rounded-lg border border-zinc-200 px-3.5 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950">
                                    @foreach (['index,follow', 'noindex,follow', 'noindex,nofollow'] as $directive)
                                        <option value="{{ $directive }}" @selected(old('robots', $product->seoMeta?->robots ?? 'index,follow') === $directive)>{{ $directive }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>
                </x-admin.card>
            </div>

            {{-- Sticky Bottom Save Bar --}}
            <div class="fixed inset-x-0 bottom-0 z-20 border-t border-zinc-200 bg-white/95 px-6 py-3 backdrop-blur-sm dark:border-zinc-800 dark:bg-zinc-900/95">
                <div class="mx-auto flex max-w-7xl items-center justify-end gap-3">
                    <a href="{{ route('admin.products.index') }}" class="rounded-lg border border-zinc-200 px-4 py-2 text-sm font-medium text-zinc-600 hover:bg-zinc-50 dark:border-zinc-700 dark:text-zinc-300 dark:hover:bg-zinc-800">Cancel</a>
                    <button type="submit" class="rounded-lg bg-zinc-950 px-5 py-2 text-sm font-medium text-white hover:bg-zinc-800 dark:bg-white dark:text-zinc-950 dark:hover:bg-zinc-200">
                        {{ $product->exists ? 'Save Product' : 'Create Product' }}
                    </button>
                </div>
            </div>
        </form>

        {{-- Separate forms for existing gallery actions (avoids nested forms) --}}
        @if ($product->exists)
            @foreach ($product->images as $img)
                <form id="set-primary-{{ $img->id }}" method="POST" action="{{ route('admin.products.images.primary', [$product, $img]) }}" class="hidden">@csrf</form>
                <form id="delete-image-{{ $img->id }}" method="POST" action="{{ route('admin.products.images.destroy', [$product, $img]) }}" class="hidden">@csrf @method('DELETE')</form>
            @endforeach
        @endif
    </div>
@endsection

