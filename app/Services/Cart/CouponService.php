<?php

namespace App\Services\Cart;

use App\Enums\CouponType;
use App\Exceptions\InvalidCouponException;
use App\Models\Cart;
use App\Models\Coupon;
use App\Models\CouponRedemption;
use App\Models\Order;
use App\Models\User;

class CouponService
{
    public static function normalizeCode(string $code): string
    {
        return strtoupper(trim($code));
    }

    public function findByCode(string $code): ?Coupon
    {
        $normalized = self::normalizeCode($code);

        if ($normalized === '') {
            return null;
        }

        return Coupon::query()->where('code', $normalized)->first();
    }

    /**
     * Validate every rule that can be checked before an order exists.
     *
     * @throws InvalidCouponException
     */
    public function assertEligible(Coupon $coupon, float $subtotal, ?User $user = null, ?string $phone = null): void
    {
        if (! $coupon->is_active) {
            throw new InvalidCouponException('This coupon is not active.');
        }

        if ($coupon->starts_at !== null && $coupon->starts_at->isFuture()) {
            throw new InvalidCouponException('This coupon is not valid yet.');
        }

        if ($coupon->expires_at !== null && $coupon->expires_at->isPast()) {
            throw new InvalidCouponException('This coupon has expired.');
        }

        if ($subtotal <= 0) {
            throw new InvalidCouponException('Add items to your bag before applying a coupon.');
        }

        if ((float) $coupon->min_order_amount > 0 && $subtotal < (float) $coupon->min_order_amount) {
            $minimum = number_format((float) $coupon->min_order_amount, 2);

            throw new InvalidCouponException("This coupon needs a minimum order of ৳{$minimum}.");
        }

        if ($coupon->usage_limit !== null && $coupon->used_count >= $coupon->usage_limit) {
            throw new InvalidCouponException('This coupon has reached its usage limit.');
        }

        if ($coupon->usage_limit_per_user !== null && $this->usesBy($coupon, $user, $phone) >= $coupon->usage_limit_per_user) {
            throw new InvalidCouponException('You have already used this coupon the maximum number of times.');
        }
    }

    /**
     * Discount in BDT that never exceeds the subtotal.
     */
    public function calculateDiscount(Coupon $coupon, float $subtotal): float
    {
        $discount = $coupon->discount_type === CouponType::Percentage
            ? round($subtotal * (float) $coupon->discount_value / 100, 2)
            : (float) $coupon->discount_value;

        if ($coupon->discount_type === CouponType::Percentage && $coupon->max_discount_amount !== null) {
            $discount = min($discount, (float) $coupon->max_discount_amount);
        }

        return round(max(0.0, min($discount, $subtotal)), 2);
    }

    public function applyToCart(Cart $cart, Coupon $coupon, float $subtotal, ?User $user): void
    {
        $this->assertEligible($coupon, $subtotal, $user);

        $cart->forceFill(['coupon_id' => $coupon->id])->save();
    }

    public function removeFromCart(Cart $cart): void
    {
        $cart->forceFill(['coupon_id' => null])->save();
    }

    /**
     * Atomically consume one use of the coupon for a placed order. Must run inside the order transaction.
     *
     * @throws InvalidCouponException
     */
    public function redeem(Coupon $coupon, Order $order, float $subtotal, float $discount, ?User $user, ?string $phone): CouponRedemption
    {
        /** @var Coupon $locked */
        $locked = Coupon::query()->whereKey($coupon->id)->lockForUpdate()->firstOrFail();

        $this->assertEligible($locked, $subtotal, $user, $phone);

        $locked->forceFill(['used_count' => $locked->used_count + 1])->save();

        return CouponRedemption::query()->create([
            'coupon_id' => $locked->id,
            'order_id' => $order->id,
            'user_id' => $user?->id,
            'customer_phone' => $phone,
            'discount_amount' => $discount,
        ]);
    }

    /**
     * Give the use back when an order is cancelled (idempotent).
     */
    public function release(Order $order): void
    {
        $redemption = CouponRedemption::query()
            ->where('order_id', $order->id)
            ->whereNull('released_at')
            ->lockForUpdate()
            ->first();

        if ($redemption === null) {
            return;
        }

        $redemption->forceFill(['released_at' => now()])->save();

        $coupon = Coupon::withTrashed()->whereKey($redemption->coupon_id)->lockForUpdate()->first();
        $coupon?->forceFill(['used_count' => max(0, $coupon->used_count - 1)])->save();
    }

    private function usesBy(Coupon $coupon, ?User $user, ?string $phone): int
    {
        if ($user === null && ($phone === null || $phone === '')) {
            return 0;
        }

        return CouponRedemption::query()
            ->where('coupon_id', $coupon->id)
            ->whereNull('released_at')
            ->where(function ($query) use ($user, $phone): void {
                if ($user !== null) {
                    $query->where('user_id', $user->id);
                }

                if ($phone !== null && $phone !== '') {
                    $query->orWhere('customer_phone', $phone);
                }
            })
            ->count();
    }
}
