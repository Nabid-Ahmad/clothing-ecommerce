<?php

namespace App\Enums;

enum BannerPlacement: string
{
    case HeroSlider = 'hero_slider';
    case PromoBanner = 'promo_banner';

    public function label(): string
    {
        return match ($this) {
            self::HeroSlider => 'Home Hero Slider',
            self::PromoBanner => 'Home Promo Banner',
        };
    }

    /**
     * Recommended upload size shown to admins, as [width, height] in pixels.
     *
     * @return array{0: int, 1: int}
     */
    public function recommendedSize(): array
    {
        return match ($this) {
            self::HeroSlider => [1920, 520],
            self::PromoBanner => [1920, 520],
        };
    }
}
