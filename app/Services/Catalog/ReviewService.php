<?php

namespace App\Services\Catalog;

use App\Enums\OrderStatus;
use App\Enums\ReviewStatus;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductReview;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class ReviewService
{
    /**
     * The delivered order that entitles this customer to review the product, if any.
     */
    public function eligibleOrder(User $user, Product $product): ?Order
    {
        return Order::query()
            ->where('user_id', $user->id)
            ->where('status', OrderStatus::Delivered)
            ->whereHas('items', fn ($q) => $q->where('product_id', $product->id))
            ->latest('delivered_at')
            ->first();
    }

    public function hasReviewed(User $user, Product $product): bool
    {
        return ProductReview::query()->where('user_id', $user->id)->where('product_id', $product->id)->exists();
    }

    /**
     * @param  array{rating: int, title?: string|null, body: string}  $data
     */
    public function submit(User $user, Product $product, array $data): ProductReview
    {
        $order = $this->eligibleOrder($user, $product);

        if ($order === null) {
            throw new InvalidArgumentException('Only customers who received this product can review it.');
        }

        if ($this->hasReviewed($user, $product)) {
            throw new InvalidArgumentException('You have already reviewed this product.');
        }

        return ProductReview::query()->create([
            'product_id' => $product->id,
            'user_id' => $user->id,
            'order_id' => $order->id,
            'rating' => $data['rating'],
            'title' => $data['title'] ?? null,
            'body' => $data['body'],
            'status' => ReviewStatus::Pending,
        ]);
    }

    public function moderate(ProductReview $review, ReviewStatus $status): ProductReview
    {
        DB::transaction(function () use ($review, $status): void {
            $review->forceFill(['status' => $status, 'moderated_at' => now()])->save();
            $this->refreshProductRating($review->product_id);
        });

        return $review;
    }

    public function delete(ProductReview $review): void
    {
        DB::transaction(function () use ($review): void {
            $productId = $review->product_id;
            $review->delete();
            $this->refreshProductRating($productId);
        });
    }

    public function refreshProductRating(int $productId): void
    {
        $stats = ProductReview::query()
            ->where('product_id', $productId)
            ->where('status', ReviewStatus::Approved)
            ->selectRaw('COUNT(*) as total, COALESCE(AVG(rating), 0) as average')
            ->first();

        Product::query()->whereKey($productId)->update([
            'reviews_count' => (int) $stats->total,
            'avg_rating' => round((float) $stats->average, 2),
        ]);
    }
}
