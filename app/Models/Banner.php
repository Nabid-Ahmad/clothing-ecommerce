<?php

namespace App\Models;

use App\Enums\BannerPlacement;
use Database\Factories\BannerFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

#[Fillable([
    'placement',
    'title',
    'highlight',
    'button_label',
    'image_path',
    'image_variants',
    'image_width',
    'image_height',
    'link_url',
    'sort_order',
    'is_active',
])]
class Banner extends Model
{
    /** @use HasFactory<BannerFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'placement' => BannerPlacement::class,
            'image_variants' => 'array',
            'image_width' => 'integer',
            'image_height' => 'integer',
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Active banners for a placement, in display order.
     *
     * @param  Builder<Banner>  $query
     */
    public function scopeLiveFor(Builder $query, BannerPlacement $placement): void
    {
        $query->where('placement', $placement)
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    public function imageUrl(): string
    {
        return $this->publicUrl($this->image_variants['banner'] ?? $this->image_path);
    }

    /**
     * Responsive srcset so phones download the smaller copy of the same image.
     */
    public function imageSrcset(): ?string
    {
        $mobilePath = $this->image_variants['banner_mobile'] ?? null;

        if ($mobilePath === null) {
            return null;
        }

        [$mobileWidth] = config('ecommerce.media.sizes.banner_mobile', [800]);
        $desktopWidth = min($this->image_width ?? 1920, (int) config('ecommerce.media.sizes.banner.0', 1920));

        return "{$this->publicUrl($mobilePath)} {$mobileWidth}w, {$this->imageUrl()} {$desktopWidth}w";
    }

    /**
     * Whether the admin entered text to show on top of the image.
     */
    public function hasOverlayText(): bool
    {
        return filled($this->title) || filled($this->highlight);
    }

    private function publicUrl(string $path): string
    {
        return Storage::disk(config('ecommerce.media.disk', 'public'))->url($path);
    }
}
