<?php

namespace App\Http\Controllers\Storefront;

use App\Exceptions\InsufficientStockException;
use App\Http\Controllers\Controller;
use App\Models\CartItem;
use App\Services\Cart\CartService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use InvalidArgumentException;

class CartController extends Controller
{
    public function __construct(
        private readonly CartService $cartService,
    ) {}

    public function index(Request $request): View
    {
        return view('storefront.cart', [
            'cart' => $this->cartService->summary($request),
        ]);
    }

    public function summary(Request $request): JsonResponse
    {
        $zone = (string) $request->query('shipping_zone', 'inside_dhaka');

        return response()->json($this->cartService->summary($request, $zone));
    }

    public function store(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'product_variant_id' => ['nullable', 'integer', 'exists:product_variants,id'],
            'quantity' => ['required', 'integer', 'min:1', 'max:99'],
        ]);

        try {
            $this->cartService->addItem(
                request: $request,
                productId: (int) $validated['product_id'],
                quantity: (int) $validated['quantity'],
                variantId: isset($validated['product_variant_id']) ? (int) $validated['product_variant_id'] : null,
            );
        } catch (InsufficientStockException|InvalidArgumentException $exception) {
            if ($request->expectsJson()) {
                return response()->json(['message' => $exception->getMessage()], 422);
            }

            return back()->withErrors(['cart' => $exception->getMessage()]);
        }

        $summary = $this->cartService->summary($request);

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Added to your bag.',
                'cart' => $summary,
            ]);
        }

        return redirect()->route('cart.index')->with('status', 'Added to your bag.');
    }

    public function update(Request $request, CartItem $item): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'quantity' => ['required', 'integer', 'min:0', 'max:99'],
        ]);

        try {
            $this->cartService->updateItemQuantity($request, $item, (int) $validated['quantity']);
        } catch (InsufficientStockException|InvalidArgumentException $exception) {
            if ($request->expectsJson()) {
                return response()->json(['message' => $exception->getMessage()], 422);
            }

            return back()->withErrors(['cart' => $exception->getMessage()]);
        }

        $summary = $this->cartService->summary($request);

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Cart updated.',
                'cart' => $summary,
            ]);
        }

        return back()->with('status', 'Cart updated.');
    }

    public function destroy(Request $request, CartItem $item): JsonResponse|RedirectResponse
    {
        $this->cartService->removeItem($request, $item);
        $summary = $this->cartService->summary($request);

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Item removed.',
                'cart' => $summary,
            ]);
        }

        return back()->with('status', 'Item removed from cart.');
    }

    public function clear(Request $request): JsonResponse|RedirectResponse
    {
        $this->cartService->clear($request);

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Cart cleared.',
                'cart' => $this->cartService->summary($request),
            ]);
        }

        return back()->with('status', 'Your cart has been cleared.');
    }
}
