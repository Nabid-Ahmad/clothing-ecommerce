<?php

namespace App\Http\Controllers\Storefront;

use App\Exceptions\InvalidCouponException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Storefront\ApplyCouponRequest;
use App\Services\Cart\CartService;
use App\Services\Cart\CouponService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CouponController extends Controller
{
    public function __construct(
        private readonly CartService $cartService,
        private readonly CouponService $couponService,
    ) {}

    public function apply(ApplyCouponRequest $request): JsonResponse|RedirectResponse
    {
        $cart = $this->cartService->resolveCart($request);
        $summary = $this->cartService->summary($request);

        try {
            if ($cart === null || $summary['items'] === []) {
                throw new InvalidCouponException('Add items to your bag before applying a coupon.');
            }

            $coupon = $this->couponService->findByCode((string) $request->validated('code'));
            if ($coupon === null) {
                throw new InvalidCouponException('This coupon code is not valid.');
            }

            $this->couponService->applyToCart($cart, $coupon, (float) $summary['subtotal'], $request->user('web'));
        } catch (InvalidCouponException $exception) {
            if ($request->expectsJson()) {
                return response()->json(['message' => $exception->getMessage()], 422);
            }

            return back()->withErrors(['coupon' => $exception->getMessage()]);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Coupon applied.',
                'cart' => $this->cartService->summary($request),
            ]);
        }

        return back()->with('status', 'Coupon applied to your bag.');
    }

    public function remove(Request $request): JsonResponse|RedirectResponse
    {
        $cart = $this->cartService->resolveCart($request);

        if ($cart !== null) {
            $this->couponService->removeFromCart($cart);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Coupon removed.',
                'cart' => $this->cartService->summary($request),
            ]);
        }

        return back()->with('status', 'Coupon removed.');
    }
}
