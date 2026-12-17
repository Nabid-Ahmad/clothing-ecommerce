<?php

namespace Tests\Feature\Storefront;

use App\Enums\ProductStatus;
use App\Models\Attribute;
use App\Models\AttributeValue;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use Database\Seeders\SettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StorefrontDiscoveryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(SettingsSeeder::class);
    }

    public function test_homepage_renders_published_products_and_featured_categories(): void
    {
        $category = Category::factory()->create(['name' => 'Men Linen', 'is_featured' => true, 'is_active' => true]);
        $published = Product::factory()->published()->create(['name' => 'Relaxed Linen Shirt', 'category_id' => $category->id, 'stock_quantity' => 10]);
        $draft = Product::factory()->create(['name' => 'Secret Draft Coat', 'status' => ProductStatus::Draft]);

        $response = $this->get(route('home'));

        $response->assertOk()
            ->assertSee('Men Linen')
            ->assertSee($published->name)
            ->assertDontSee($draft->name);
    }

    public function test_shop_nested_category_brand_price_attribute_and_search_filters_work(): void
    {
        $parent = Category::factory()->create(['name' => 'Apparel', 'slug' => 'apparel']);
        $child = Category::factory()->create(['name' => 'Shirts', 'slug' => 'shirts', 'parent_id' => $parent->id]);
        $brandA = Brand::factory()->create(['name' => 'Studio Dhaka', 'slug' => 'studio-dhaka']);
        $brandB = Brand::factory()->create(['name' => 'Other Brand', 'slug' => 'other-brand']);

        $sizeAttr = Attribute::factory()->create(['name' => 'Size', 'slug' => 'size', 'is_filterable' => true]);
        $sizeL = AttributeValue::factory()->for($sizeAttr)->create(['value' => 'L', 'slug' => 'l']);

        $match = Product::factory()->published()->variable()->create([
            'name' => 'Oxford White Shirt',
            'category_id' => $child->id,
            'brand_id' => $brandA->id,
            'regular_price' => 1800,
            'stock_quantity' => 12,
        ]);
        $variant = ProductVariant::factory()->for($match)->create(['stock_quantity' => 12]);
        $variant->attributeValues()->attach($sizeL->id, ['attribute_id' => $sizeAttr->id]);

        $other = Product::factory()->published()->create([
            'name' => 'Budget Cap',
            'brand_id' => $brandB->id,
            'regular_price' => 400,
            'stock_quantity' => 5,
        ]);

        // Nested parent category includes child category products
        $this->get(route('shop.category', $parent->slug))
            ->assertOk()
            ->assertSee('Oxford White Shirt')
            ->assertDontSee('Budget Cap');

        // Brand + Price + Attribute filter on /shop
        $this->get(route('shop.index', [
            'brand' => ['studio-dhaka'],
            'min_price' => 1000,
            'max_price' => 2000,
            'attr' => [$sizeL->id],
        ]))
            ->assertOk()
            ->assertSee('Oxford White Shirt')
            ->assertDontSee('Budget Cap');

        // Search
        $this->get(route('shop.search', ['q' => 'Oxford']))
            ->assertOk()
            ->assertSee('Oxford White Shirt')
            ->assertDontSee('Budget Cap');
    }

    public function test_product_details_page_renders_published_product_and_404s_draft(): void
    {
        $published = Product::factory()->published()->create([
            'name' => 'Tailored Chino',
            'regular_price' => 2200,
            'sale_price' => 1760,
            'stock_quantity' => 8,
        ]);

        $draft = Product::factory()->create(['status' => ProductStatus::Draft]);

        $this->get(route('product.show', $published->slug))
            ->assertOk()
            ->assertSee('Tailored Chino')
            ->assertSee('Save 20%');

        // Visiting the homepage afterwards displays Recently Viewed section
        $this->get(route('home'))
            ->assertOk()
            ->assertSeeInOrder(['Recently', 'Viewed', 'Tailored Chino'])
            ->assertSeeInOrder(['Explore Our', 'Collections'])
            ->assertSee('newsletter_email', false);

        $this->get(route('product.show', $draft->slug))->assertNotFound();
    }
}
