<?php

namespace App\Actions\Inventory;

use App\Enums\StockMovementType;
use App\Exceptions\InsufficientStockException;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\StockMovement;
use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;

class AdjustStockAction
{
    public function __construct(
        private readonly ActivityLogger $activityLogger,
    ) {}

    /**
     * Atomically modify stock with pessimistic row locking and an immutable ledger entry.
     *
     * @throws InsufficientStockException
     * @throws InvalidArgumentException
     */
    public function execute(
        Product $product,
        StockMovementType $type,
        int $quantity,
        ?ProductVariant $variant = null,
        ?User $actor = null,
        ?string $reason = null,
        ?string $note = null,
        ?float $unitCost = null,
        ?string $referenceType = null,
        ?int $referenceId = null,
        bool $isAbsoluteTarget = false,
    ): StockMovement {
        if ($variant !== null && $variant->product_id !== $product->id) {
            throw new InvalidArgumentException('The selected variant does not belong to this product.');
        }

        if ($product->isVariable() && $variant === null) {
            throw new InvalidArgumentException('A product variant is required to adjust stock for a variable product.');
        }

        if (! $isAbsoluteTarget && $quantity === 0) {
            throw new InvalidArgumentException('Stock adjustment quantity cannot be zero.');
        }

        return DB::transaction(function () use (
            $product,
            $type,
            $quantity,
            $variant,
            $actor,
            $reason,
            $note,
            $unitCost,
            $referenceType,
            $referenceId,
            $isAbsoluteTarget,
        ): StockMovement {
            /** @var Product $lockedProduct */
            $lockedProduct = Product::query()
                ->whereKey($product->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $lockedVariant = null;
            if ($variant !== null) {
                /** @var ProductVariant $lockedVariant */
                $lockedVariant = ProductVariant::query()
                    ->whereKey($variant->getKey())
                    ->lockForUpdate()
                    ->firstOrFail();
            }

            $before = $lockedVariant !== null ? $lockedVariant->stock_quantity : $lockedProduct->stock_quantity;

            if ($isAbsoluteTarget) {
                $delta = $quantity - $before;
                if ($delta === 0) {
                    throw new InvalidArgumentException('Target stock equals current stock; no movement required.');
                }
            } elseif ($type->isInbound()) {
                $delta = abs($quantity);
            } elseif ($type->isOutbound()) {
                $delta = -abs($quantity);
            } else {
                $delta = $quantity;
            }

            $after = $before + $delta;

            if ($after < 0 && ! $lockedProduct->allow_backorder) {
                throw new InsufficientStockException(
                    "Insufficient stock. Available: {$before}, requested change: {$delta}."
                );
            }

            if ($lockedVariant !== null) {
                $lockedVariant->forceFill(['stock_quantity' => $after])->save();

                $totalVariantStock = (int) ProductVariant::query()
                    ->where('product_id', $lockedProduct->id)
                    ->whereNull('deleted_at')
                    ->sum('stock_quantity');

                $lockedProduct->forceFill(['stock_quantity' => $totalVariantStock])->save();
            } else {
                $lockedProduct->forceFill(['stock_quantity' => $after])->save();
            }

            $movement = StockMovement::query()->create([
                'product_id' => $lockedProduct->id,
                'product_variant_id' => $lockedVariant?->id,
                'type' => $type,
                'quantity_change' => $delta,
                'quantity_before' => $before,
                'quantity_after' => $after,
                'unit_cost' => $unitCost,
                'reason' => $reason,
                'reference_type' => $referenceType,
                'reference_id' => $referenceId,
                'note' => $note,
                'created_by' => $actor?->getKey(),
                'created_at' => now(),
            ]);

            $skuLabel = $lockedVariant !== null
                ? "{$lockedProduct->name} ({$lockedVariant->sku})"
                : "{$lockedProduct->name} ({$lockedProduct->sku})";

            $this->activityLogger->log(
                logName: 'inventory',
                event: $type->value,
                description: "Stock {$type->label()} for {$skuLabel}: {$before} -> {$after} ({$delta}).",
                causer: $actor,
                subject: $lockedVariant ?? $lockedProduct,
                properties: [
                    'movement_id' => $movement->id,
                    'before' => $before,
                    'after' => $after,
                    'change' => $delta,
                    'reason' => $reason,
                ],
            );

            $threshold = $lockedVariant !== null ? $lockedVariant->low_stock_threshold : $lockedProduct->low_stock_threshold;
            if ($lockedProduct->track_inventory && $after <= $threshold) {
                Log::channel('admin')->warning(
                    $after <= 0 ? 'Product out of stock alert.' : 'Product low stock alert.',
                    [
                        'product_id' => $lockedProduct->id,
                        'variant_id' => $lockedVariant?->id,
                        'sku' => $lockedVariant?->sku ?? $lockedProduct->sku,
                        'stock_quantity' => $after,
                        'threshold' => $threshold,
                    ],
                );
            }

            return $movement;
        });
    }
}
