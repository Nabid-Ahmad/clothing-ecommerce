<?php

namespace Tests\Feature\Storefront;

use App\Models\Product;
use Database\Seeders\SettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SitePagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_policy_pages_render(): void
    {
        $this->seed(SettingsSeeder::class);

        foreach (['pages.about', 'pages.shipping', 'pages.privacy', 'pages.terms'] as $name) {
            $this->get(route($name))->assertOk()->assertSee('Contact');
        }
    }

    public function test_sitemap_lists_published_products_only_and_robots_blocks_private_areas(): void
    {
        $this->seed(SettingsSeeder::class);
        $live = Product::factory()->published()->create();
        $draft = Product::factory()->create();

        $this->get(route('sitemap'))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/xml')
            ->assertSee(route('product.show', $live->slug), false)
            ->assertDontSee(route('product.show', $draft->slug), false);

        $this->get(route('robots'))
            ->assertOk()
            ->assertSee('Disallow: /admin')
            ->assertSee('Sitemap: '.route('sitemap'));
    }

    public function test_unknown_pages_show_the_branded_404(): void
    {
        $this->get('/definitely-not-a-page')->assertNotFound()->assertSee('Page not found');
    }
}
