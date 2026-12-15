<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

#[Fillable([
    'product_id',
    'variant_id',
    'path',
    'variants_json',
    'alt_text',
    'width',
    'height',
    'sort_order',
    'is_primary',
])]
class ProductImage extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'variants_json' => 'array',
            'width' => 'integer',
            'height' => 'integer',
            'sort_order' => 'integer',
            'is_primary' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<Product, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * @return BelongsTo<ProductVariant, $this>
     */
    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'variant_id');
    }

    public function url(?string $size = null): string
    {
        $disk = (string) config('ecommerce.media.disk', 'public');
        $targetPath = $size !== null && isset($this->variants_json[$size])
            ? $this->variants_json[$size]
            : $this->path;

        return Storage::disk($disk)->url($targetPath);
    }
}
