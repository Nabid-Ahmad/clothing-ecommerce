<?php

namespace Database\Factories;

use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<ProductVariant>
 */
class ProductVariantFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'product_id' => Product::factory()->variable(),
            'sku' => 'VAR-'.strtoupper(Str::random(8)),
            'barcode' => null,
            'name' => fake()->randomElement(['Black / M', 'White / L', 'Navy / XL']),
            'regular_price' => 1490.00,
            'sale_price' => null,
            'cost_price' => 750.00,
            'stock_quantity' => 0,
            'low_stock_threshold' => 5,
            'weight_grams' => 280,
            'is_active' => true,
            'is_default' => false,
        ];
    }
}
