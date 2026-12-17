@extends('layouts.admin')

@section('title', $banner->exists ? 'Edit Banner' : 'New Banner')
@section('breadcrumb', 'Content / Banners / '.($banner->exists ? 'Edit' : 'Create'))

@php
    $inputClass = 'mt-1.5 w-full rounded-lg border border-zinc-200 px-3.5 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950';
    $labelClass = 'block text-xs font-medium uppercase tracking-wider text-zinc-500';
@endphp

@section('content')
    <x-admin.page-header :title="$banner->exists ? 'Edit Banner' : 'New Banner'" subtitle="Upload one image. It fits every screen automatically — no separate mobile image needed.">
        <x-slot:actions>
            <a href="{{ route('admin.banners.index') }}" class="rounded-lg border border-zinc-200 px-3.5 py-2 text-sm font-medium hover:bg-zinc-50 dark:border-zinc-800 dark:hover:bg-zinc-800">Back to Banners</a>
        </x-slot:actions>
    </x-admin.page-header>

    <form
        method="POST"
        action="{{ $banner->exists ? route('admin.banners.update', $banner) : route('admin.banners.store') }}"
        enctype="multipart/form-data"
        class="mx-auto max-w-3xl space-y-6"
        x-data="{
            preview: @js($banner->exists ? $banner->imageUrl() : ''),
            title: @js(old('title', $banner->title)),
            highlight: @js(old('highlight', $banner->highlight)),
            buttonLabel: @js(old('button_label', $banner->button_label)),
        }"
    >
        @csrf
        @if ($banner->exists)
            @method('PUT')
        @endif

        <x-admin.card title="Banner Image">
            <label class="group block cursor-pointer">
                <div class="relative overflow-hidden rounded-xl border-2 border-dashed border-zinc-300 bg-zinc-50 transition group-hover:border-zinc-400 dark:border-zinc-700 dark:bg-zinc-900">
                    <template x-if="preview">
                        <img :src="preview" alt="Banner preview" class="block h-auto w-full">
                    </template>
                    <div x-show="!preview" class="flex aspect-[1920/520] flex-col items-center justify-center gap-2 text-zinc-400">
                        <i data-lucide="upload" class="h-7 w-7"></i>
                        <span class="text-sm font-medium text-zinc-600 dark:text-zinc-300">Click to choose an image</span>
                    </div>
                    <div x-show="preview && (title || highlight)" class="pointer-events-none absolute inset-0 flex items-center bg-gradient-to-r from-black/70 via-black/30 to-transparent px-6">
                        <div>
                            <p class="text-lg font-semibold leading-tight text-white sm:text-2xl" x-text="title"></p>
                            <p class="text-lg font-extrabold leading-tight text-emerald-400 sm:text-2xl" x-text="highlight"></p>
                            <span x-show="buttonLabel" class="mt-3 inline-block rounded-full bg-emerald-400 px-4 py-1.5 text-xs font-bold text-zinc-950" x-text="buttonLabel"></span>
                        </div>
                    </div>
                </div>
                <input
                    type="file"
                    name="image"
                    accept="image/*"
                    {{ $banner->exists ? '' : 'required' }}
                    @change="preview = $event.target.files[0] ? URL.createObjectURL($event.target.files[0]) : preview"
                    class="sr-only"
                >
            </label>
            <p class="mt-3 text-xs text-zinc-500">
                Recommended size: <strong class="text-zinc-700 dark:text-zinc-200">1920 × 520 px</strong> (JPG, PNG or WebP · Max 2 MB, larger images are auto-compressed).
                Use the same size for every slide so the slider doesn't jump.
                @if ($banner->exists)
                    Choose a new image only if you want to replace the current one.
                @endif
            </p>
        </x-admin.card>

        <x-admin.card title="Text on Banner (optional)">
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label class="{{ $labelClass }}">Headline</label>
                    <input type="text" name="title" x-model="title" maxlength="150" placeholder="Premium Fashion" class="{{ $inputClass }}">
                </div>
                <div>
                    <label class="{{ $labelClass }}">Highlighted Line (green)</label>
                    <input type="text" name="highlight" x-model="highlight" maxlength="150" placeholder="for a Modern Lifestyle" class="{{ $inputClass }}">
                </div>
                <div>
                    <label class="{{ $labelClass }}">Button Text</label>
                    <input type="text" name="button_label" x-model="buttonLabel" maxlength="60" placeholder="Shop Now" class="{{ $inputClass }}">
                </div>
                <p class="self-end text-xs text-zinc-500 sm:pb-2">Leave all empty if your image already has text designed on it. The button needs a link below.</p>
            </div>
        </x-admin.card>

        <x-admin.card title="Details">
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label class="{{ $labelClass }}">Show On *</label>
                    <select name="placement" required class="{{ $inputClass }}">
                        @foreach (\App\Enums\BannerPlacement::cases() as $placementOption)
                            <option value="{{ $placementOption->value }}" @selected(old('placement', $banner->placement?->value) === $placementOption->value)>{{ $placementOption->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="sm:col-span-2">
                    <label class="{{ $labelClass }}">Link (optional)</label>
                    <input type="text" name="link_url" value="{{ old('link_url', $banner->link_url) }}" maxlength="500" placeholder="/shop or https://..." class="{{ $inputClass }}">
                    <p class="mt-1 text-xs text-zinc-500">Where customers go when they click the banner.</p>
                </div>
                <div>
                    <label class="{{ $labelClass }}">Position</label>
                    <input type="number" name="sort_order" min="0" value="{{ old('sort_order', $banner->sort_order ?? 0) }}" class="{{ $inputClass }}">
                    <p class="mt-1 text-xs text-zinc-500">Lower numbers show first.</p>
                </div>
                <label class="flex items-center gap-2.5 self-center text-sm">
                    <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $banner->is_active ?? true)) class="h-4 w-4 rounded border-zinc-300">
                    <span>Show on website</span>
                </label>
            </div>
        </x-admin.card>

        <div class="flex justify-end">
            <button type="submit" class="rounded-lg bg-zinc-950 px-6 py-2.5 text-sm font-medium text-white hover:bg-zinc-800 dark:bg-white dark:text-zinc-950 dark:hover:bg-zinc-200">
                {{ $banner->exists ? 'Save Changes' : 'Add Banner' }}
            </button>
        </div>
    </form>
@endsection
