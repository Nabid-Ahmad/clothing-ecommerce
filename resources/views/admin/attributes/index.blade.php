@extends('layouts.admin')

@section('title', 'Product Attributes')
@section('breadcrumb', 'Catalog / Attributes')

@section('content')
    <x-admin.page-header title="Product Attributes" subtitle="Define reusable attribute groups (Size, Color, Fabric, Fit) and their selectable values." />

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        @can('attributes.manage', 'admin')
            <div>
                <x-admin.card title="Create Attribute Group">
                    <form method="POST" action="{{ route('admin.attributes.store') }}" class="space-y-4">
                        @csrf
                        <div>
                            <label class="block text-xs font-medium uppercase tracking-wider text-zinc-500">Attribute Name *</label>
                            <input type="text" name="name" required placeholder="e.g. Size, Color, Material" class="mt-1.5 w-full rounded-lg border border-zinc-200 px-3.5 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950">
                        </div>
                        <div>
                            <label class="block text-xs font-medium uppercase tracking-wider text-zinc-500">Display Type</label>
                            <select name="display_type" class="mt-1.5 w-full rounded-lg border border-zinc-200 px-3.5 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950">
                                @foreach ($displayTypes as $type)
                                    <option value="{{ $type->value }}">{{ $type->label() }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="space-y-2 text-sm">
                            <label class="flex items-center gap-2">
                                <input type="checkbox" name="is_variation" value="1" checked class="h-4 w-4 rounded border-zinc-300">
                                <span>Used for product variations (SKUs)</span>
                            </label>
                            <label class="flex items-center gap-2">
                                <input type="checkbox" name="is_filterable" value="1" checked class="h-4 w-4 rounded border-zinc-300">
                                <span>Enable in storefront filtering</span>
                            </label>
                        </div>
                        <button type="submit" class="w-full rounded-lg bg-zinc-950 px-4 py-2 text-sm font-medium text-white hover:bg-zinc-800 dark:bg-white dark:text-zinc-950">
                            Add Attribute Group
                        </button>
                    </form>
                </x-admin.card>
            </div>
        @endcan

        <div class="space-y-4 lg:col-span-2">
            @forelse ($attributes as $attribute)
                <x-admin.card :title="$attribute->name" :description="$attribute->display_type->label().' · '.($attribute->is_variation ? 'Variation' : 'Specification')">
                    <x-slot:header>
                        @can('attributes.manage', 'admin')
                            <form method="POST" action="{{ route('admin.attributes.destroy', $attribute) }}" onsubmit="return confirm('Delete attribute {{ addslashes($attribute->name) }} and all its values?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="rounded-md p-1.5 text-zinc-400 hover:bg-rose-50 hover:text-rose-600 dark:hover:bg-rose-950/40">
                                    <i data-lucide="trash-2" class="h-4 w-4"></i>
                                </button>
                            </form>
                        @endcan
                    </x-slot:header>

                    <div class="flex flex-wrap gap-2">
                        @forelse ($attribute->values as $val)
                            <span class="inline-flex items-center gap-1.5 rounded-full border border-zinc-200 bg-zinc-50 px-3 py-1 text-xs font-medium text-zinc-800 dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-200">
                                @if ($val->color_hex)
                                    <span class="h-3 w-3 rounded-full border border-black/15" style="background-color: {{ $val->color_hex }}"></span>
                                @endif
                                {{ $val->value }}
                                @can('attributes.manage', 'admin')
                                    <form method="POST" action="{{ route('admin.attributes.values.destroy', [$attribute, $val]) }}" class="inline">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="ml-0.5 text-zinc-400 hover:text-rose-600" aria-label="Remove {{ $val->value }}">&times;</button>
                                    </form>
                                @endcan
                            </span>
                        @empty
                            <span class="text-xs text-zinc-400">No values added yet.</span>
                        @endforelse
                    </div>

                    @can('attributes.manage', 'admin')
                        <form method="POST" action="{{ route('admin.attributes.values.store', $attribute) }}" class="mt-4 flex flex-wrap items-center gap-2 border-t border-zinc-100 pt-4 dark:border-zinc-800">
                            @csrf
                            <input type="text" name="value" required placeholder="Add value (e.g. XL, Navy Blue)" class="flex-1 min-w-[160px] rounded-lg border border-zinc-200 px-3 py-1.5 text-sm dark:border-zinc-700 dark:bg-zinc-950">
                            @if ($attribute->display_type === \App\Enums\AttributeDisplayType::ColorSwatch)
                                <input type="color" name="color_hex" value="#111111" class="h-9 w-12 cursor-pointer rounded-lg border border-zinc-200 bg-transparent p-1 dark:border-zinc-700">
                            @endif
                            <button type="submit" class="rounded-lg border border-zinc-200 px-3 py-1.5 text-xs font-medium hover:bg-zinc-50 dark:border-zinc-700 dark:hover:bg-zinc-800">
                                + Add Value
                            </button>
                        </form>
                    @endcan
                </x-admin.card>
            @empty
                <x-admin.card>
                    <p class="py-8 text-center text-sm text-zinc-500">No attribute groups configured yet. Add Size, Color, or Fabric to get started.</p>
                </x-admin.card>
            @endforelse
        </div>
    </div>
@endsection

