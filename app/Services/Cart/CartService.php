<?php

namespace App\Services\Cart;

use App\Enums\ProductStatus;
use App\Exceptions\InsufficientStockException;
use App\Exceptions\InvalidCouponException;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use App\Services\SettingsService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

class CartService
{
    public const COOKIE_NAME = '_ecom_cart_token';

    public function __construct(
        private readonly SettingsService $settings,
        private readonly CouponService $couponService,
    ) {}

    public function resolveCart(Request $request, bool $createIfMissing = false): ?Cart
    {
        /** @var User|null $user */
        $user = $request->user('web');

        if ($user !== null) {
            $cart = Cart::query()->where('user_id', $user->id)->first();
            if ($cart === null && $createIfMissing) {
                $cart = Cart::query()->create([
                    'user_id' => $user->id,
                    'expires_at' => now()->addDays(30),
                ]);
            }

            return $cart;
        }

        $token = $this->resolveGuestToken($request, $createIfMissing);
        if ($token === null) {
            return null;
        }

        $cart = Cart::query()->where('session_token', $token)->first();
        if ($cart === null && $createIfMissing) {
            $cart = Cart::query()->create([
                'session_token' => $token,
                'expires_at' => now()->addDays(14),
            ]);
        }

        return $cart;
    }

    public function addItem(Request $request, int $productId, int $quantity = 1, ?int $variantId = null): CartItem
    {
        if ($quantity < 1) {
            throw new InvalidArgumentException('Quantity must be at least 1.');
        }

        /** @var Product $product */
        $product = Product::query()
            ->where('status', ProductStatus::Published)
            ->findOrFail($productId);

        $variant = null;
        if ($product->isVariable()) {
            if ($variantId === null) {
                throw new InvalidArgumentException('Please select a valid product variant before adding to cart.');
            }

            $variant = ProductVariant::query()
                ->where('product_id', $product->id)
                ->where('is_active', true)
                ->find($variantId);

            if ($variant === null) {
                throw new InvalidArgumentException('Selected variant is invalid or unavailable.');
            }
        } elseif ($variantId !== null) {
            throw new InvalidArgumentException('Simple products do not accept a variant selection.');
        }

        $availableStock = $variant !== null ? $variant->stock_quantity : $product->stock_quantity;
        $unitPrice = $variant !== null ? $variant->effectivePrice($product) : $product->effectivePrice();

        return DB::transaction(function () use ($request, $product, $variant, $quantity, $availableStock, $unitPrice): CartItem {
            $cart = $this->resolveCart($request, createIfMissing: true);

            $existing = CartItem::query()
                ->where('cart_id', $cart->id)
                ->where('product_id', $product->id)
                ->when(
                    $variant !== null,
                    fn ($q) => $q->where('product_variant_id', $variant->id),
                    fn ($q) => $q->whereNull('product_variant_id'),
                )
                ->first();

            $newQuantity = ($existing?->quantity ?? 0) + $quantity;

            if ($product->track_inventory && ! $product->allow_backorder && $newQuantity > $availableStock) {
                throw new InsufficientStockException(
                    $availableStock > 0
                        ? "Only {$availableStock} unit(s) available in stock."
                        : 'This item is currently out of stock.'
                );
            }

            if ($existing !== null) {
                $existing->update([
                    'quantity' => $newQuantity,
                    'unit_price_snapshot' => $unitPrice,
                ]);

                return $existing->fresh(['product.primaryImage', 'variant']);
            }

            return CartItem::query()->create([
                'cart_id' => $cart->id,
                'product_id' => $product->id,
                'product_variant_id' => $variant?->id,
                'quantity' => $newQuantity,
                'unit_price_snapshot' => $unitPrice,
            ])->load(['product.primaryImage', 'variant']);
        });
    }

