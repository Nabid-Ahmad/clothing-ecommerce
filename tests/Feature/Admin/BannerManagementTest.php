<?php

namespace Tests\Feature\Admin;

use App\Enums\BannerPlacement;
use App\Models\Banner;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BannerManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
        $this->admin = User::factory()->admin()->create();
        $this->admin->assignRole('Super Admin');
        Storage::fake('public');
    }

    public function test_admin_can_create_banner_with_one_image_that_gets_a_phone_sized_copy(): void
    {
        $this->actingAs($this->admin, 'admin')
            ->post(route('admin.banners.store'), [
                'placement' => BannerPlacement::HeroSlider->value,
                'title' => 'Eid Sale',
                'link_url' => '/shop',
                'sort_order' => 1,
                'is_active' => 1,
                'image' => UploadedFile::fake()->image('hero.jpg', 1920, 520),
            ])
            ->assertRedirect(route('admin.banners.index'));

        $banner = Banner::query()->sole();
        $this->assertSame(BannerPlacement::HeroSlider, $banner->placement);
        $this->assertSame([1920, 520], [$banner->image_width, $banner->image_height]);
        Storage::disk('public')->assertExists($banner->image_variants['banner']);
        Storage::disk('public')->assertExists($banner->image_variants['banner_mobile']);
        $this->assertStringContainsString('800w', (string) $banner->imageSrcset());
    }

    public function test_image_is_required_when_creating_and_link_must_be_safe(): void
    {
        $this->actingAs($this->admin, 'admin')
            ->post(route('admin.banners.store'), [
                'placement' => BannerPlacement::HeroSlider->value,
                'link_url' => 'javascript:alert(1)',
            ])
            ->assertSessionHasErrors(['image', 'link_url']);

        $this->assertDatabaseCount('banners', 0);
    }

    public function test_replacing_image_deletes_old_files(): void
    {
        $this->actingAs($this->admin, 'admin')->post(route('admin.banners.store'), [
            'placement' => BannerPlacement::PromoBanner->value,
            'is_active' => 1,
            'image' => UploadedFile::fake()->image('old.jpg', 1920, 520),
        ]);
        $banner = Banner::query()->sole();
        $oldPaths = [$banner->image_path, ...array_values($banner->image_variants)];

        $this->actingAs($this->admin, 'admin')
            ->put(route('admin.banners.update', $banner), [
                'placement' => BannerPlacement::PromoBanner->value,
                'is_active' => 1,
                'image' => UploadedFile::fake()->image('new.jpg', 1920, 520),
            ])
            ->assertRedirect(route('admin.banners.index'));

        foreach ($oldPaths as $oldPath) {
            Storage::disk('public')->assertMissing($oldPath);
        }
        Storage::disk('public')->assertExists($banner->refresh()->image_path);
    }

    public function test_updating_without_new_image_keeps_current_image(): void
    {
        $banner = Banner::factory()->create(['title' => 'Old Name']);

        $this->actingAs($this->admin, 'admin')
            ->put(route('admin.banners.update', $banner), [
                'placement' => BannerPlacement::HeroSlider->value,
                'title' => 'New Name',
            ])
            ->assertRedirect(route('admin.banners.index'));

        $updated = $banner->refresh();
        $this->assertSame('New Name', $updated->title);
        $this->assertFalse($updated->is_active);
        $this->assertSame($banner->image_path, $updated->image_path);
    }

    public function test_deleting_banner_removes_its_images(): void
    {
        $this->actingAs($this->admin, 'admin')->post(route('admin.banners.store'), [
            'placement' => BannerPlacement::HeroSlider->value,
            'is_active' => 1,
            'image' => UploadedFile::fake()->image('hero.jpg', 1920, 520),
        ]);
        $banner = Banner::query()->sole();

        $this->actingAs($this->admin, 'admin')
            ->delete(route('admin.banners.destroy', $banner))
            ->assertRedirect(route('admin.banners.index'));

        $this->assertModelMissing($banner);
        Storage::disk('public')->assertMissing($banner->image_path);
        Storage::disk('public')->assertMissing($banner->image_variants['banner_mobile']);
    }

    public function test_role_without_banner_permission_is_forbidden(): void
    {
        $orderExecutive = User::factory()->admin()->create();
        $orderExecutive->assignRole('Order & Fulfillment Executive');

        $this->actingAs($orderExecutive, 'admin')
            ->get(route('admin.banners.index'))
            ->assertForbidden();
    }

    public function test_banner_text_saved_in_admin_shows_on_home_page(): void
    {
        $this->actingAs($this->admin, 'admin')
            ->post(route('admin.banners.store'), [
                'placement' => BannerPlacement::HeroSlider->value,
                'title' => 'Premium Fashion',
                'highlight' => 'for a Modern Lifestyle',
                'button_label' => 'Shop Now',
                'link_url' => '/shop',
                'is_active' => 1,
                'image' => UploadedFile::fake()->image('hero.jpg', 1920, 520),
            ])
            ->assertRedirect(route('admin.banners.index'));

        Banner::factory()->promo()->create([
            'title' => 'Winter Sale',
            'highlight' => 'Up to 50% Off',
            'button_label' => 'Grab the Deal',
            'link_url' => '/shop?sort=price_asc',
        ]);

        $this->get(route('home'))
            ->assertOk()
            ->assertSeeInOrder(['Premium Fashion', 'for a Modern Lifestyle', 'Shop Now', 'Winter Sale', 'Up to 50% Off', 'Grab the Deal']);
    }

    public function test_home_page_shows_only_visible_banners_in_order(): void
    {
        Banner::factory()->create(['title' => 'Second Slide', 'sort_order' => 2]);
        Banner::factory()->create(['title' => 'First Slide', 'sort_order' => 1]);
        Banner::factory()->inactive()->create(['title' => 'Hidden Slide']);
        Banner::factory()->promo()->create(['title' => 'Eid Mega Sale']);

        $this->get(route('home'))
            ->assertOk()
            ->assertSeeInOrder(['First Slide', 'Second Slide', 'Eid Mega Sale'])
            ->assertDontSee('Hidden Slide');
    }
}
