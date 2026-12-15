<?php

namespace App\Http\Controllers\Storefront;

use App\Enums\ProductStatus;
use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Wishlist;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class WishlistController extends Controller
{
    public function toggle(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'product_variant_id' => ['nullable', 'integer', 'exists:product_variants,id'],
        ]);

        $user = $request->user('web');
        $product = Product::query()
            ->where('status', ProductStatus::Published)
            ->findOrFail($validated['product_id']);

        $existing = Wishlist::query()
            ->where('user_id', $user->id)
            ->where('product_id', $product->id)
            ->first();

        if ($existing !== null) {
            $existing->delete();
            $wishlisted = false;
            $message = 'Removed from wishlist.';
        } else {
            Wishlist::query()->create([
                'user_id' => $user->id,
                'product_id' => $product->id,
                'product_variant_id' => $validated['product_variant_id'] ?? null,
                'created_at' => now(),
            ]);
            $wishlisted = true;
            $message = 'Saved to your wishlist.';
        }

        if ($request->expectsJson()) {
            return response()->json([
                'wishlisted' => $wishlisted,
                'message' => $message,
                'count' => Wishlist::query()->where('user_id', $user->id)->count(),
            ]);
        }

        return back()->with('status', $message);
    }
}
