<?php

namespace Database\Factories;

use App\Enums\AttributeDisplayType;
use App\Models\Attribute;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Attribute>
 */
class AttributeFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = ucfirst(fake()->unique()->word());

        return [
            'name' => $name,
            'slug' => Str::slug($name).'-'.fake()->unique()->numberBetween(10, 999),
            'display_type' => AttributeDisplayType::Select,
            'is_variation' => true,
            'is_filterable' => true,
            'sort_order' => 0,
        ];
    }
}
