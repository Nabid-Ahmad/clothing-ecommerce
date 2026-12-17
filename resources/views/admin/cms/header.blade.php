@extends('layouts.admin')

@section('title', 'Website CMS — Header & Navigation')
@section('breadcrumb', 'Website CMS / Header & Nav')

@section('content')
    <div
        class="mx-auto max-w-4xl space-y-6"
        x-data="{
            announcements: @js($header['announcement_items']),
            navLinks: @js($header['nav_links']),
            logoPreview: @js($header['logo_url']),
            logoInfo: '',
            addAnnouncement() { this.announcements.push(''); },
            removeAnnouncement(i) { this.announcements.splice(i, 1); },
            addNavLink() { this.navLinks.push({ label: '', url: '/' }); },
            removeNavLink(i) { this.navLinks.splice(i, 1); },
            async handleLogoChange(event) {
                const input = event.target;
                const file = input.files && input.files[0];
                if (!file) return;

                this.logoPreview = URL.createObjectURL(file);

                // Auto-resize & compress in browser if file > 500KB or larger than 600x200
                try {
                    const img = await new Promise((resolve, reject) => {
                        const el = new Image();
                        el.onload = () => resolve(el);
                        el.onerror = reject;
                        el.src = URL.createObjectURL(file);
                    });

                    const maxW = 480;
                    const maxH = 160;
                    const scale = Math.min(1, maxW / img.width, maxH / img.height);
                    const targetW = Math.max(1, Math.round(img.width * scale));
                    const targetH = Math.max(1, Math.round(img.height * scale));

                    if (scale < 1 || file.size > 500 * 1024) {
                        const canvas = document.createElement('canvas');
                        canvas.width = targetW;
                        canvas.height = targetH;
                        const ctx = canvas.getContext('2d');
                        ctx.clearRect(0, 0, targetW, targetH);
                        ctx.drawImage(img, 0, 0, targetW, targetH);

                        const blob = await new Promise((resolve) =>
                            canvas.toBlob((b) => resolve(b), 'image/webp', 0.9)
                        ) || await new Promise((resolve) =>
                            canvas.toBlob((b) => resolve(b), 'image/png')
                        );

                        if (blob) {
                            const ext = blob.type === 'image/webp' ? 'webp' : 'png';
                            const compressed = new File([blob], `logo.${ext}`, { type: blob.type });
                            const dt = new DataTransfer();
                            dt.items.add(compressed);
                            input.files = dt.files;
                            this.logoPreview = URL.createObjectURL(compressed);
                            this.logoInfo = `Auto-compressed to ${targetW}×${targetH}px (${Math.max(1, Math.round(compressed.size / 1024))} KB)`;
                            return;
                        }
                    }

                    this.logoInfo = `${img.width}×${img.height}px (${Math.max(1, Math.round(file.size / 1024))} KB)`;
                } catch (e) {
                    this.logoInfo = '';
                }
            }
        }"
    >
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight text-zinc-950 dark:text-white">Header &amp; Announcement Bar</h1>
                <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">Manage your store logo, top announcement bar, search placeholder, and navigation menu.</p>
            </div>
            <a href="{{ route('home') }}" target="_blank" class="inline-flex items-center gap-2 rounded-lg border border-zinc-200 bg-white px-3.5 py-2 text-xs font-medium text-zinc-700 hover:bg-zinc-50 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-200">
                <i data-lucide="external-link" class="h-3.5 w-3.5"></i>
                Preview Site
            </a>
        </div>

        <form method="POST" action="{{ route('admin.cms.header.update') }}" enctype="multipart/form-data" class="space-y-6">
            @csrf
            @method('PUT')

            {{-- 1. Brand & Logo --}}
            <div class="rounded-xl border border-zinc-200 bg-white p-6 dark:border-zinc-800 dark:bg-zinc-900">
                <h2 class="text-sm font-semibold text-zinc-950 dark:text-white">Brand Name &amp; Logo</h2>
                <p class="mt-0.5 text-xs text-zinc-500 dark:text-zinc-400">If no logo image is uploaded, your Store Name is displayed automatically.</p>

                <div class="mt-5 grid grid-cols-1 gap-5 md:grid-cols-2">
                    <div>
                        <label for="site_name" class="block text-xs font-medium text-zinc-700 dark:text-zinc-300">Store / Brand Name</label>
                        <input
                            id="site_name"
                            type="text"
                            name="site_name"
                            value="{{ old('site_name', $header['site_name']) }}"
                            required
                            class="mt-1.5 w-full rounded-lg border border-zinc-200 bg-white px-3.5 py-2 text-sm text-zinc-900 focus:border-zinc-900 focus:outline-none dark:border-zinc-700 dark:bg-zinc-950 dark:text-white"
                        >
                        <p class="mt-1.5 text-[11px] text-zinc-400">Shown in header, footer, invoices, and browser tab title.</p>
                    </div>

                    <div>
                        <div class="flex items-center justify-between">
                            <label for="header_logo" class="block text-xs font-medium text-zinc-700 dark:text-zinc-300">Header Logo Image</label>
                            <span class="rounded-md bg-zinc-100 px-2 py-0.5 text-[11px] font-medium text-zinc-600 dark:bg-zinc-800 dark:text-zinc-300">
                                Recommended: 320 × 80 px
                            </span>
                        </div>

                        <div class="mt-1.5 rounded-lg border border-dashed border-zinc-300 bg-zinc-50/70 p-3 dark:border-zinc-700 dark:bg-zinc-950/60">
                            <div class="flex items-center gap-3">
                                <template x-if="logoPreview">
                                    <img :src="logoPreview" alt="Logo preview" class="h-10 max-w-[140px] rounded border border-zinc-200 bg-white object-contain p-1 dark:border-zinc-700 dark:bg-zinc-900">
                                </template>
                                <input
                                    id="header_logo"
                                    type="file"
                                    name="header_logo"
                                    accept="image/png,image/jpeg,image/webp"
                                    data-custom-compress="true"
                                    @change="handleLogoChange($event)"
                                    class="block w-full text-xs text-zinc-600 file:mr-3 file:rounded-lg file:border-0 file:bg-zinc-900 file:px-3 file:py-1.5 file:text-xs font-medium file:font-semibold file:text-white hover:file:bg-zinc-700 dark:text-zinc-300 dark:file:bg-white dark:file:text-zinc-950"
                                >
                            </div>
                            <p x-show="logoInfo" x-text="logoInfo" class="mt-2 text-[11px] font-semibold text-emerald-600 dark:text-emerald-400"></p>
                            <p class="mt-1.5 text-[11px] text-zinc-500 dark:text-zinc-400">
                                Transparent <strong>PNG / WebP</strong> · Large images are auto-resized &amp; compressed before upload.
                            </p>
                        </div>

                        @if ($header['logo_path'])
                            <label class="mt-2 inline-flex cursor-pointer items-center gap-2 text-xs text-rose-600 dark:text-rose-400">
                                <input type="checkbox" name="remove_logo" value="1" class="h-3.5 w-3.5 rounded border-zinc-300">
                                <span>Remove uploaded logo (use text name)</span>
                            </label>
                        @endif
                    </div>
                </div>
            </div>

            {{-- 2. Top Announcement Bar --}}
            <div class="rounded-xl border border-zinc-200 bg-white p-6 dark:border-zinc-800 dark:bg-zinc-900">
                <div class="flex items-center justify-between gap-4">
                    <div>
                        <h2 class="text-sm font-semibold text-zinc-950 dark:text-white">Top Announcement Bar</h2>
                        <p class="mt-0.5 text-xs text-zinc-500 dark:text-zinc-400">Scrolling green bar at the very top of your website.</p>
                    </div>
                    <label class="inline-flex cursor-pointer items-center gap-2 rounded-lg border border-zinc-200 px-3 py-1.5 text-xs font-medium text-zinc-700 dark:border-zinc-700 dark:text-zinc-300">
                        <input type="checkbox" name="announcement_enabled" value="1" @checked(old('announcement_enabled', $header['announcement_enabled'])) class="h-4 w-4 rounded border-zinc-300">
                        <span>Show Bar</span>
                    </label>
                </div>

                <div class="mt-5 space-y-2.5">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-medium text-zinc-700 dark:text-zinc-300">Scrolling Offers / Messages</span>
                        <button type="button" @click="addAnnouncement()" class="inline-flex items-center gap-1 rounded-lg border border-zinc-200 px-2.5 py-1 text-xs font-medium text-zinc-700 hover:bg-zinc-50 dark:border-zinc-700 dark:text-zinc-300 dark:hover:bg-zinc-800">
                            <i data-lucide="plus" class="h-3.5 w-3.5"></i> Add Message
                        </button>
                    </div>

                    <template x-for="(msg, index) in announcements" :key="index">
                        <div class="flex items-center gap-2">
                            <input
                                type="text"
                                :name="`announcement_items[${index}]`"
                                x-model="announcements[index]"
                                placeholder="e.g. Free delivery on orders over ৳2,500"
                                class="flex-1 rounded-lg border border-zinc-200 bg-white px-3.5 py-2 text-sm text-zinc-900 focus:border-zinc-900 focus:outline-none dark:border-zinc-700 dark:bg-zinc-950 dark:text-white"
                            >
                            <button type="button" @click="removeAnnouncement(index)" class="rounded-lg border border-zinc-200 p-2 text-zinc-400 hover:border-rose-200 hover:bg-rose-50 hover:text-rose-600 dark:border-zinc-700 dark:hover:bg-rose-950/40" aria-label="Remove message">
                                <i data-lucide="trash-2" class="h-4 w-4"></i>
                            </button>
                        </div>
                    </template>
                </div>

                <div class="mt-4 flex flex-wrap gap-6 border-t border-zinc-100 pt-4 dark:border-zinc-800">
                    <label class="inline-flex cursor-pointer items-center gap-2 text-xs font-medium text-zinc-700 dark:text-zinc-300">
                        <input type="checkbox" name="announcement_show_track" value="1" @checked(old('announcement_show_track', $header['announcement_show_track'])) class="h-4 w-4 rounded border-zinc-300">
                        <span>Show "Track Order" link</span>
                    </label>
                    <label class="inline-flex cursor-pointer items-center gap-2 text-xs font-medium text-zinc-700 dark:text-zinc-300">
                        <input type="checkbox" name="announcement_show_phone" value="1" @checked(old('announcement_show_phone', $header['announcement_show_phone'])) class="h-4 w-4 rounded border-zinc-300">
                        <span>Show Support Phone</span>
                    </label>
                </div>
            </div>

            {{-- 3. Search & Navigation Menu --}}
            <div class="rounded-xl border border-zinc-200 bg-white p-6 dark:border-zinc-800 dark:bg-zinc-900">
                <h2 class="text-sm font-semibold text-zinc-950 dark:text-white">Search &amp; Navigation Menu</h2>
                <p class="mt-0.5 text-xs text-zinc-500 dark:text-zinc-400">Customize the search box text and links shown in the sticky navigation bar.</p>

                <div class="mt-5 grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label for="search_placeholder" class="block text-xs font-medium text-zinc-700 dark:text-zinc-300">Search Bar Placeholder</label>
                        <input
                            id="search_placeholder"
                            type="text"
                            name="search_placeholder"
                            value="{{ old('search_placeholder', $header['search_placeholder']) }}"
                            required
                            class="mt-1.5 w-full rounded-lg border border-zinc-200 bg-white px-3.5 py-2 text-sm text-zinc-900 focus:border-zinc-900 focus:outline-none dark:border-zinc-700 dark:bg-zinc-950 dark:text-white"
                        >
                    </div>
                    <div class="flex items-end pb-1">
                        <label class="inline-flex cursor-pointer items-center gap-2 text-xs font-medium text-zinc-700 dark:text-zinc-300">
                            <input type="checkbox" name="header_show_category_links" value="1" @checked(old('header_show_category_links', $header['show_category_links'])) class="h-4 w-4 rounded border-zinc-300">
                            <span>Auto-show top 4 Categories in menu bar</span>
                        </label>
                    </div>
                </div>

                <div class="mt-5 space-y-2.5 border-t border-zinc-100 pt-5 dark:border-zinc-800">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-medium text-zinc-700 dark:text-zinc-300">Menu Links</span>
                        <button type="button" @click="addNavLink()" class="inline-flex items-center gap-1 rounded-lg border border-zinc-200 px-2.5 py-1 text-xs font-medium text-zinc-700 hover:bg-zinc-50 dark:border-zinc-700 dark:text-zinc-300 dark:hover:bg-zinc-800">
                            <i data-lucide="plus" class="h-3.5 w-3.5"></i> Add Link
                        </button>
                    </div>

                    <template x-for="(link, idx) in navLinks" :key="idx">
                        <div class="grid grid-cols-1 gap-2 sm:grid-cols-12">
                            <input
                                type="text"
                                :name="`header_nav_links[${idx}][label]`"
                                x-model="navLinks[idx].label"
                                placeholder="Menu Name (e.g. Home)"
                                class="rounded-lg border border-zinc-200 bg-white px-3 py-2 text-sm text-zinc-900 sm:col-span-5 dark:border-zinc-700 dark:bg-zinc-950 dark:text-white"
                            >
                            <input
                                type="text"
                                :name="`header_nav_links[${idx}][url]`"
                                x-model="navLinks[idx].url"
                                placeholder="Link (e.g. /shop)"
                                class="rounded-lg border border-zinc-200 bg-white px-3 py-2 text-sm text-zinc-900 sm:col-span-6 dark:border-zinc-700 dark:bg-zinc-950 dark:text-white"
                            >
                            <button type="button" @click="removeNavLink(idx)" class="flex items-center justify-center rounded-lg border border-zinc-200 p-2 text-zinc-400 hover:border-rose-200 hover:bg-rose-50 hover:text-rose-600 sm:col-span-1 dark:border-zinc-700 dark:hover:bg-rose-950/40" aria-label="Remove link">
                                <i data-lucide="trash-2" class="h-4 w-4"></i>
                            </button>
                        </div>
                    </template>
                </div>
            </div>

            <div class="flex justify-end">
                <button type="submit" class="inline-flex items-center gap-2 rounded-lg bg-zinc-950 px-5 py-2.5 text-sm font-semibold text-white hover:bg-zinc-800 dark:bg-white dark:text-zinc-950 dark:hover:bg-zinc-200">
                    <i data-lucide="save" class="h-4 w-4"></i>
                    Save Changes
                </button>
            </div>
        </form>
    </div>
@endsection
