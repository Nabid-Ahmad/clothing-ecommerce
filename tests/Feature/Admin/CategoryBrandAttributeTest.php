<?php

namespace Tests\Feature\Admin;

use App\Enums\AttributeDisplayType;
use App\Models\Attribute;
use App\Models\Brand;
use App\Models\Category;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CategoryBrandAttributeTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
        $this->admin = User::factory()->admin()->create();
        $this->admin->assignRole('Super Admin');
    }

    public function test_admin_can_crud_nested_categories_with_image_and_seo(): void
    {
        Storage::fake('public');

        $this->actingAs($this->admin, 'admin')
            ->post(route('admin.categories.store'), [
                'name' => 'Men',
                'icon' => 'shirt',
                'is_active' => 1,
                'is_featured' => 1,
                'meta_title' => 'Men Clothing Bangladesh',
                'image' => UploadedFile::fake()->image('men.jpg', 600, 600),
            ])
            ->assertRedirect(route('admin.categories.index'));

        $parent = Category::query()->where('name', 'Men')->firstOrFail();
        $this->assertNotNull($parent->image_path);
        Storage::disk('public')->assertExists($parent->image_path);
        $this->assertSame('Men Clothing Bangladesh', $parent->seoMeta->meta_title);

        // Create child category
        $this->actingAs($this->admin, 'admin')
            ->post(route('admin.categories.store'), [
                'name' => 'Polo Shirts',
                'parent_id' => $parent->id,
                'is_active' => 1,
            ])
            ->assertRedirect(route('admin.categories.index'));

        $child = Category::query()->where('name', 'Polo Shirts')->firstOrFail();
        $this->assertSame($parent->id, $child->parent_id);

        // Prevent circular loop (parent cannot become child of its own child)
        $this->actingAs($this->admin, 'admin')
            ->put(route('admin.categories.update', $parent), [
                'name' => 'Men',
                'parent_id' => $child->id,
                'is_active' => 1,
            ])
            ->assertSessionHasErrors('parent_id');

        // Delete child
        $this->actingAs($this->admin, 'admin')
            ->delete(route('admin.categories.destroy', $child))
            ->assertRedirect(route('admin.categories.index'));

        $this->assertSoftDeleted('categories', ['id' => $child->id]);
    }

    public function test_admin_can_crud_brands_with_logo_and_seo(): void
    {
        Storage::fake('public');

        $this->actingAs($this->admin, 'admin')
            ->post(route('admin.brands.store'), [
                'name' => 'Aarong Studio',
                'description' => 'Heritage modern apparel.',
                'is_active' => 1,
                'logo' => UploadedFile::fake()->image('logo.png', 400, 200),
                'meta_title' => 'Aarong Studio Apparel',
            ])
            ->assertRedirect(route('admin.brands.index'));

        $brand = Brand::query()->where('name', 'Aarong Studio')->firstOrFail();
        $this->assertNotNull($brand->logo_path);
        $this->assertSame('Aarong Studio Apparel', $brand->seoMeta->meta_title);

        $this->actingAs($this->admin, 'admin')
            ->put(route('admin.brands.update', $brand), [
                'name' => 'Aarong Urban',
                'is_active' => 1,
            ])
            ->assertRedirect(route('admin.brands.index'));

        $this->assertSame('Aarong Urban', $brand->fresh()->name);

        $this->actingAs($this->admin, 'admin')
            ->delete(route('admin.brands.destroy', $brand))
            ->assertRedirect(route('admin.brands.index'));

        $this->assertSoftDeleted('brands', ['id' => $brand->id]);
    }

    public function test_admin_can_manage_attributes_and_values(): void
    {
        $this->actingAs($this->admin, 'admin')
            ->post(route('admin.attributes.store'), [
                'name' => 'Color',
                'display_type' => AttributeDisplayType::ColorSwatch->value,
                'is_variation' => 1,
                'is_filterable' => 1,
            ])
            ->assertRedirect(route('admin.attributes.index'));

        $color = Attribute::query()->where('slug', 'color')->firstOrFail();

        $this->actingAs($this->admin, 'admin')
            ->post(route('admin.attributes.values.store', $color), [
                'value' => 'Midnight Black',
                'color_hex' => '#111111',
            ])
            ->assertRedirect(route('admin.attributes.index'));

        $this->assertDatabaseHas('attribute_values', [
            'attribute_id' => $color->id,
            'value' => 'Midnight Black',
            'color_hex' => '#111111',
        ]);
    }

    public function test_all_catalog_admin_index_and_create_pages_render_without_errors(): void
    {
        Category::factory()->create();
        Brand::factory()->create();
        Attribute::factory()->create();

        $this->actingAs($this->admin, 'admin')->get(route('admin.categories.index'))->assertOk();
        $this->actingAs($this->admin, 'admin')->get(route('admin.categories.create'))->assertOk();
        $this->actingAs($this->admin, 'admin')->get(route('admin.brands.index'))->assertOk();
        $this->actingAs($this->admin, 'admin')->get(route('admin.brands.create'))->assertOk();
        $this->actingAs($this->admin, 'admin')->get(route('admin.attributes.index'))->assertOk();
        $this->actingAs($this->admin, 'admin')->get(route('admin.products.index'))->assertOk();
        $this->actingAs($this->admin, 'admin')->get(route('admin.products.create'))->assertOk();
    }
}