    public function updateItemQuantity(Request $request, CartItem $item, int $quantity): ?CartItem
    {
        $cart = $this->resolveCart($request);
        if ($cart === null || $item->cart_id !== $cart->id) {
            abort(403, 'Unauthorized cart item.');
        }

        if ($quantity <= 0) {
            $item->delete();

            return null;
        }

        $item->load(['product', 'variant']);
        $product = $item->product;
        $variant = $item->variant;

        if ($product === null || $product->status !== ProductStatus::Published) {
            $item->delete();
            throw new InvalidArgumentException('This product is no longer available.');
        }

        $availableStock = $variant !== null ? $variant->stock_quantity : $product->stock_quantity;
        if ($product->track_inventory && ! $product->allow_backorder && $quantity > $availableStock) {
            throw new InsufficientStockException("Only {$availableStock} unit(s) available in stock.");
        }

        $livePrice = $variant !== null ? $variant->effectivePrice($product) : $product->effectivePrice();
        $item->update([
            'quantity' => $quantity,
            'unit_price_snapshot' => $livePrice,
        ]);

        return $item->fresh(['product.primaryImage', 'variant']);
    }

    public function removeItem(Request $request, CartItem $item): void
    {
        $cart = $this->resolveCart($request);
        if ($cart === null || $item->cart_id !== $cart->id) {
            abort(403, 'Unauthorized cart item.');
        }

        $item->delete();
    }

    public function clear(Request $request): void
    {
        $cart = $this->resolveCart($request);
        if ($cart !== null) {
            $cart->items()->delete();
        }
    }

    public function mergeGuestCartToUser(Request $request, User $user): void
    {
        $token = $this->resolveGuestToken($request, createIfMissing: false);
        if ($token === null) {
            return;
        }

        $guestCart = Cart::query()->where('session_token', $token)->with('items.product', 'items.variant')->first();
        if ($guestCart === null) {
            return;
        }

        DB::transaction(function () use ($guestCart, $user): void {
            $userCart = Cart::query()->firstOrCreate(
                ['user_id' => $user->id],
                ['expires_at' => now()->addDays(30)],
            );

            foreach ($guestCart->items as $guestItem) {
                $product = $guestItem->product;
                $variant = $guestItem->variant;

                if ($product === null || $product->status !== ProductStatus::Published) {
                    continue;
                }

                $available = $variant !== null ? $variant->stock_quantity : $product->stock_quantity;
                $livePrice = $variant !== null ? $variant->effectivePrice($product) : $product->effectivePrice();

                $existing = CartItem::query()
                    ->where('cart_id', $userCart->id)
                    ->where('product_id', $guestItem->product_id)
                    ->when(
                        $guestItem->product_variant_id !== null,
                        fn ($q) => $q->where('product_variant_id', $guestItem->product_variant_id),
                        fn ($q) => $q->whereNull('product_variant_id'),
                    )
                    ->first();

                $combinedQty = ($existing?->quantity ?? 0) + $guestItem->quantity;
                if ($product->track_inventory && ! $product->allow_backorder) {
                    $combinedQty = min($combinedQty, max(0, $available));
                }

                if ($combinedQty <= 0) {
                    continue;
                }

                if ($existing !== null) {
                    $existing->update([
                        'quantity' => $combinedQty,
                        'unit_price_snapshot' => $livePrice,
                    ]);
                } else {
                    CartItem::query()->create([
                        'cart_id' => $userCart->id,
                        'product_id' => $guestItem->product_id,
                        'product_variant_id' => $guestItem->product_variant_id,
                        'quantity' => $combinedQty,
                        'unit_price_snapshot' => $livePrice,
                    ]);
                }
            }

            $guestCart->delete();
        });

        $request->session()->forget(self::COOKIE_NAME);
        Cookie::queue(Cookie::forget(self::COOKIE_NAME));
    }

