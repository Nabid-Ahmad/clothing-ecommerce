<?php

namespace App\Services;

use App\Enums\SettingType;
use Illuminate\Support\Facades\Storage;

class CmsService
{
    public function __construct(private readonly SettingsService $settings) {}

    /**
     * @return array{
     *     site_name: string,
     *     logo_path: ?string,
     *     logo_url: ?string,
     *     announcement_enabled: bool,
     *     announcement_items: list<string>,
     *     announcement_show_track: bool,
     *     announcement_show_phone: bool,
     *     search_placeholder: string,
     *     show_categories_btn: bool,
     *     show_account: bool,
     *     show_cart: bool,
     *     show_category_links: bool,
     *     nav_links: list<array{label: string, url: string}>
     * }
     */
    public function header(): array
    {
        $siteName = (string) $this->settings->get('general.site_name', config('app.name', 'Atelier BD'));
        $freeThreshold = (int) $this->settings->get('shipping.free_shipping_threshold', 2500);
        $logoPath = $this->stringOrNull('cms.header_logo_path');
        $disk = (string) config('ecommerce.media.disk', 'public');

        $defaultAnnouncements = [
            'Free delivery on orders over ৳'.number_format($freeThreshold),
            '100% Authentic Products',
            'Cash on Delivery Across Bangladesh',
            'Easy Exchange & Returns',
        ];

        $storedAnnouncements = $this->settings->get('cms.announcement_items');
        $announcements = is_array($storedAnnouncements)
            ? array_values(array_filter(array_map(fn ($v): string => trim((string) $v), $storedAnnouncements), fn ($v): bool => $v !== ''))
            : $defaultAnnouncements;

        $defaultNavLinks = [
            ['label' => 'Home', 'url' => '/'],
            ['label' => 'Shop', 'url' => '/shop'],
            ['label' => 'About Us', 'url' => '/about'],
            ['label' => 'Track Order', 'url' => '/track-order'],
        ];

        $storedNav = $this->settings->get('cms.header_nav_links');
        $navLinks = is_array($storedNav) ? $this->normalizeLinks($storedNav) : $defaultNavLinks;

        return [
            'site_name' => $siteName,
            'logo_path' => $logoPath,
            'logo_url' => $logoPath !== null ? Storage::disk($disk)->url($logoPath) : null,
            'announcement_enabled' => (bool) $this->settings->get('cms.announcement_enabled', true),
            'announcement_items' => $announcements !== [] ? $announcements : $defaultAnnouncements,
            'announcement_show_track' => (bool) $this->settings->get('cms.announcement_show_track', true),
            'announcement_show_phone' => (bool) $this->settings->get('cms.announcement_show_phone', true),
            'search_placeholder' => (string) $this->settings->get('cms.search_placeholder', 'Search for products, brands, categories...'),
            'show_categories_btn' => (bool) $this->settings->get('cms.header_show_categories_btn', true),
            'show_account' => (bool) $this->settings->get('cms.header_show_account', true),
            'show_cart' => (bool) $this->settings->get('cms.header_show_cart', true),
            'show_category_links' => (bool) $this->settings->get('cms.header_show_category_links', true),
            'nav_links' => $navLinks,
        ];
    }

