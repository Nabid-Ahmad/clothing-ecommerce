<?php

namespace App\Models;

use App\Support\Money;
use Database\Factories\ProductVariantFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'product_id',
    'sku',
    'barcode',
    'name',
    'regular_price',
    'sale_price',
    'cost_price',
    'stock_quantity',
    'low_stock_threshold',
    'weight_grams',
    'is_active',
    'is_default',
])]
class ProductVariant extends Model
{
    /** @use HasFactory<ProductVariantFactory> */
    use HasFactory, SoftDeletes;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'regular_price' => 'decimal:2',
            'sale_price' => 'decimal:2',
            'cost_price' => 'decimal:2',
            'stock_quantity' => 'integer',
            'low_stock_threshold' => 'integer',
            'weight_grams' => 'integer',
            'is_active' => 'boolean',
            'is_default' => 'boolean',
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
     * @return BelongsToMany<AttributeValue, $this>
     */
    public function attributeValues(): BelongsToMany
    {
        return $this->belongsToMany(AttributeValue::class, 'product_variant_attribute_values')
            ->withPivot('attribute_id');
    }

    /**
     * @return HasMany<ProductImage, $this>
     */
    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class, 'variant_id')->orderBy('sort_order');
    }

    /**
     * @return HasMany<StockMovement, $this>
     */
    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class)->latest('created_at');
    }

    public function isLowStock(): bool
    {
        return $this->stock_quantity > 0 && $this->stock_quantity <= $this->low_stock_threshold;
    }

    public function isOutOfStock(): bool
    {
        return $this->stock_quantity <= 0;
    }

    /**
     * Regular price of this variant, falling back to the parent product when not overridden.
     */
    public function regularPrice(?Product $product = null): float
    {
        return Money::round($this->regular_price ?? $product?->regular_price ?? 0);
    }

    /**
     * Sale price in effect for this variant (its own, or the product's when the variant inherits the base price).
     */
    private function salePrice(?Product $product): ?float
    {
        if ($this->sale_price !== null) {
            return (float) $this->sale_price;
        }

        if ($this->regular_price === null && $product?->sale_price !== null) {
            return (float) $product->sale_price;
        }

        return null;
    }

    /**
     * The single source of truth for what one unit of this variant costs right now.
     * The parent product's sale schedule (start/end dates) governs variant sales too.
     */
    public function effectivePrice(?Product $fallbackProduct = null): float
    {
        $regular = $this->regularPrice($fallbackProduct);
        $sale = $this->salePrice($fallbackProduct);

        if ($sale !== null && $sale > 0 && $sale < $regular && ($fallbackProduct === null || $fallbackProduct->isWithinSaleWindow())) {
            return Money::round($sale);
        }

        return $regular;
    }
}
