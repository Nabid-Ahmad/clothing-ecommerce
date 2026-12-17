<?php

namespace App\Services\Catalog;

use App\Actions\Inventory\AdjustStockAction;
use App\Enums\ProductStatus;
use App\Enums\ProductType;
use App\Enums\StockMovementType;
use App\Exceptions\InsufficientStockException;
use App\Models\AttributeValue;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Services\Media\ImageUploadService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ProductService
{
    public function __construct(
        private readonly AdjustStockAction $adjustStock,
        private readonly ImageUploadService $imageUploadService,
        private readonly ActivityLogger $activityLogger,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     * @param  list<UploadedFile>  $uploadedImages
     */
    public function create(array $data, array $uploadedImages = [], ?User $actor = null): Product
    {
        return DB::transaction(function () use ($data, $uploadedImages, $actor): Product {
            $status = ProductStatus::from((string) ($data['status'] ?? ProductStatus::Draft->value));
            $type = ProductType::from((string) ($data['product_type'] ?? ProductType::Simple->value));

            $product = Product::query()->create([
                'category_id' => $data['category_id'] ?? null,
                'brand_id' => $data['brand_id'] ?? null,
                'product_type' => $type,
                'name' => $data['name'],
                'slug' => $this->uniqueSlug((string) (($data['slug'] ?? '') !== '' ? $data['slug'] : $data['name'])),
                'sku' => strtoupper(trim((string) $data['sku'])),
                'barcode' => $data['barcode'] ?? null,
                'short_description' => $data['short_description'] ?? null,
                'description' => $data['description'] ?? null,
                'regular_price' => $data['regular_price'] ?? 0,
                'sale_price' => ($data['sale_price'] ?? '') !== '' ? $data['sale_price'] : null,
                'sale_starts_at' => ($data['sale_starts_at'] ?? '') !== '' ? $data['sale_starts_at'] : null,
                'sale_ends_at' => ($data['sale_ends_at'] ?? '') !== '' ? $data['sale_ends_at'] : null,
                'cost_price' => $data['cost_price'] ?? null,
                'stock_quantity' => 0,
                'low_stock_threshold' => (int) ($data['low_stock_threshold'] ?? 5),
                'track_inventory' => (bool) ($data['track_inventory'] ?? true),
                'allow_backorder' => (bool) ($data['allow_backorder'] ?? false),
                'weight_grams' => $data['weight_grams'] ?? null,
                'length_cm' => $data['length_cm'] ?? null,
                'width_cm' => $data['width_cm'] ?? null,
                'height_cm' => $data['height_cm'] ?? null,
                'is_featured' => (bool) ($data['is_featured'] ?? false),
                'status' => $status,
                'published_at' => $status === ProductStatus::Published ? now() : null,
            ]);

            $this->syncRelations($product, $data);

            if ($type === ProductType::Simple) {
                $initialStock = (int) ($data['initial_stock'] ?? 0);
                if ($initialStock > 0) {
                    $this->adjustStock->execute(
                        product: $product,
                        type: StockMovementType::StockIn,
                        quantity: $initialStock,
                        actor: $actor,
                        reason: 'Initial product stock',
                    );
                }
            } else {
                $this->syncVariants($product, (array) ($data['variants'] ?? []), $actor);
            }

            if ($uploadedImages !== []) {
                $this->attachImages($product, $uploadedImages, (array) ($data['image_alts'] ?? []));
            }

            $product->syncSeoMeta($data);

            $this->activityLogger->log(
                logName: 'product',
                event: 'created',
                description: "Created {$type->value} product {$product->name} ({$product->sku}).",
                causer: $actor,
                subject: $product,
            );

            return $product->fresh(['category', 'brand', 'variants', 'images', 'seoMeta']);
        });
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  list<UploadedFile>  $uploadedImages
     */
    public function update(Product $product, array $data, array $uploadedImages = [], ?User $actor = null): Product
    {
        return DB::transaction(function () use ($product, $data, $uploadedImages, $actor): Product {
            $status = ProductStatus::from((string) ($data['status'] ?? $product->status->value));
            $type = ProductType::from((string) ($data['product_type'] ?? $product->product_type->value));

            $product->update([
                'category_id' => $data['category_id'] ?? null,
                'brand_id' => $data['brand_id'] ?? null,
                'product_type' => $type,
                'name' => $data['name'],
                'slug' => $this->uniqueSlug((string) (($data['slug'] ?? '') !== '' ? $data['slug'] : $data['name']), $product->id),
                'sku' => strtoupper(trim((string) $data['sku'])),
                'barcode' => $data['barcode'] ?? null,
                'short_description' => $data['short_description'] ?? null,
                'description' => $data['description'] ?? null,
                'regular_price' => $data['regular_price'] ?? 0,
                'sale_price' => ($data['sale_price'] ?? '') !== '' ? $data['sale_price'] : null,
                'sale_starts_at' => ($data['sale_starts_at'] ?? '') !== '' ? $data['sale_starts_at'] : null,
                'sale_ends_at' => ($data['sale_ends_at'] ?? '') !== '' ? $data['sale_ends_at'] : null,
                'cost_price' => $data['cost_price'] ?? null,
                'low_stock_threshold' => (int) ($data['low_stock_threshold'] ?? $product->low_stock_threshold),
                'track_inventory' => (bool) ($data['track_inventory'] ?? false),
                'allow_backorder' => (bool) ($data['allow_backorder'] ?? false),
                'weight_grams' => $data['weight_grams'] ?? null,
                'length_cm' => $data['length_cm'] ?? null,
                'width_cm' => $data['width_cm'] ?? null,
                'height_cm' => $data['height_cm'] ?? null,
                'is_featured' => (bool) ($data['is_featured'] ?? false),
                'status' => $status,
                'published_at' => $status === ProductStatus::Published ? ($product->published_at ?? now()) : $product->published_at,
            ]);

            $this->syncRelations($product, $data);

            if ($type === ProductType::Variable) {
                $this->syncVariants($product, (array) ($data['variants'] ?? []), $actor);
            }

            if (isset($data['existing_image_alts']) && is_array($data['existing_image_alts'])) {
                foreach ($data['existing_image_alts'] as $imageId => $altText) {
                    ProductImage::query()
                        ->where('product_id', $product->id)
                        ->whereKey($imageId)
                        ->update(['alt_text' => $altText]);
                }
            }

            if ($uploadedImages !== []) {
                $this->attachImages($product, $uploadedImages, (array) ($data['image_alts'] ?? []));
            }

            $product->syncSeoMeta($data);

            $this->activityLogger->log(
                logName: 'product',
                event: 'updated',
                description: "Updated product {$product->name} ({$product->sku}).",
                causer: $actor,
                subject: $product,
            );

            return $product->fresh(['category', 'brand', 'variants', 'images', 'seoMeta']);
        });
    }

    /**
     * @param  list<UploadedFile>  $files
     * @param  array<int, string|null>  $altTexts
     * @return list<ProductImage>
     */
    public function attachImages(Product $product, array $files, array $altTexts = [], ?int $variantId = null): array
    {
        $hasPrimary = $product->images()->where('is_primary', true)->exists();
        $nextOrder = ((int) $product->images()->max('sort_order')) + 1;
        $created = [];

        foreach ($files as $index => $file) {
            if (! $file instanceof UploadedFile) {
                continue;
            }

            $stored = $this->imageUploadService->store(
                file: $file,
                directory: "products/{$product->id}",
                variantKeys: ['thumb', 'card', 'detail'],
            );

            $image = ProductImage::query()->create([
                'product_id' => $product->id,
                'variant_id' => $variantId,
                'path' => $stored['path'],
                'variants_json' => $stored['variants'],
                'alt_text' => ($altTexts[$index] ?? null) ?: $product->name,
                'width' => $stored['width'],
                'height' => $stored['height'],
                'sort_order' => $nextOrder++,
                'is_primary' => ! $hasPrimary && $index === 0,
            ]);

            if ($image->is_primary) {
                $hasPrimary = true;
            }

            $created[] = $image;
        }

        return $created;
    }

    public function deleteImage(ProductImage $image): void
    {
        $wasPrimary = $image->is_primary;
        $productId = $image->product_id;

        $this->imageUploadService->delete($image->path, $image->variants_json ?? []);
        $image->delete();

        if ($wasPrimary) {
            $nextImage = ProductImage::query()
                ->where('product_id', $productId)
                ->orderBy('sort_order')
                ->first();

            $nextImage?->update(['is_primary' => true]);
        }
    }

    public function setPrimaryImage(ProductImage $image): void
    {
        DB::transaction(function () use ($image): void {
            ProductImage::query()
                ->where('product_id', $image->product_id)
                ->update(['is_primary' => false]);

            $image->update(['is_primary' => true]);
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function syncRelations(Product $product, array $data): void
    {
        if (array_key_exists('secondary_category_ids', $data)) {
            $product->secondaryCategories()->sync(array_filter((array) $data['secondary_category_ids']));
        }

        if (array_key_exists('attribute_value_ids', $data)) {
            $valueIds = array_filter((array) $data['attribute_value_ids']);
            $values = AttributeValue::query()->whereIn('id', $valueIds)->get();
            $pivotData = [];
            foreach ($values as $value) {
                $pivotData[$value->id] = ['attribute_id' => $value->attribute_id];
            }
            $product->attributeValues()->sync($pivotData);
        }

        if (array_key_exists('related_product_ids', $data)) {
            $relatedIds = array_values(array_filter(
                (array) $data['related_product_ids'],
                fn (mixed $id): bool => (int) $id !== $product->id && (int) $id > 0,
            ));

            DB::table('product_relations')
                ->where('product_id', $product->id)
                ->where('relation_type', 'related')
                ->delete();

            foreach ($relatedIds as $order => $relatedId) {
                DB::table('product_relations')->insert([
                    'product_id' => $product->id,
                    'related_product_id' => (int) $relatedId,
                    'relation_type' => 'related',
                    'sort_order' => $order,
                ]);
            }
        }
    }

    /**
     * Sync variants while ensuring stock changes always flow through AdjustStockAction.
     *
     * @param  array<int, array<string, mixed>>  $variantsInput
     */
    private function syncVariants(Product $product, array $variantsInput, ?User $actor): void
    {
        $retainedIds = [];

        foreach ($variantsInput as $index => $row) {
            if (empty($row['sku']) || empty($row['name'])) {
                continue;
            }

            $variantId = isset($row['id']) && $row['id'] !== '' ? (int) $row['id'] : null;

            if ($variantId !== null) {
                $variant = ProductVariant::query()
                    ->where('product_id', $product->id)
                    ->whereKey($variantId)
                    ->first();

                if ($variant !== null) {
                    $variant->update([
                        'sku' => strtoupper(trim((string) $row['sku'])),
                        'barcode' => $row['barcode'] ?? null,
                        'name' => trim((string) $row['name']),
                        'regular_price' => ($row['regular_price'] ?? '') !== '' ? $row['regular_price'] : null,
                        'sale_price' => ($row['sale_price'] ?? '') !== '' ? $row['sale_price'] : null,
                        'cost_price' => ($row['cost_price'] ?? '') !== '' ? $row['cost_price'] : null,
                        'low_stock_threshold' => (int) ($row['low_stock_threshold'] ?? $product->low_stock_threshold),
                        'weight_grams' => ($row['weight_grams'] ?? '') !== '' ? (int) $row['weight_grams'] : null,
                        'is_active' => (bool) ($row['is_active'] ?? true),
                        'is_default' => $index === 0,
                    ]);

                    $retainedIds[] = $variant->id;
                    $this->syncVariantAttributes($variant, (array) ($row['attribute_value_ids'] ?? []));
                    $this->applyVariantStockEdit($product, $variant, $row, $index, $actor);

                    continue;
                }
            }

            $variant = ProductVariant::query()->create([
                'product_id' => $product->id,
                'sku' => strtoupper(trim((string) $row['sku'])),
                'barcode' => $row['barcode'] ?? null,
                'name' => trim((string) $row['name']),
                'regular_price' => ($row['regular_price'] ?? '') !== '' ? $row['regular_price'] : null,
                'sale_price' => ($row['sale_price'] ?? '') !== '' ? $row['sale_price'] : null,
                'cost_price' => ($row['cost_price'] ?? '') !== '' ? $row['cost_price'] : null,
                'stock_quantity' => 0,
                'low_stock_threshold' => (int) ($row['low_stock_threshold'] ?? $product->low_stock_threshold),
                'weight_grams' => ($row['weight_grams'] ?? '') !== '' ? (int) $row['weight_grams'] : null,
                'is_active' => (bool) ($row['is_active'] ?? true),
                'is_default' => $index === 0,
            ]);

            $retainedIds[] = $variant->id;
            $this->syncVariantAttributes($variant, (array) ($row['attribute_value_ids'] ?? []));

            $initialStock = (int) ($row['stock'] ?? $row['initial_stock'] ?? 0);
            if ($initialStock > 0) {
                $this->adjustStock->execute(
                    product: $product,
                    type: StockMovementType::StockIn,
                    quantity: $initialStock,
                    variant: $variant,
                    actor: $actor,
                    reason: 'Initial variant stock',
                );
            }
        }

        if ($retainedIds !== []) {
            $product->variants()->whereNotIn('id', $retainedIds)->delete();
        }

        $totalStock = (int) $product->variants()->sum('stock_quantity');
        $product->forceFill(['stock_quantity' => $totalStock])->save();
    }

    /**
     * Record a stock change made in the product form as a ledger adjustment.
     *
     * Only the difference from the stock shown when the form was opened is applied,
     * so orders placed while the admin was editing are not overwritten.
     *
     * @param  array<string, mixed>  $row
     */
    private function applyVariantStockEdit(Product $product, ProductVariant $variant, array $row, int|string $index, ?User $actor): void
    {
        if (($row['stock'] ?? '') === '' || ($row['stock_original'] ?? '') === '') {
            return;
        }

        $delta = (int) $row['stock'] - (int) $row['stock_original'];
        if ($delta === 0) {
            return;
        }

        try {
            $this->adjustStock->execute(
                product: $product,
                type: StockMovementType::Adjustment,
                quantity: $delta,
                variant: $variant,
                actor: $actor,
                reason: 'Stock updated from product form',
            );
        } catch (InsufficientStockException) {
            throw ValidationException::withMessages([
                "variants.{$index}.stock" => "Stock for {$variant->name} changed while you were editing (orders may have been placed). Please reload and try again.",
            ]);
        }
    }

    /**
     * @param  array<int, mixed>  $attributeValueIds
     */
    private function syncVariantAttributes(ProductVariant $variant, array $attributeValueIds): void
    {
        $ids = array_filter(array_map('intval', $attributeValueIds));
        if ($ids === []) {
            return;
        }

        $values = AttributeValue::query()->whereIn('id', $ids)->get();
        $pivot = [];
        foreach ($values as $value) {
            $pivot[$value->id] = ['attribute_id' => $value->attribute_id];
        }

        $variant->attributeValues()->sync($pivot);
    }

    private function uniqueSlug(string $source, ?int $ignoreId = null): string
    {
        $base = Str::slug($source) ?: 'product';
        $slug = $base;
        $counter = 2;

        while (
            Product::withTrashed()
                ->where('slug', $slug)
                ->when($ignoreId !== null, fn ($q) => $q->where('id', '!=', $ignoreId))
                ->exists()
        ) {
            $slug = "{$base}-{$counter}";
            $counter++;
        }

        return $slug;
    }
}
