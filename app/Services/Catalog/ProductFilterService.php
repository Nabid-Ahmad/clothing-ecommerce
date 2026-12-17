<?php

namespace App\Services\Catalog;

use App\Enums\ProductStatus;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

class ProductFilterService
{
    /**
     * @param  array<string, mixed>  $filters
     * @return LengthAwarePaginator<int, Product>
     */
    public function filter(array $filters, ?Category $category = null, ?int $brandId = null, int $perPage = 12): LengthAwarePaginator
    {
        $query = Product::query()
            ->where('status', ProductStatus::Published)
            ->with([
                'category:id,name,slug',
                'brand:id,name,slug',
                'images',
                'variants' => fn ($q) => $q->where('is_active', true),
            ]);

        if ($category !== null) {
            $categoryIds = $this->descendantCategoryIds($category);
            $query->where(function (Builder $q) use ($categoryIds): void {
                $q->whereIn('category_id', $categoryIds)
                    ->orWhereHas('secondaryCategories', fn (Builder $sq) => $sq->whereIn('categories.id', $categoryIds));
            });
        } elseif (! empty($filters['category'])) {
            $selectedCat = Category::query()->where('slug', $filters['category'])->where('is_active', true)->first();
            if ($selectedCat !== null) {
                $categoryIds = $this->descendantCategoryIds($selectedCat);
                $query->where(function (Builder $q) use ($categoryIds): void {
                    $q->whereIn('category_id', $categoryIds)
                        ->orWhereHas('secondaryCategories', fn (Builder $sq) => $sq->whereIn('categories.id', $categoryIds));
                });
            }
        }

        if ($brandId !== null) {
            $query->where('brand_id', $brandId);
        } elseif (! empty($filters['brand'])) {
            $brandSlugs = is_array($filters['brand']) ? $filters['brand'] : [$filters['brand']];
            $query->whereHas('brand', fn (Builder $q) => $q->whereIn('slug', $brandSlugs));
        }

        if (! empty($filters['q'])) {
            $term = trim((string) $filters['q']);
            $query->where(function (Builder $q) use ($term): void {
                $q->where('name', 'like', "%{$term}%")
                    ->orWhere('sku', 'like', "%{$term}%")
                    ->orWhere('short_description', 'like', "%{$term}%");
            });
        }

        if (isset($filters['min_price']) && $filters['min_price'] !== '' && is_numeric($filters['min_price'])) {
            $min = (float) $filters['min_price'];
            $query->whereRaw(Product::effectivePriceSql().' >= CAST(? AS DECIMAL(12, 2))', [$min]);
        }

        if (isset($filters['max_price']) && $filters['max_price'] !== '' && is_numeric($filters['max_price'])) {
            $max = (float) $filters['max_price'];
            $query->whereRaw(Product::effectivePriceSql().' <= CAST(? AS DECIMAL(12, 2))', [$max]);
        }

        if (! empty($filters['in_stock'])) {
            $query->where('stock_quantity', '>', 0);
        }

        // Attribute / Size / Color filtering by attribute_value IDs
        if (! empty($filters['attr']) && is_array($filters['attr'])) {
            $valueIds = array_values(array_filter(array_map('intval', $filters['attr'])));
            if ($valueIds !== []) {
                $query->where(function (Builder $q) use ($valueIds): void {
                    $q->whereHas('variants.attributeValues', fn (Builder $vq) => $vq->whereIn('attribute_values.id', $valueIds))
                        ->orWhereHas('attributeValues', fn (Builder $aq) => $aq->whereIn('attribute_values.id', $valueIds));
                });
            }
        }

        // Strict allowlist sorting
        $sort = (string) ($filters['sort'] ?? 'newest');
        match ($sort) {
            'price_asc' => $query->orderByRaw(Product::effectivePriceSql().' ASC'),
            'price_desc' => $query->orderByRaw(Product::effectivePriceSql().' DESC'),
            'best_selling' => $query->orderByDesc('sales_count')->orderByDesc('id'),
            'featured' => $query->orderByDesc('is_featured')->orderByDesc('published_at'),
            default => $query->orderByDesc('published_at')->orderByDesc('id'),
        };

        return $query->paginate($perPage)->withQueryString();
    }

    /**
     * @return list<int>
     */
    public function descendantCategoryIds(Category $category): array
    {
        $all = Category::query()->where('is_active', true)->get(['id', 'parent_id']);
        $byParent = $all->groupBy(fn (Category $c): int => (int) ($c->parent_id ?? 0));
        $ids = [$category->id];

        $collect = function (int $parentId) use (&$collect, $byParent, &$ids): void {
            foreach ($byParent->get($parentId, collect()) as $child) {
                $ids[] = $child->id;
                $collect($child->id);
            }
        };

        $collect($category->id);

        return array_values(array_unique($ids));
    }
}
