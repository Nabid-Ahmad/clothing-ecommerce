<?php

namespace App\Http\Controllers\Admin;

use App\Enums\SettingType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CmsFooterRequest;
use App\Http\Requests\Admin\CmsHeaderRequest;
use App\Http\Requests\Admin\CmsHomepageRequest;
use App\Services\ActivityLogger;
use App\Services\CmsService;
use App\Services\Media\DatabaseMediaStore;
use App\Services\SettingsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Intervention\Image\Laravel\Facades\Image;

class CmsController extends Controller
{
    public function __construct(
        private readonly CmsService $cms,
        private readonly SettingsService $settings,
        private readonly ActivityLogger $activityLogger,
        private readonly DatabaseMediaStore $databaseMedia,
    ) {}

    public function header(): View
    {
        return view('admin.cms.header', [
            'header' => $this->cms->header(),
        ]);
    }

    public function updateHeader(CmsHeaderRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $disk = (string) config('ecommerce.media.disk', 'public');

        $this->settings->set('general', 'site_name', trim((string) $data['site_name']), SettingType::String);

        $currentLogo = $this->settings->get('cms.header_logo_path');

        if ($request->boolean('remove_logo') && is_string($currentLogo) && $currentLogo !== '') {
            Storage::disk($disk)->delete($currentLogo);
            $this->databaseMedia->delete($currentLogo, $disk);
            $this->cms->saveSetting('header_logo_path', '', SettingType::String);
            $currentLogo = null;
        }

        if ($request->hasFile('header_logo')) {
            if (is_string($currentLogo) && $currentLogo !== '') {
                Storage::disk($disk)->delete($currentLogo);
                $this->databaseMedia->delete($currentLogo, $disk);
            }

            $file = $request->file('header_logo');
            $path = 'cms/logo-'.Str::random(10).'.webp';
            $encodedBinary = (string) Image::decodePath($file->getRealPath())
                ->scaleDown(width: 400, height: 120)
                ->encodeUsingFileExtension('webp', quality: 90);

            Storage::disk($disk)->put($path, $encodedBinary);
            $this->databaseMedia->put($path, $encodedBinary, 'image/webp', $disk);
            $this->cms->saveSetting('header_logo_path', $path, SettingType::String);
        }

        $announcements = array_values(array_filter(
            array_map(fn ($v): string => trim((string) $v), (array) ($data['announcement_items'] ?? [])),
            fn (string $v): bool => $v !== '',
        ));

        $navLinks = [];
        foreach ((array) ($data['header_nav_links'] ?? []) as $item) {
            $label = trim((string) ($item['label'] ?? ''));
            $url = trim((string) ($item['url'] ?? ''));
            if ($label !== '' && $url !== '') {
                $navLinks[] = ['label' => $label, 'url' => $url];
            }
        }

        $this->cms->saveSetting('announcement_enabled', $request->boolean('announcement_enabled'), SettingType::Boolean);
        $this->cms->saveSetting('announcement_items', $announcements, SettingType::Json);
        $this->cms->saveSetting('announcement_show_track', $request->boolean('announcement_show_track'), SettingType::Boolean);
        $this->cms->saveSetting('announcement_show_phone', $request->boolean('announcement_show_phone'), SettingType::Boolean);
        $this->cms->saveSetting('search_placeholder', trim((string) $data['search_placeholder']), SettingType::String);
        $this->cms->saveSetting('header_show_categories_btn', $request->has('header_show_categories_btn') ? $request->boolean('header_show_categories_btn') : true, SettingType::Boolean);
        $this->cms->saveSetting('header_show_account', $request->has('header_show_account') ? $request->boolean('header_show_account') : true, SettingType::Boolean);
        $this->cms->saveSetting('header_show_cart', $request->has('header_show_cart') ? $request->boolean('header_show_cart') : true, SettingType::Boolean);
        $this->cms->saveSetting('header_show_category_links', $request->boolean('header_show_category_links'), SettingType::Boolean);
        $this->cms->saveSetting('header_nav_links', $navLinks, SettingType::Json);

        $this->activityLogger->log(
            logName: 'cms',
            event: 'updated',
            description: 'Updated Website CMS Header & Announcement settings',
            causer: $request->user('admin'),
        );

        return back()->with('status', 'Header & Announcement settings saved.');
    }

    public function footer(): View
    {
        return view('admin.cms.footer', [
            'footer' => $this->cms->footer(),
        ]);
    }