    /**
     * @return array{
     *     description: string,
     *     newsletter_enabled: bool,
     *     newsletter_placeholder: string,
     *     newsletter_button: string,
     *     col1_title: string,
     *     col2_title: string,
     *     col3_title: string,
     *     col4_title: string,
     *     useful_links: list<array{label: string, url: string}>,
     *     address: string,
     *     payment_note: string,
     *     social: array{facebook: string, instagram: string, youtube: string, tiktok: string, whatsapp: string},
     *     copyright: string,
     *     bottom_note: string
     * }
     */
    public function footer(): array
    {
        $siteName = (string) $this->settings->get('general.site_name', config('app.name', 'Atelier BD'));

        $defaultUsefulLinks = [
            ['label' => 'About Us', 'url' => '/about'],
            ['label' => 'Track Your Order', 'url' => '/track-order'],
            ['label' => 'Shipping & Returns', 'url' => '/shipping-returns'],
            ['label' => 'Privacy Policy', 'url' => '/privacy-policy'],
            ['label' => 'Terms & Conditions', 'url' => '/terms'],
        ];

        $storedUseful = $this->settings->get('cms.footer_useful_links');
        $usefulLinks = is_array($storedUseful) ? $this->normalizeLinks($storedUseful) : $defaultUsefulLinks;

        $rawCopyright = (string) $this->settings->get(
            'cms.footer_copyright',
            '© {year} {site_name}. All rights reserved.',
        );

        return [
            'description' => (string) $this->settings->get(
                'cms.footer_description',
                (string) $this->settings->get('seo.default_meta_description', 'Premium apparel for everyday life — authentic products, honest prices and doorstep delivery across Bangladesh.'),
            ),
            'newsletter_enabled' => (bool) $this->settings->get('cms.footer_newsletter_enabled', true),
            'newsletter_placeholder' => (string) $this->settings->get('cms.footer_newsletter_placeholder', 'Your email for offers & news'),
            'newsletter_button' => (string) $this->settings->get('cms.footer_newsletter_button', 'Subscribe'),
            'col1_title' => (string) $this->settings->get('cms.footer_col1_title', 'Categories'),
            'col2_title' => (string) $this->settings->get('cms.footer_col2_title', 'Useful Links'),
            'col3_title' => (string) $this->settings->get('cms.footer_col3_title', 'My Account'),
            'col4_title' => (string) $this->settings->get('cms.footer_col4_title', 'Contact Us'),
            'useful_links' => $usefulLinks,
            'address' => (string) $this->settings->get('cms.footer_address', 'Dhaka, Bangladesh'),
            'payment_note' => (string) $this->settings->get('cms.footer_payment_note', 'Cash on Delivery · BDT (৳)'),
            'social' => [
                'facebook' => (string) $this->settings->get('cms.social_facebook', ''),
                'instagram' => (string) $this->settings->get('cms.social_instagram', ''),
                'youtube' => (string) $this->settings->get('cms.social_youtube', ''),
                'tiktok' => (string) $this->settings->get('cms.social_tiktok', ''),
                'whatsapp' => (string) $this->settings->get('cms.social_whatsapp', ''),
            ],
            'copyright' => str_replace(['{year}', '{site_name}'], [date('Y'), $siteName], $rawCopyright),
            'raw_copyright' => $rawCopyright,
            'bottom_note' => (string) $this->settings->get('cms.footer_bottom_note', 'Nationwide delivery across Bangladesh'),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function homepage(): array
    {
        $siteName = (string) $this->settings->get('general.site_name', config('app.name', 'Atelier BD'));

        return [
            'hero_show_about_btn' => (bool) $this->settings->get('cms.hero_show_about_btn', true),
            'hero_about_btn_label' => (string) $this->settings->get('cms.hero_about_btn_label', 'About Us'),
            'show_trust_strip' => (bool) $this->settings->get('cms.home_show_trust_strip', true),
            'show_categories' => (bool) $this->settings->get('cms.home_show_categories', true),
            'show_why_choose_us' => (bool) $this->settings->get('cms.home_show_why_choose_us', true),
            'show_explore' => (bool) $this->settings->get('cms.home_show_explore', true),
            'show_reviews' => (bool) $this->settings->get('cms.home_show_reviews', true),
            'about_badge' => (string) $this->settings->get('cms.about_badge', 'Our Story · Bangladesh'),
            'about_hero_title' => (string) $this->settings->get('cms.about_hero_title', 'Refined Wardrobe Essentials'),
            'about_hero_highlight' => (string) $this->settings->get('cms.about_hero_highlight', 'Crafted for Everyday Living.'),
            'about_hero_intro' => (string) $this->settings->get(
                'cms.about_hero_intro',
                "{$siteName} is a Bangladesh-based online clothing destination built around breathable fabrics, thoughtful tailoring, and transparent pricing — delivered straight to your doorstep across all 64 districts.",
            ),
            'about_story_heading' => (string) $this->settings->get('cms.about_story_heading', 'Honest Clothing,'),
            'about_story_accent' => (string) $this->settings->get('cms.about_story_accent', 'Made Simple.'),
            'about_story_body_1' => (string) $this->settings->get(
                'cms.about_story_body_1',
                "We started {$siteName} with a straightforward belief: great apparel shouldn't come with inflated markups or confusing checkout surprises. From breathable daily staples to occasion wear, every piece in our catalog is selected for fabric feel, durability, and fit in Bangladesh's climate.",
            ),
            'about_story_body_2' => (string) $this->settings->get(
                'cms.about_story_body_2',
                'Whether you are shopping from Dhaka, Chattogram, Sylhet, Rajshahi, or anywhere else in the country, we pack every order with care and keep you updated at every step until delivery.',
            ),
            'about_promise_body' => (string) $this->settings->get(
                'cms.about_promise_body',
                'The price you see on a product is the price you pay for it. Delivery charges and any coupon discount are shown clearly before you place your order — you pay nothing extra at the door.',
            ),
        ];
    }

    public function saveSetting(string $key, mixed $value, SettingType $type = SettingType::String): void
    {
        $this->settings->set('cms', $key, $value, $type);
    }

    /**
     * @param  array<int, mixed>  $items
     * @return list<array{label: string, url: string}>
     */
    private function normalizeLinks(array $items): array
    {
        $links = [];

        foreach ($items as $item) {
            if (! is_array($item)) {
                continue;
            }

            $label = trim((string) ($item['label'] ?? ''));
            $url = trim((string) ($item['url'] ?? ''));

            if ($label === '' || $url === '') {
                continue;
            }

            // Allow only relative paths or http(s) URLs to prevent javascript: XSS links
            if (! str_starts_with($url, '/') && ! str_starts_with($url, 'http://') && ! str_starts_with($url, 'https://')) {
                $url = '/'.ltrim($url, '/');
            }

            $links[] = ['label' => $label, 'url' => $url];
        }

        return $links;
    }

    private function stringOrNull(string $key): ?string
    {
        $val = trim((string) $this->settings->get($key, ''));

        return $val !== '' ? $val : null;
    }
}