    /**
     * Always compute authoritative prices and totals on the server from live catalog records.
     *
     * @return array{
     *   items: list<array<string, mixed>>,
     *   item_count: int,
     *   subtotal: float,
     *   discount: float,
     *   coupon: array{code: string, name: string|null, free_shipping: bool}|null,
     *   coupon_error: string|null,
     *   shipping: float,
     *   free_shipping_threshold: float,
     *   free_shipping_remaining: float,
     *   total: float
     * }
     */
    public function summary(Request $request, string $shippingZone = 'inside_dhaka', ?string $customerPhone = null): array
    {
        $cart = $this->resolveCart($request);
        $itemsPayload = [];
        $subtotal = 0.0;
        $itemCount = 0;

        if ($cart !== null) {
            $cart->load(['items.product.primaryImage', 'items.variant', 'coupon']);

            foreach ($cart->items as $item) {
                $product = $item->product;
                $variant = $item->variant;

                if ($product === null || $product->status !== ProductStatus::Published) {
                    continue;
                }

                $unitPrice = $variant !== null ? $variant->effectivePrice($product) : $product->effectivePrice();
                $lineTotal = round($unitPrice * $item->quantity, 2);
                $availableStock = $variant !== null ? $variant->stock_quantity : $product->stock_quantity;

                $subtotal += $lineTotal;
                $itemCount += $item->quantity;

                $itemsPayload[] = [
                    'id' => $item->id,
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'product_slug' => $product->slug,
                    'variant_id' => $variant?->id,
                    'variant_name' => $variant?->name,
                    'sku' => $variant?->sku ?? $product->sku,
                    'image_url' => $product->primaryImage?->url('thumb'),
                    'quantity' => $item->quantity,
                    'available_stock' => $availableStock,
                    'unit_price' => $unitPrice,
                    'line_total' => $lineTotal,
                ];
            }
        }

        $subtotal = round($subtotal, 2);
        $discount = 0.0;
        $couponPayload = null;
        $couponError = null;
        $freeShippingCoupon = false;

        if ($cart !== null && $cart->coupon_id !== null) {
            $coupon = $cart->coupon;

            if ($coupon === null) {
                $couponError = 'The coupon on your bag is no longer available.';
            } else {
                try {
                    $this->couponService->assertEligible($coupon, $subtotal, $request->user('web'), $customerPhone);
                    $discount = $this->couponService->calculateDiscount($coupon, $subtotal);
                    $freeShippingCoupon = $coupon->free_shipping;
                    $couponPayload = [
                        'code' => $coupon->code,
                        'name' => $coupon->name,
                        'free_shipping' => $coupon->free_shipping,
                    ];
                } catch (InvalidCouponException $exception) {
                    $couponError = $exception->getMessage();
                }
            }
        }

        $threshold = (float) $this->settings->get('shipping.free_shipping_threshold', 2500);
        $baseShipping = $shippingZone === 'outside_dhaka'
            ? (float) $this->settings->get('shipping.outside_dhaka_fee', 130)
            : (float) $this->settings->get('shipping.inside_dhaka_fee', 70);

        $shipping = $subtotal <= 0 || $freeShippingCoupon ? 0.0 : ($threshold > 0 && $subtotal >= $threshold ? 0.0 : $baseShipping);
        $remaining = $threshold > 0 ? max(0.0, round($threshold - $subtotal, 2)) : 0.0;
        $total = round(max(0.0, $subtotal - $discount) + $shipping, 2);

        return [
            'items' => $itemsPayload,
            'item_count' => $itemCount,
            'subtotal' => $subtotal,
            'discount' => $discount,
            'coupon' => $couponPayload,
            'coupon_error' => $couponError,
            'shipping' => $shipping,
            'free_shipping_threshold' => $threshold,
            'free_shipping_remaining' => $remaining,
            'total' => $total,
        ];
    }

    private function resolveGuestToken(Request $request, bool $createIfMissing): ?string
    {
        $token = $request->session()->get(self::COOKIE_NAME) ?: $request->cookie(self::COOKIE_NAME);

        if (is_string($token) && $token !== '') {
            $request->session()->put(self::COOKIE_NAME, $token);

            return $token;
        }

        if (! $createIfMissing) {
            return null;
        }

        $token = (string) Str::ulid();
        $request->session()->put(self::COOKIE_NAME, $token);
        Cookie::queue(self::COOKIE_NAME, $token, 60 * 24 * 14, '/', null, null, true, false, 'lax');

        return $token;
    }
}