    public function updateFooter(CmsFooterRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $usefulLinks = [];
        foreach ((array) ($data['footer_useful_links'] ?? []) as $item) {
            $label = trim((string) ($item['label'] ?? ''));
            $url = trim((string) ($item['url'] ?? ''));
            if ($label !== '' && $url !== '') {
                $usefulLinks[] = ['label' => $label, 'url' => $url];
            }
        }

        $this->cms->saveSetting('footer_description', trim((string) ($data['footer_description'] ?? '')), SettingType::String);
        $this->cms->saveSetting('footer_newsletter_enabled', $request->boolean('footer_newsletter_enabled'), SettingType::Boolean);
        $this->cms->saveSetting('footer_newsletter_placeholder', trim((string) ($data['footer_newsletter_placeholder'] ?? 'Your email for offers & news')), SettingType::String);
        $this->cms->saveSetting('footer_newsletter_button', trim((string) ($data['footer_newsletter_button'] ?? 'Subscribe')), SettingType::String);
        $this->cms->saveSetting('footer_col1_title', trim((string) $data['footer_col1_title']), SettingType::String);
        $this->cms->saveSetting('footer_col2_title', trim((string) $data['footer_col2_title']), SettingType::String);
        $this->cms->saveSetting('footer_col3_title', trim((string) $data['footer_col3_title']), SettingType::String);
        $this->cms->saveSetting('footer_col4_title', trim((string) $data['footer_col4_title']), SettingType::String);
        $this->cms->saveSetting('footer_useful_links', $usefulLinks, SettingType::Json);
        $this->cms->saveSetting('footer_address', trim((string) ($data['footer_address'] ?? '')), SettingType::String);
        $this->cms->saveSetting('footer_payment_note', trim((string) ($data['footer_payment_note'] ?? '')), SettingType::String);
        $this->cms->saveSetting('social_facebook', trim((string) ($data['social_facebook'] ?? '')), SettingType::String);
        $this->cms->saveSetting('social_instagram', trim((string) ($data['social_instagram'] ?? '')), SettingType::String);
        $this->cms->saveSetting('social_youtube', trim((string) ($data['social_youtube'] ?? '')), SettingType::String);
        $this->cms->saveSetting('social_tiktok', trim((string) ($data['social_tiktok'] ?? '')), SettingType::String);
        $this->cms->saveSetting('social_whatsapp', trim((string) ($data['social_whatsapp'] ?? '')), SettingType::String);
        $this->cms->saveSetting('footer_copyright', trim((string) ($data['footer_copyright'] ?? '')), SettingType::String);
        $this->cms->saveSetting('footer_bottom_note', trim((string) ($data['footer_bottom_note'] ?? '')), SettingType::String);

        $this->activityLogger->log(
            logName: 'cms',
            event: 'updated',
            description: 'Updated Website CMS Footer & Social settings',
            causer: $request->user('admin'),
        );

        return back()->with('status', 'Footer & Social settings saved.');
    }

    public function homepage(): View
    {
        return view('admin.cms.homepage', [
            'homepage' => $this->cms->homepage(),
        ]);
    }

    public function updateHomepage(CmsHomepageRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $this->cms->saveSetting('hero_show_about_btn', $request->boolean('hero_show_about_btn'), SettingType::Boolean);
        $this->cms->saveSetting('hero_about_btn_label', trim((string) $data['hero_about_btn_label']), SettingType::String);
        $this->cms->saveSetting('home_show_trust_strip', $request->boolean('home_show_trust_strip'), SettingType::Boolean);
        $this->cms->saveSetting('home_show_categories', $request->boolean('home_show_categories'), SettingType::Boolean);
        $this->cms->saveSetting('home_show_why_choose_us', $request->boolean('home_show_why_choose_us'), SettingType::Boolean);
        $this->cms->saveSetting('home_show_explore', $request->boolean('home_show_explore'), SettingType::Boolean);
        $this->cms->saveSetting('home_show_reviews', $request->boolean('home_show_reviews'), SettingType::Boolean);

        $this->cms->saveSetting('about_badge', trim((string) $data['about_badge']), SettingType::String);
        $this->cms->saveSetting('about_hero_title', trim((string) $data['about_hero_title']), SettingType::String);
        $this->cms->saveSetting('about_hero_highlight', trim((string) $data['about_hero_highlight']), SettingType::String);
        $this->cms->saveSetting('about_hero_intro', trim((string) $data['about_hero_intro']), SettingType::String);
        $this->cms->saveSetting('about_story_heading', trim((string) $data['about_story_heading']), SettingType::String);
        $this->cms->saveSetting('about_story_accent', trim((string) $data['about_story_accent']), SettingType::String);
        $this->cms->saveSetting('about_story_body_1', trim((string) $data['about_story_body_1']), SettingType::String);
        $this->cms->saveSetting('about_story_body_2', trim((string) ($data['about_story_body_2'] ?? '')), SettingType::String);
        $this->cms->saveSetting('about_promise_body', trim((string) $data['about_promise_body']), SettingType::String);

        $this->activityLogger->log(
            logName: 'cms',
            event: 'updated',
            description: 'Updated Website CMS Homepage & About sections',
            causer: $request->user('admin'),
        );

        return back()->with('status', 'Homepage & About Us CMS settings saved.');
    }
}
