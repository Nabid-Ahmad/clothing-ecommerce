<?php

namespace Database\Factories;

use App\Enums\BannerPlacement;
use App\Models\Banner;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Banner>
 */
class BannerFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'placement' => BannerPlacement::HeroSlider,
            'title' => fake()->words(3, true),
            'highlight' => null,
            'button_label' => null,
            'image_path' => 'banners/'.fake()->uuid().'.webp',
            'image_variants' => null,
            'image_width' => 1920,
            'image_height' => 520,
            'link_url' => '/shop',
            'sort_order' => fake()->numberBetween(0, 10),
            'is_active' => true,
        ];
    }

    public function promo(): static
    {
        return $this->state(fn (): array => ['placement' => BannerPlacement::PromoBanner]);
    }

    public function inactive(): static
    {
        return $this->state(fn (): array => ['is_active' => false]);
    }
}
