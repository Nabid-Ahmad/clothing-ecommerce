@extends('layouts.admin')

@section('title', $brand->exists ? 'Edit Brand' : 'New Brand')
@section('breadcrumb', 'Catalog / Brands / '.($brand->exists ? 'Edit' : 'Create'))

@section('content')
    <x-admin.page-header :title="$brand->exists ? 'Edit Brand' : 'Create Brand'" subtitle="Configure brand details, logo, and SEO metadata.">
        <x-slot:actions>
            <a href="{{ route('admin.brands.index') }}" class="rounded-lg border border-zinc-200 px-3.5 py-2 text-sm font-medium hover:bg-zinc-50 dark:border-zinc-800 dark:hover:bg-zinc-800">Back to Brands</a>
        </x-slot:actions>
    </x-admin.page-header>

    <form method="POST" action="{{ $brand->exists ? route('admin.brands.update', $brand) : route('admin.brands.store') }}" enctype="multipart/form-data" class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        @csrf
        @if ($brand->exists)
            @method('PUT')
        @endif

        <div class="space-y-6 lg:col-span-2">
            <x-admin.card title="Brand Details">
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label class="block text-xs font-medium uppercase tracking-wider text-zinc-500">Brand Name *</label>
                        <input type="text" name="name" value="{{ old('name', $brand->name) }}" required class="mt-1.5 w-full rounded-lg border border-zinc-200 px-3.5 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950">
                    </div>
                    <div>
                        <label class="block text-xs font-medium uppercase tracking-wider text-zinc-500">Slug</label>
                        <input type="text" name="slug" value="{{ old('slug', $brand->slug) }}" class="mt-1.5 w-full rounded-lg border border-zinc-200 px-3.5 py-2 font-mono text-sm dark:border-zinc-700 dark:bg-zinc-950">
                    </div>
                    <div>
                        <label class="block text-xs font-medium uppercase tracking-wider text-zinc-500">Website URL</label>
                        <input type="url" name="website_url" value="{{ old('website_url', $brand->website_url) }}" class="mt-1.5 w-full rounded-lg border border-zinc-200 px-3.5 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950">
                    </div>
                    <div>
                        <label class="block text-xs font-medium uppercase tracking-wider text-zinc-500">Sort Order</label>
                        <input type="number" name="sort_order" min="0" value="{{ old('sort_order', $brand->sort_order ?? 0) }}" class="mt-1.5 w-full rounded-lg border border-zinc-200 px-3.5 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-medium uppercase tracking-wider text-zinc-500">Description</label>
                        <textarea name="description" rows="4" class="mt-1.5 w-full rounded-lg border border-zinc-200 px-3.5 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950">{{ old('description', $brand->description) }}</textarea>
                    </div>
                </div>
            </x-admin.card>

            <x-admin.card title="SEO Metadata">
                <div class="space-y-4">
                    <div>
                        <label class="block text-xs font-medium uppercase tracking-wider text-zinc-500">Meta Title</label>
                        <input type="text" name="meta_title" maxlength="160" value="{{ old('meta_title', $brand->seoMeta?->meta_title) }}" class="mt-1.5 w-full rounded-lg border border-zinc-200 px-3.5 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950">
                    </div>
                    <div>
                        <label class="block text-xs font-medium uppercase tracking-wider text-zinc-500">Meta Description</label>
                        <textarea name="meta_description" rows="3" maxlength="320" class="mt-1.5 w-full rounded-lg border border-zinc-200 px-3.5 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950">{{ old('meta_description', $brand->seoMeta?->meta_description) }}</textarea>
                    </div>
                </div>
            </x-admin.card>
        </div>

        <div class="space-y-6">
            <x-admin.card title="Status">
                <div class="space-y-3 text-sm">
                    <label class="flex items-center gap-2.5">
                        <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $brand->is_active ?? true)) class="h-4 w-4 rounded border-zinc-300">
                        <span>Active</span>
                    </label>
                    <label class="flex items-center gap-2.5">
                        <input type="checkbox" name="is_featured" value="1" @checked(old('is_featured', $brand->is_featured)) class="h-4 w-4 rounded border-zinc-300">
                        <span>Featured Brand</span>
                    </label>
                </div>
            </x-admin.card>

            <x-admin.card title="Brand Logo" x-data="{ preview: '{{ $brand->logo_path ? Storage::disk(config('ecommerce.media.disk', 'public'))->url($brand->logo_path) : '' }}' }">
                <div class="space-y-3">
                    <template x-if="preview">
                        <img :src="preview" alt="Logo preview" class="h-28 w-full rounded-lg object-contain border border-zinc-200 bg-white p-2 dark:border-zinc-800">
                    </template>
                    <input type="file" name="logo" accept="image/*" @change="preview = $event.target.files[0] ? URL.createObjectURL($event.target.files[0]) : preview" class="block w-full text-xs text-zinc-500 file:mr-3 file:rounded-lg file:border-0 file:bg-zinc-100 file:px-3 file:py-2 file:text-xs file:font-medium dark:file:bg-zinc-800 dark:file:text-zinc-200">
                    <input type="text" name="logo_alt" placeholder="Logo ALT text" value="{{ old('logo_alt', $brand->logo_alt) }}" class="w-full rounded-lg border border-zinc-200 px-3 py-1.5 text-sm dark:border-zinc-700 dark:bg-zinc-950">
                </div>
            </x-admin.card>

            <button type="submit" class="w-full rounded-lg bg-zinc-950 px-4 py-2.5 text-sm font-medium text-white hover:bg-zinc-800 dark:bg-white dark:text-zinc-950 dark:hover:bg-zinc-200">
                {{ $brand->exists ? 'Save Brand Changes' : 'Create Brand' }}
            </button>
        </div>
    </form>
@endsection

