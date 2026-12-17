@extends('layouts.admin')

@section('title', 'Website CMS — Homepage & About')
@section('breadcrumb', 'Website CMS / Homepage & About')

@section('content')
    <div class="space-y-6">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight text-zinc-950 dark:text-white">Homepage &amp; About Us CMS</h1>
                <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">Toggle homepage sections on or off and edit all copy displayed on the About Us page.</p>
            </div>
            <div class="flex items-center gap-2">
                <a href="{{ route('admin.banners.index') }}" class="inline-flex items-center gap-2 rounded-lg border border-zinc-200 bg-white px-3.5 py-2 text-xs font-medium text-zinc-700 hover:bg-zinc-50 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-200">
                    <i data-lucide="image" class="h-3.5 w-3.5"></i>
                    Manage Banners
                </a>
                <a href="{{ route('pages.about') }}" target="_blank" class="inline-flex items-center gap-2 rounded-lg border border-zinc-200 bg-white px-3.5 py-2 text-xs font-medium text-zinc-700 hover:bg-zinc-50 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-200">
                    <i data-lucide="external-link" class="h-3.5 w-3.5"></i>
                    View About Page
                </a>
            </div>
        </div>

        <form method="POST" action="{{ route('admin.cms.homepage.update') }}" class="space-y-6">
            @csrf
            @method('PUT')

            {{-- Homepage Controls --}}
            <div class="rounded-xl border border-zinc-200 bg-white p-6 dark:border-zinc-800 dark:bg-zinc-900">
                <h2 class="text-sm font-semibold text-zinc-950 dark:text-white">Homepage Sections &amp; Hero CTA</h2>
                <p class="mt-0.5 text-xs text-zinc-500 dark:text-zinc-400">Choose which sections appear on the homepage and customize the Hero About Us button.</p>

                <div class="mt-5 grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <label class="flex cursor-pointer items-center justify-between rounded-lg border border-zinc-200 p-3.5 text-xs font-medium text-zinc-700 dark:border-zinc-800 dark:text-zinc-300">
                        <span>Show "About Us" button on Hero Banner</span>
                        <input type="checkbox" name="hero_show_about_btn" value="1" @checked(old('hero_show_about_btn', $homepage['hero_show_about_btn'])) class="h-4 w-4 rounded border-zinc-300">
                    </label>
                    <div>
                        <label class="block text-xs font-medium text-zinc-700 dark:text-zinc-300">Hero About Button Label</label>
                        <input type="text" name="hero_about_btn_label" value="{{ old('hero_about_btn_label', $homepage['hero_about_btn_label']) }}" required class="mt-1 w-full rounded-lg border border-zinc-200 bg-white px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-white">
                    </div>
                </div>

                <div class="mt-5 grid grid-cols-1 gap-3 border-t border-zinc-100 pt-5 sm:grid-cols-2 lg:grid-cols-3 dark:border-zinc-800">
                    @foreach ([
                        ['home_show_trust_strip', 'show_trust_strip', 'Trust Highlights Strip'],
                        ['home_show_categories', 'show_categories', 'Shop by Category Grid'],
                        ['home_show_why_choose_us', 'show_why_choose_us', 'Why Choose Us Section'],
                        ['home_show_explore', 'show_explore', 'Explore Everything Grid'],
                        ['home_show_reviews', 'show_reviews', 'Customer Reviews Rail'],
                    ] as [$fieldName, $key, $label])
                        <label class="flex cursor-pointer items-center justify-between rounded-lg border border-zinc-200 px-3.5 py-2.5 text-xs font-medium text-zinc-700 dark:border-zinc-800 dark:text-zinc-300">
                            <span>{{ $label }}</span>
                            <input type="checkbox" name="{{ $fieldName }}" value="1" @checked(old($fieldName, $homepage[$key])) class="h-4 w-4 rounded border-zinc-300">
                        </label>
                    @endforeach
                </div>
            </div>

            {{-- About Us Page CMS --}}
            <div class="rounded-xl border border-zinc-200 bg-white p-6 dark:border-zinc-800 dark:bg-zinc-900">
                <h2 class="text-sm font-semibold text-zinc-950 dark:text-white">About Us Page Content</h2>
                <p class="mt-0.5 text-xs text-zinc-500 dark:text-zinc-400">All headings and paragraphs shown on <code>/about</code>.</p>

                <div class="mt-5 space-y-4">
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                        <div>
                            <label class="block text-xs font-medium text-zinc-700 dark:text-zinc-300">Hero Badge</label>
                            <input type="text" name="about_badge" value="{{ old('about_badge', $homepage['about_badge']) }}" required class="mt-1.5 w-full rounded-lg border border-zinc-200 bg-white px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-white">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-zinc-700 dark:text-zinc-300">Hero Title</label>
                            <input type="text" name="about_hero_title" value="{{ old('about_hero_title', $homepage['about_hero_title']) }}" required class="mt-1.5 w-full rounded-lg border border-zinc-200 bg-white px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-white">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-zinc-700 dark:text-zinc-300">Hero Highlight (Emerald)</label>
                            <input type="text" name="about_hero_highlight" value="{{ old('about_hero_highlight', $homepage['about_hero_highlight']) }}" required class="mt-1.5 w-full rounded-lg border border-zinc-200 bg-white px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-white">
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-zinc-700 dark:text-zinc-300">Hero Intro Paragraph</label>
                        <textarea name="about_hero_intro" rows="2" required class="mt-1.5 w-full rounded-lg border border-zinc-200 bg-white px-3.5 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-white">{{ old('about_hero_intro', $homepage['about_hero_intro']) }}</textarea>
                    </div>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label class="block text-xs font-medium text-zinc-700 dark:text-zinc-300">Story Section Heading</label>
                            <input type="text" name="about_story_heading" value="{{ old('about_story_heading', $homepage['about_story_heading']) }}" required class="mt-1.5 w-full rounded-lg border border-zinc-200 bg-white px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-white">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-zinc-700 dark:text-zinc-300">Story Heading Accent</label>
                            <input type="text" name="about_story_accent" value="{{ old('about_story_accent', $homepage['about_story_accent']) }}" required class="mt-1.5 w-full rounded-lg border border-zinc-200 bg-white px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-white">
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-zinc-700 dark:text-zinc-300">Story Paragraph 1</label>
                        <textarea name="about_story_body_1" rows="3" required class="mt-1.5 w-full rounded-lg border border-zinc-200 bg-white px-3.5 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-white">{{ old('about_story_body_1', $homepage['about_story_body_1']) }}</textarea>
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-zinc-700 dark:text-zinc-300">Story Paragraph 2 (Optional)</label>
                        <textarea name="about_story_body_2" rows="2" class="mt-1.5 w-full rounded-lg border border-zinc-200 bg-white px-3.5 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-white">{{ old('about_story_body_2', $homepage['about_story_body_2']) }}</textarea>
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-zinc-700 dark:text-zinc-300">Our Promise Copy</label>
                        <textarea name="about_promise_body" rows="3" required class="mt-1.5 w-full rounded-lg border border-zinc-200 bg-white px-3.5 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-white">{{ old('about_promise_body', $homepage['about_promise_body']) }}</textarea>
                    </div>
                </div>
            </div>

            <div class="flex justify-end">
                <button type="submit" class="inline-flex items-center gap-2 rounded-lg bg-zinc-950 px-5 py-2.5 text-sm font-semibold text-white hover:bg-zinc-800 dark:bg-white dark:text-zinc-950 dark:hover:bg-zinc-200">
                    <i data-lucide="save" class="h-4 w-4"></i>
                    Save Homepage &amp; About Settings
                </button>
            </div>
        </form>
    </div>
@endsection

