<?php

namespace App\Http\Controllers\Storefront;

use App\Enums\ProductStatus;
use App\Enums\ReviewStatus;
use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Services\Catalog\ReviewService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function __construct(private readonly ReviewService $reviewService) {}

    public function show(Request $request, string $slug): View
    {
        $product = Product::query()
            ->where('slug', $slug)
            ->where('status', ProductStatus::Published)
            ->with([
                'category.parent',
                'brand',
                'images',
                'seoMeta',
                'attributeValues.attribute',
                'variants' => fn ($q) => $q->where('is_active', true)->with('attributeValues.attribute'),
                'relatedProducts' => fn ($q) => $q
                    ->where('status', ProductStatus::Published)
                    ->with(['category:id,name,slug', 'brand:id,name,slug', 'images'])
                    ->limit(4),
            ])
            ->firstOrFail();

        // Track recently viewed product IDs in session (up to 8 unique items)
        $recentlyViewed = array_values(array_unique(array_merge(
            [$product->id],
            (array) session('recently_viewed_products', []),
        )));
        session()->put('recently_viewed_products', array_slice($recentlyViewed, 0, 8));

        $relatedProducts = $product->relatedProducts;

        if ($relatedProducts->isEmpty() && $product->category_id !== null) {
            $relatedProducts = Product::query()
                ->where('status', ProductStatus::Published)
                ->where('category_id', $product->category_id)
                ->where('id', '!=', $product->id)
                ->with(['category:id,name,slug', 'brand:id,name,slug', 'images'])
                ->latest('published_at')
                ->limit(4)
                ->get();
        }

        // Build structured variation attributes map for the interactive PDP picker
        $variationGroups = [];
        foreach ($product->variants as $variant) {
            foreach ($variant->attributeValues as $attrVal) {
                $attr = $attrVal->attribute;
                if ($attr === null) {
                    continue;
                }
                $variationGroups[$attr->id]['id'] = $attr->id;
                $variationGroups[$attr->id]['name'] = $attr->name;
                $variationGroups[$attr->id]['display_type'] = $attr->display_type->value;
                $variationGroups[$attr->id]['values'][$attrVal->id] = [
                    'id' => $attrVal->id,
                    'value' => $attrVal->value,
                    'color_hex' => $attrVal->color_hex,
                ];
            }
        }

        $variationGroups = array_values(array_map(function (array $group): array {
            $group['values'] = array_values($group['values']);

            return $group;
        }, $variationGroups));

        $variantsJson = $product->variants->map(fn ($v): array => [
            'id' => $v->id,
            'sku' => $v->sku,
            'name' => $v->name,
            'regular_price' => (float) ($v->regular_price ?? $product->regular_price),
            'effective_price' => $v->effectivePrice($product),
            'stock_quantity' => $v->stock_quantity,
            'in_stock' => ! $product->track_inventory || $product->allow_backorder || $v->stock_quantity > 0,
            'attribute_value_ids' => $v->attributeValues->pluck('id')->all(),
        ])->values()->all();

        $customer = $request->user('web');
        $reviews = $product->reviews()
            ->with('user:id,name')
            ->where('status', ReviewStatus::Approved)
            ->latest('id')
            ->limit(20)
            ->get();

        return view('storefront.product', [
            'reviews' => $reviews,
            'canReview' => $customer !== null
                && $this->reviewService->eligibleOrder($customer, $product) !== null
                && ! $this->reviewService->hasReviewed($customer, $product),
            'product' => $product,
            'relatedProducts' => $relatedProducts,
            'variationGroups' => $variationGroups,
            'variantsJson' => $variantsJson,
        ]);
    }
}
