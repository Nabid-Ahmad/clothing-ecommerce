<?php

namespace App\Models;

use App\Enums\ProductStatus;
use App\Enums\ProductType;
use App\Models\Concerns\HasSeoMeta;
use App\Support\Money;
use Carbon\CarbonInterface;
use Database\Factories\ProductFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'category_id',
    'brand_id',
    'product_type',
    'name',
    'slug',
    'sku',
    'barcode',
    'short_description',
    'description',
    'regular_price',
    'sale_price',
    'sale_starts_at',
    'sale_ends_at',
    'cost_price',
    'stock_quantity',
    'low_stock_threshold',
    'track_inventory',
    'allow_backorder',
    'weight_grams',
    'length_cm',
    'width_cm',
    'height_cm',
    'size_guide_json',
    'is_featured',
    'status',
    'published_at',
])]
class Product extends Model
{
    /** @use HasFactory<ProductFactory> */
    use HasFactory, HasSeoMeta, SoftDeletes;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'product_type' => ProductType::class,
            'status' => ProductStatus::class,
            'regular_price' => 'decimal:2',
            'sale_price' => 'decimal:2',
            'cost_price' => 'decimal:2',
            'length_cm' => 'decimal:2',
            'width_cm' => 'decimal:2',
            'height_cm' => 'decimal:2',
            'avg_rating' => 'decimal:2',
            'stock_quantity' => 'integer',
            'low_stock_threshold' => 'integer',
            'weight_grams' => 'integer',
            'track_inventory' => 'boolean',
            'allow_backorder' => 'boolean',
            'is_featured' => 'boolean',
            'size_guide_json' => 'array',
            'sale_starts_at' => 'datetime',
            'sale_ends_at' => 'datetime',
            'published_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Category, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * @return BelongsToMany<Category, $this>
     */
    public function secondaryCategories(): BelongsToMany
    {
        return $this->belongsToMany(Category::class, 'category_product');
    }

    /**
     * @return BelongsTo<Brand, $this>
     */
    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    /**
     * @return HasMany<ProductVariant, $this>
     */
    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class)->orderBy('id');
    }

    /**
     * @return HasMany<ProductReview, $this>
     */
    public function reviews(): HasMany
    {
        return $this->hasMany(ProductReview::class);
    }

    /**
     * @return HasMany<ProductImage, $this>
     */
    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class)->orderByDesc('is_primary')->orderBy('sort_order');
    }

    /**
     * @return HasOne<ProductImage, $this>
     */
    public function primaryImage(): HasOne
    {
        return $this->hasOne(ProductImage::class)->orderByDesc('is_primary')->orderBy('sort_order');
    }

    /**
     * @return BelongsToMany<AttributeValue, $this>
     */
    public function attributeValues(): BelongsToMany
    {
        return $this->belongsToMany(AttributeValue::class, 'product_attribute_values')
            ->withPivot('attribute_id');
    }

    /**
     * @return BelongsToMany<Product, $this>
     */
    public function relatedProducts(): BelongsToMany
    {
        return $this->belongsToMany(self::class, 'product_relations', 'product_id', 'related_product_id')
            ->withPivot(['relation_type', 'sort_order'])
            ->orderByPivot('sort_order');
    }

    /**
     * @return HasMany<StockMovement, $this>
     */
    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class)->latest('created_at');
    }

    public function isSimple(): bool
    {
        return $this->product_type === ProductType::Simple;
    }

    public function isVariable(): bool
    {
        return $this->product_type === ProductType::Variable;
    }

    public function isLowStock(): bool
    {
        return $this->track_inventory && $this->stock_quantity > 0 && $this->stock_quantity <= $this->low_stock_threshold;
    }

    public function isOutOfStock(): bool
    {
        return $this->track_inventory && $this->stock_quantity <= 0;
    }

    /**
     * Whether the optional sale schedule (start/end dates) currently allows a sale price.
     */
    public function isWithinSaleWindow(?CarbonInterface $at = null): bool
    {
        $at ??= now();

        return ($this->sale_starts_at === null || $this->sale_starts_at->lte($at))
            && ($this->sale_ends_at === null || $this->sale_ends_at->gte($at));
    }

    public function isSaleActive(?CarbonInterface $at = null): bool
    {
        $sale = (float) $this->sale_price;

        return $this->sale_price !== null
            && $sale > 0
            && $sale < (float) $this->regular_price
            && $this->isWithinSaleWindow($at);
    }

    /**
     * The single source of truth for what one unit of a simple product costs right now.
     */
    public function effectivePrice(): float
    {
        return Money::round($this->isSaleActive() ? $this->sale_price : $this->regular_price);
    }

    /**
     * Price information for listings and cards. Variable products show the cheapest active variant.
     *
     * @return array{price: float, compare_at: float|null, is_range: bool, discount_percent: int}
     */
    public function priceSummary(): array
    {
        if ($this->isVariable()) {
            $variants = ($this->relationLoaded('variants') ? $this->variants : $this->variants()->get())
                ->where('is_active', true);

            if ($variants->isNotEmpty()) {
                $rows = $variants->map(fn (ProductVariant $variant): array => [
                    'price' => $variant->effectivePrice($this),
                    'regular' => $variant->regularPrice($this),
                ]);

                $cheapest = $rows->sortBy('price')->first();

                return $this->buildPriceSummary(
                    $cheapest['price'],
                    $cheapest['regular'],
                    $rows->pluck('price')->unique()->count() > 1,
                );
            }
        }

        return $this->buildPriceSummary($this->effectivePrice(), Money::round($this->regular_price), false);
    }

    public function discountPercentage(): int
    {
        return $this->priceSummary()['discount_percent'];
    }

    /**
     * SQL expression that mirrors effectivePrice()/variant pricing for filtering and sorting in the database.
     */
    public static function effectivePriceSql(): string
    {
        $now = "'".now()->format('Y-m-d H:i:s')."'";
        $window = "(products.sale_starts_at IS NULL OR products.sale_starts_at <= {$now}) AND (products.sale_ends_at IS NULL OR products.sale_ends_at >= {$now})";

        $simple = "CASE WHEN products.sale_price IS NOT NULL AND products.sale_price > 0 AND products.sale_price < products.regular_price AND {$window} THEN products.sale_price ELSE products.regular_price END";

        $variantRegular = 'COALESCE(pv.regular_price, products.regular_price)';
        $variantSale = 'CASE WHEN pv.sale_price IS NOT NULL THEN pv.sale_price WHEN pv.regular_price IS NULL THEN products.sale_price END';
        $variant = "CASE WHEN ({$variantSale}) IS NOT NULL AND ({$variantSale}) > 0 AND ({$variantSale}) < {$variantRegular} AND {$window} THEN ({$variantSale}) ELSE {$variantRegular} END";

        return "(CASE WHEN products.product_type = 'variable' THEN COALESCE((SELECT MIN({$variant}) FROM product_variants pv WHERE pv.product_id = products.id AND pv.is_active = true AND pv.deleted_at IS NULL), {$simple}) ELSE {$simple} END)";
    }

    /**
     * @return array{price: float, compare_at: float|null, is_range: bool, discount_percent: int}
     */
    private function buildPriceSummary(float $price, float $regular, bool $isRange): array
    {
        $onSale = $regular > 0 && $price < $regular;

        return [
            'price' => $price,
            'compare_at' => $onSale ? $regular : null,
            'is_range' => $isRange,
            'discount_percent' => $onSale ? (int) round((($regular - $price) / $regular) * 100) : 0,
        ];
    }
}
