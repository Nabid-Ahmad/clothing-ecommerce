@extends('layouts.admin')

@section('title', $category->exists ? 'Edit Category' : 'New Category')
@section('breadcrumb', 'Catalog / Categories / '.($category->exists ? 'Edit' : 'Create'))

@section('content')
    <x-admin.page-header :title="$category->exists ? 'Edit Category' : 'Create Category'" subtitle="Configure hierarchy, visuals, and SEO metadata.">
        <x-slot:actions>
            <a href="{{ route('admin.categories.index') }}" class="rounded-lg border border-zinc-200 px-3.5 py-2 text-sm font-medium hover:bg-zinc-50 dark:border-zinc-800 dark:hover:bg-zinc-800">Back to Categories</a>
        </x-slot:actions>
    </x-admin.page-header>

    <form
        method="POST"
        action="{{ $category->exists ? route('admin.categories.update', $category) : route('admin.categories.store') }}"
        enctype="multipart/form-data"
        class="grid grid-cols-1 gap-6 lg:grid-cols-3"
    >
        @csrf
        @if ($category->exists)
            @method('PUT')
        @endif

        <div class="space-y-6 lg:col-span-2">
            <x-admin.card title="General Details">
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-medium uppercase tracking-wider text-zinc-500">Category Name *</label>
                        <input type="text" name="name" value="{{ old('name', $category->name) }}" required class="mt-1.5 w-full rounded-lg border border-zinc-200 px-3.5 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950">
                    </div>
                    <div>
                        <label class="block text-xs font-medium uppercase tracking-wider text-zinc-500">Slug (Auto-generated if empty)</label>
                        <input type="text" name="slug" value="{{ old('slug', $category->slug) }}" class="mt-1.5 w-full rounded-lg border border-zinc-200 px-3.5 py-2 font-mono text-sm dark:border-zinc-700 dark:bg-zinc-950">
                    </div>
                    <div>
                        <label class="block text-xs font-medium uppercase tracking-wider text-zinc-500">Parent Category</label>
                        <select name="parent_id" class="mt-1.5 w-full rounded-lg border border-zinc-200 px-3.5 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950">
                            <option value="">— Top Level —</option>
                            @foreach ($parentOptions as $option)
                                <option value="{{ $option->id }}" @selected(old('parent_id', $category->parent_id) == $option->id)>
                                    {{ str_repeat('— ', (int) ($option->depth ?? 0)) }}{{ $option->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-medium uppercase tracking-wider text-zinc-500">Icon (Lucide name)</label>
                        <input type="text" name="icon" value="{{ old('icon', $category->icon) }}" placeholder="e.g. shirt, tag, sparkles" class="mt-1.5 w-full rounded-lg border border-zinc-200 px-3.5 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950">
                    </div>
                    <div>
                        <label class="block text-xs font-medium uppercase tracking-wider text-zinc-500">Sort Order</label>
                        <input type="number" name="sort_order" min="0" value="{{ old('sort_order', $category->sort_order ?? 0) }}" class="mt-1.5 w-full rounded-lg border border-zinc-200 px-3.5 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-medium uppercase tracking-wider text-zinc-500">Description</label>
                        <textarea name="description" rows="4" class="mt-1.5 w-full rounded-lg border border-zinc-200 px-3.5 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950">{{ old('description', $category->description) }}</textarea>
                    </div>
                </div>
            </x-admin.card>

            <x-admin.card title="SEO Metadata">
                <div class="space-y-4">
                    <div>
                        <label class="block text-xs font-medium uppercase tracking-wider text-zinc-500">Meta Title</label>
                        <input type="text" name="meta_title" maxlength="160" value="{{ old('meta_title', $category->seoMeta?->meta_title) }}" class="mt-1.5 w-full rounded-lg border border-zinc-200 px-3.5 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950">
                    </div>
                    <div>
                        <label class="block text-xs font-medium uppercase tracking-wider text-zinc-500">Meta Description</label>
                        <textarea name="meta_description" rows="3" maxlength="320" class="mt-1.5 w-full rounded-lg border border-zinc-200 px-3.5 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950">{{ old('meta_description', $category->seoMeta?->meta_description) }}</textarea>
                    </div>
                    <div>
                        <label class="block text-xs font-medium uppercase tracking-wider text-zinc-500">Canonical URL</label>
                        <input type="url" name="canonical_url" value="{{ old('canonical_url', $category->seoMeta?->canonical_url) }}" class="mt-1.5 w-full rounded-lg border border-zinc-200 px-3.5 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950">
                    </div>
                </div>
            </x-admin.card>
        </div>

        <div class="space-y-6">
            <x-admin.card title="Visibility">
                <div class="space-y-3 text-sm">
                    <label class="flex items-center gap-2.5">
                        <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $category->is_active ?? true)) class="h-4 w-4 rounded border-zinc-300">
                        <span>Active (Visible in catalog)</span>
                    </label>
                    <label class="flex items-center gap-2.5">
                        <input type="checkbox" name="is_featured" value="1" @checked(old('is_featured', $category->is_featured)) class="h-4 w-4 rounded border-zinc-300">
                        <span>Featured Category</span>
                    </label>
                </div>
            </x-admin.card>

            <x-admin.card title="Category Image" x-data="{ preview: '{{ $category->image_path ? Storage::disk(config('ecommerce.media.disk', 'public'))->url($category->image_path) : '' }}' }">
                <div class="space-y-3">
                    <template x-if="preview">
                        <img :src="preview" alt="Preview" class="h-40 w-full rounded-lg object-cover border border-zinc-200 dark:border-zinc-800">
                    </template>
                    <input
                        type="file"
                        name="image"
                        accept="image/*"
                        @change="preview = $event.target.files[0] ? URL.createObjectURL($event.target.files[0]) : preview"
                        class="block w-full text-xs text-zinc-500 file:mr-3 file:rounded-lg file:border-0 file:bg-zinc-100 file:px-3 file:py-2 file:text-xs file:font-medium dark:file:bg-zinc-800 dark:file:text-zinc-200"
                    >
                    <div>
                        <label class="block text-xs font-medium uppercase tracking-wider text-zinc-500">Image ALT Text</label>
                        <input type="text" name="image_alt" value="{{ old('image_alt', $category->image_alt) }}" class="mt-1 w-full rounded-lg border border-zinc-200 px-3 py-1.5 text-sm dark:border-zinc-700 dark:bg-zinc-950">
                    </div>
                </div>
            </x-admin.card>

            <button type="submit" class="w-full rounded-lg bg-zinc-950 px-4 py-2.5 text-sm font-medium text-white hover:bg-zinc-800 dark:bg-white dark:text-zinc-950 dark:hover:bg-zinc-200">
                {{ $category->exists ? 'Save Category Changes' : 'Create Category' }}
            </button>
        </div>
    </form>
@endsection

