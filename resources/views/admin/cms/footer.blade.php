@extends('layouts.admin')

@section('title', 'Website CMS — Footer & Social')
@section('breadcrumb', 'Website CMS / Footer & Social')

@section('content')
    <div
        class="space-y-6"
        x-data="{
            usefulLinks: @js($footer['useful_links']),
            addLink() { this.usefulLinks.push({ label: '', url: '/' }); },
            removeLink(i) { this.usefulLinks.splice(i, 1); }
        }"
    >
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight text-zinc-950 dark:text-white">Footer &amp; Social Links</h1>
                <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">Manage storefront footer copy, newsletter box, link columns, social icons, and copyright notice.</p>
            </div>
            <a href="{{ route('home') }}" target="_blank" class="inline-flex items-center gap-2 rounded-lg border border-zinc-200 bg-white px-3.5 py-2 text-xs font-medium text-zinc-700 hover:bg-zinc-50 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-200">
                <i data-lucide="external-link" class="h-3.5 w-3.5"></i>
                View Storefront
            </a>
        </div>

        <form method="POST" action="{{ route('admin.cms.footer.update') }}" class="space-y-6">
            @csrf
            @method('PUT')

            {{-- Brand & Newsletter --}}
            <div class="rounded-xl border border-zinc-200 bg-white p-6 dark:border-zinc-800 dark:bg-zinc-900">
                <div class="flex items-center justify-between gap-4">
                    <div>
                        <h2 class="text-sm font-semibold text-zinc-950 dark:text-white">Brand Bio &amp; Newsletter</h2>
                        <p class="mt-0.5 text-xs text-zinc-500 dark:text-zinc-400">Top row of the dark footer with your store bio and email subscription form.</p>
                    </div>
                    <label class="inline-flex cursor-pointer items-center gap-2 text-xs font-medium text-zinc-700 dark:text-zinc-300">
                        <input type="checkbox" name="footer_newsletter_enabled" value="1" @checked(old('footer_newsletter_enabled', $footer['newsletter_enabled'])) class="h-4 w-4 rounded border-zinc-300">
                        <span>Show Newsletter Form</span>
                    </label>
                </div>

                <div class="mt-5 space-y-4">
                    <div>
                        <label for="footer_description" class="block text-xs font-medium text-zinc-700 dark:text-zinc-300">Footer Description</label>
                        <textarea
                            id="footer_description"
                            name="footer_description"
                            rows="3"
                            class="mt-1.5 w-full rounded-lg border border-zinc-200 bg-white px-3.5 py-2 text-sm text-zinc-900 focus:border-zinc-900 focus:outline-none dark:border-zinc-700 dark:bg-zinc-950 dark:text-white"
                        >{{ old('footer_description', $footer['description']) }}</textarea>
                    </div>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label for="footer_newsletter_placeholder" class="block text-xs font-medium text-zinc-700 dark:text-zinc-300">Newsletter Input Placeholder</label>
                            <input
                                id="footer_newsletter_placeholder"
                                type="text"
                                name="footer_newsletter_placeholder"
                                value="{{ old('footer_newsletter_placeholder', $footer['newsletter_placeholder']) }}"
                                class="mt-1.5 w-full rounded-lg border border-zinc-200 bg-white px-3.5 py-2 text-sm text-zinc-900 dark:border-zinc-700 dark:bg-zinc-950 dark:text-white"
                            >
                        </div>
                        <div>
                            <label for="footer_newsletter_button" class="block text-xs font-medium text-zinc-700 dark:text-zinc-300">Newsletter Button Text</label>
                            <input
                                id="footer_newsletter_button"
                                type="text"
                                name="footer_newsletter_button"
                                value="{{ old('footer_newsletter_button', $footer['newsletter_button']) }}"
                                class="mt-1.5 w-full rounded-lg border border-zinc-200 bg-white px-3.5 py-2 text-sm text-zinc-900 dark:border-zinc-700 dark:bg-zinc-950 dark:text-white"
                            >
                        </div>
                    </div>
                </div>
            </div>

            {{-- Footer Columns & Useful Links --}}
            <div class="rounded-xl border border-zinc-200 bg-white p-6 dark:border-zinc-800 dark:bg-zinc-900">
                <h2 class="text-sm font-semibold text-zinc-950 dark:text-white">Footer Columns &amp; Useful Links</h2>
                <p class="mt-0.5 text-xs text-zinc-500 dark:text-zinc-400">Customize column headings, useful links, address, and payment note.</p>

                <div class="mt-5 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <div>
                        <label class="block text-xs font-medium text-zinc-700 dark:text-zinc-300">Column 1 Title</label>
                        <input type="text" name="footer_col1_title" value="{{ old('footer_col1_title', $footer['col1_title']) }}" required class="mt-1.5 w-full rounded-lg border border-zinc-200 bg-white px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-white">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-zinc-700 dark:text-zinc-300">Column 2 Title</label>
                        <input type="text" name="footer_col2_title" value="{{ old('footer_col2_title', $footer['col2_title']) }}" required class="mt-1.5 w-full rounded-lg border border-zinc-200 bg-white px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-white">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-zinc-700 dark:text-zinc-300">Column 3 Title</label>
                        <input type="text" name="footer_col3_title" value="{{ old('footer_col3_title', $footer['col3_title']) }}" required class="mt-1.5 w-full rounded-lg border border-zinc-200 bg-white px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-white">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-zinc-700 dark:text-zinc-300">Column 4 Title</label>
                        <input type="text" name="footer_col4_title" value="{{ old('footer_col4_title', $footer['col4_title']) }}" required class="mt-1.5 w-full rounded-lg border border-zinc-200 bg-white px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-white">
                    </div>
                </div>

                <div class="mt-6 space-y-2.5 border-t border-zinc-100 pt-5 dark:border-zinc-800">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-medium text-zinc-700 dark:text-zinc-300">Column 2 (Useful Links)</span>
                        <button type="button" @click="addLink()" class="inline-flex items-center gap-1 rounded-lg border border-zinc-200 px-2.5 py-1 text-xs font-medium text-zinc-700 hover:bg-zinc-50 dark:border-zinc-700 dark:text-zinc-300 dark:hover:bg-zinc-800">
                            <i data-lucide="plus" class="h-3.5 w-3.5"></i> Add Link
                        </button>
                    </div>

                    <template x-for="(link, idx) in usefulLinks" :key="idx">
                        <div class="grid grid-cols-1 gap-2 sm:grid-cols-12">
                            <input type="text" :name="`footer_useful_links[${idx}][label]`" x-model="usefulLinks[idx].label" placeholder="Link label" class="rounded-lg border border-zinc-200 bg-white px-3 py-2 text-sm sm:col-span-5 dark:border-zinc-700 dark:bg-zinc-950 dark:text-white">
                            <input type="text" :name="`footer_useful_links[${idx}][url]`" x-model="usefulLinks[idx].url" placeholder="/about or https://..." class="rounded-lg border border-zinc-200 bg-white px-3 py-2 text-sm sm:col-span-6 dark:border-zinc-700 dark:bg-zinc-950 dark:text-white">
                            <button type="button" @click="removeLink(idx)" class="flex items-center justify-center rounded-lg border border-zinc-200 p-2 text-zinc-500 hover:border-rose-200 hover:bg-rose-50 hover:text-rose-600 sm:col-span-1 dark:border-zinc-700 dark:hover:bg-rose-950/40" aria-label="Remove link">
                                <i data-lucide="trash-2" class="h-4 w-4"></i>
                            </button>
                        </div>
                    </template>
                </div>

                <div class="mt-6 grid grid-cols-1 gap-4 border-t border-zinc-100 pt-5 sm:grid-cols-2 dark:border-zinc-800">
                    <div>
                        <label class="block text-xs font-medium text-zinc-700 dark:text-zinc-300">Store Address</label>
                        <input type="text" name="footer_address" value="{{ old('footer_address', $footer['address']) }}" placeholder="Dhaka, Bangladesh" class="mt-1.5 w-full rounded-lg border border-zinc-200 bg-white px-3.5 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-white">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-zinc-700 dark:text-zinc-300">Payment / Delivery Note</label>
                        <input type="text" name="footer_payment_note" value="{{ old('footer_payment_note', $footer['payment_note']) }}" placeholder="Cash on Delivery · BDT (৳)" class="mt-1.5 w-full rounded-lg border border-zinc-200 bg-white px-3.5 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-white">
                    </div>
                </div>
            </div>

            {{-- Social Links --}}
            <div class="rounded-xl border border-zinc-200 bg-white p-6 dark:border-zinc-800 dark:bg-zinc-900">
                <h2 class="text-sm font-semibold text-zinc-950 dark:text-white">Social Media Links</h2>
                <p class="mt-0.5 text-xs text-zinc-500 dark:text-zinc-400">Add your social URLs — empty links are automatically hidden.</p>

                <div class="mt-5 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    <div>
                        <label class="block text-xs font-medium text-zinc-700 dark:text-zinc-300">Facebook URL</label>
                        <input type="url" name="social_facebook" value="{{ old('social_facebook', $footer['social']['facebook']) }}" placeholder="https://facebook.com/yourpage" class="mt-1.5 w-full rounded-lg border border-zinc-200 bg-white px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-white">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-zinc-700 dark:text-zinc-300">Instagram URL</label>
                        <input type="url" name="social_instagram" value="{{ old('social_instagram', $footer['social']['instagram']) }}" placeholder="https://instagram.com/yourhandle" class="mt-1.5 w-full rounded-lg border border-zinc-200 bg-white px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-white">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-zinc-700 dark:text-zinc-300">YouTube URL</label>
                        <input type="url" name="social_youtube" value="{{ old('social_youtube', $footer['social']['youtube']) }}" placeholder="https://youtube.com/@yourchannel" class="mt-1.5 w-full rounded-lg border border-zinc-200 bg-white px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-white">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-zinc-700 dark:text-zinc-300">TikTok URL</label>
                        <input type="url" name="social_tiktok" value="{{ old('social_tiktok', $footer['social']['tiktok']) }}" placeholder="https://tiktok.com/@yourhandle" class="mt-1.5 w-full rounded-lg border border-zinc-200 bg-white px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-white">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-zinc-700 dark:text-zinc-300">WhatsApp Number</label>
                        <input type="text" name="social_whatsapp" value="{{ old('social_whatsapp', $footer['social']['whatsapp']) }}" placeholder="8801700000000" class="mt-1.5 w-full rounded-lg border border-zinc-200 bg-white px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-white">
                    </div>
                </div>
            </div>

            <div class="flex justify-end">
                <button type="submit" class="inline-flex items-center gap-2 rounded-lg bg-zinc-950 px-5 py-2.5 text-sm font-semibold text-white hover:bg-zinc-800 dark:bg-white dark:text-zinc-950 dark:hover:bg-zinc-200">
                    <i data-lucide="save" class="h-4 w-4"></i>
                    Save Footer Settings
                </button>
            </div>
        </form>
    </div>
@endsection

