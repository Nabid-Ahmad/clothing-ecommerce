<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\SettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WebsiteCmsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([
            RolePermissionSeeder::class,
            SettingsSeeder::class,
        ]);
    }

    public function test_admin_can_update_header_cms_and_it_renders_on_storefront(): void
    {
        $admin = User::factory()->admin()->create();
        $admin->assignRole('Super Admin');

        $this->actingAs($admin, 'admin')
            ->get(route('admin.cms.header'))
            ->assertOk()
            ->assertSee('Header &amp; Announcement Bar', false);

        $this->actingAs($admin, 'admin')
            ->put(route('admin.cms.header.update'), [
                'site_name' => 'Dhaka Atelier',
                'announcement_enabled' => '1',
                'announcement_items' => ['Eid Special: Free Delivery Nationwide'],
                'announcement_show_track' => '1',
                'announcement_show_phone' => '1',
                'search_placeholder' => 'Find shirts, panjabis, jackets...',
                'header_show_categories_btn' => '1',
                'header_show_account' => '1',
                'header_show_cart' => '1',
                'header_show_category_links' => '1',
                'header_nav_links' => [
                    ['label' => 'Home', 'url' => '/'],
                    ['label' => 'New Drops', 'url' => '/shop'],
                ],
            ])
            ->assertRedirect();

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Dhaka Atelier')
            ->assertSee('Eid Special: Free Delivery Nationwide')
            ->assertSee('Find shirts, panjabis, jackets...')
            ->assertSee('New Drops');
    }

    public function test_admin_can_update_footer_and_homepage_cms(): void
    {
        $admin = User::factory()->admin()->create();
        $admin->assignRole('Super Admin');

        $this->actingAs($admin, 'admin')
            ->put(route('admin.cms.footer.update'), [
                'footer_description' => 'Handpicked fashion crafted for Bangladesh.',
                'footer_newsletter_enabled' => '1',
                'footer_newsletter_placeholder' => 'Enter email for VIP deals',
                'footer_newsletter_button' => 'Join Now',
                'footer_col1_title' => 'Departments',
                'footer_col2_title' => 'Information',
                'footer_col3_title' => 'Account',
                'footer_col4_title' => 'Reach Us',
                'footer_useful_links' => [
                    ['label' => 'Our Story', 'url' => '/about'],
                ],
                'footer_address' => 'Banani, Dhaka 1213',
                'footer_payment_note' => 'bKash · Nagad · COD',
                'social_facebook' => 'https://facebook.com/dhakaatelier',
                'footer_copyright' => '© {year} {site_name}. Dhaka.',
                'footer_bottom_note' => 'Fastest delivery in BD',
            ])
            ->assertRedirect();

        $this->actingAs($admin, 'admin')
            ->put(route('admin.cms.homepage.update'), [
                'hero_show_about_btn' => '1',
                'hero_about_btn_label' => 'Our Story',
                'home_show_trust_strip' => '1',
                'home_show_categories' => '1',
                'home_show_why_choose_us' => '1',
                'home_show_explore' => '1',
                'home_show_reviews' => '1',
                'about_badge' => 'Dhaka Craft Studio',
                'about_hero_title' => 'Modern Apparel',
                'about_hero_highlight' => 'Built to Last.',
                'about_hero_intro' => 'Designed in Dhaka for everyday comfort.',
                'about_story_heading' => 'Crafted with',
                'about_story_accent' => 'Purpose.',
                'about_story_body_1' => 'Every garment goes through strict quality checks.',
                'about_promise_body' => 'Zero hidden fees at your doorstep.',
            ])
            ->assertRedirect();

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Handpicked fashion crafted for Bangladesh.')
            ->assertSee('Banani, Dhaka 1213')
            ->assertSee('Powered by')
            ->assertSee('Nabid Ahmad')
            ->assertSee('https://facebook.com/dhakaatelier', false);

        $this->get(route('pages.about'))
            ->assertOk()
            ->assertSee('Dhaka Craft Studio')
            ->assertSee('Built to Last.')
            ->assertSee('Zero hidden fees at your doorstep.');
    }

    public function test_unauthorized_admin_cannot_access_cms(): void
    {
        $admin = User::factory()->admin()->create();
        $admin->assignRole('Finance & Reports Viewer');

        $this->actingAs($admin, 'admin')
            ->get(route('admin.cms.header'))
            ->assertForbidden();
    }
}
