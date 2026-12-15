<?php

namespace Database\Factories;

use App\Enums\ProductStatus;
use App\Enums\ProductType;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = ucwords(fake()->words(3, true));

        return [
            'category_id' => Category::factory(),
            'brand_id' => Brand::factory(),
            'product_type' => ProductType::Simple,
            'name' => $name,
            'slug' => Str::slug($name).'-'.fake()->unique()->numberBetween(1000, 9999),
            'sku' => 'SKU-'.strtoupper(Str::random(8)),
            'barcode' => fake()->optional()->ean13(),
            'short_description' => fake()->sentence(),
            'description' => fake()->paragraphs(2, true),
            'regular_price' => fake()->randomFloat(2, 500, 4500),
            'sale_price' => null,
            'cost_price' => fake()->randomFloat(2, 250, 2000),
            'stock_quantity' => 0,
            'low_stock_threshold' => 5,
            'track_inventory' => true,
            'allow_backorder' => false,
            'weight_grams' => 300,
            'is_featured' => false,
            'status' => ProductStatus::Draft,
            'published_at' => null,
        ];
    }

    public function variable(): static
    {
        return $this->state(fn (array $attributes): array => [
            'product_type' => ProductType::Variable,
        ]);
    }

    public function published(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => ProductStatus::Published,
            'published_at' => now(),
        ]);
    }
}
