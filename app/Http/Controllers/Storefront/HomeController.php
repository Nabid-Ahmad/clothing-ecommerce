<?php

namespace App\Http\Controllers\Storefront;

use App\Enums\BannerPlacement;
use App\Enums\ProductStatus;
use App\Enums\ReviewStatus;
use App\Http\Controllers\Controller;
use App\Models\Banner;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductReview;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function index(Request $request): View
    {
        $featuredCategories = Category::query()
            ->where('is_active', true)
            ->where('is_featured', true)
            ->withCount(['products' => fn ($q) => $q->where('status', ProductStatus::Published)])
            ->orderBy('sort_order')
            ->limit(6)
            ->get();

        if ($featuredCategories->isEmpty()) {
            $featuredCategories = Category::query()
                ->where('is_active', true)
                ->whereNull('parent_id')
                ->withCount(['products' => fn ($q) => $q->where('status', ProductStatus::Published)])
                ->orderBy('sort_order')
                ->limit(6)
                ->get();
        }

        $baseProductQuery = fn () => Product::query()
            ->where('status', ProductStatus::Published)
            ->with(['category:id,name,slug', 'brand:id,name,slug', 'images']);

        $newArrivals = $baseProductQuery()
            ->latest('published_at')
            ->latest('id')
            ->limit(10)
            ->get();

        $bestSellers = $baseProductQuery()
            ->orderByDesc('sales_count')
            ->orderByDesc('id')
            ->limit(5)
            ->get();

        $trendingProducts = $baseProductQuery()
            ->where('is_featured', true)
            ->latest('published_at')
            ->limit(5)
            ->get();

        $seasonalProducts = $baseProductQuery()
            ->whereNotNull('sale_price')
            ->whereColumn('sale_price', '<', 'regular_price')
            ->latest('published_at')
            ->limit(5)
            ->get();

        if ($seasonalProducts->isEmpty()) {
            $seasonalProducts = $baseProductQuery()
                ->latest('id')
                ->limit(5)
                ->get();
        }

        $recommendedProducts = $baseProductQuery()
            ->where('stock_quantity', '>', 0)
            ->orderByDesc('is_featured')
            ->orderByDesc('sales_count')
            ->limit(5)
            ->get();

        $featuredBrands = Brand::query()
            ->where('is_active', true)
            ->where('is_featured', true)
            ->withCount(['products' => fn ($q) => $q->where('status', ProductStatus::Published)])
            ->orderBy('sort_order')
            ->limit(8)
            ->get();

        if ($featuredBrands->isEmpty()) {
            $featuredBrands = Brand::query()
                ->where('is_active', true)
                ->withCount(['products' => fn ($q) => $q->where('status', ProductStatus::Published)])
                ->orderBy('sort_order')
                ->limit(8)
                ->get();
        }

        // Real recently viewed products from session
        $recentIds = array_values(array_filter(array_map('intval', (array) $request->session()->get('recently_viewed_products', []))));
        $recentlyViewed = collect();
        if ($recentIds !== []) {
            $byId = $baseProductQuery()->whereIn('id', $recentIds)->get()->keyBy('id');
            $recentlyViewed = collect($recentIds)
                ->map(fn (int $id) => $byId->get($id))
                ->filter()
                ->take(4)
                ->values();
        }

        // Build lookbook / gallery tiles from real published product images
        $editorialGallery = $newArrivals
            ->merge($trendingProducts)
            ->merge($bestSellers)
            ->unique('id')
            ->filter(fn (Product $p): bool => $p->images->isNotEmpty())
            ->take(6)
            ->values();

        $collectionCategories = Category::query()
            ->where('is_active', true)
            ->orderByRaw('parent_id is not null')
            ->orderBy('sort_order')
            ->limit(16)
            ->get(['id', 'name', 'slug', 'image_path', 'image_alt']);

        $customerReviews = ProductReview::query()
            ->where('status', ReviewStatus::Approved)
            ->with(['user:id,name', 'product:id,name,slug', 'product.images'])
            ->latest()
            ->limit(6)
            ->get();

        $heroBanners = Banner::query()->liveFor(BannerPlacement::HeroSlider)->limit(8)->get();
        $promoBanner = Banner::query()->liveFor(BannerPlacement::PromoBanner)->first();

        return view('storefront.home', [
            'featuredCategories' => $featuredCategories,
            'newArrivals' => $newArrivals,
            'bestSellers' => $bestSellers,
            'trendingProducts' => $trendingProducts,
            'seasonalProducts' => $seasonalProducts,
            'recommendedProducts' => $recommendedProducts,
            'featuredBrands' => $featuredBrands,
            'recentlyViewed' => $recentlyViewed,
            'editorialGallery' => $editorialGallery,
            'collectionCategories' => $collectionCategories,
            'customerReviews' => $customerReviews,
            'heroBanners' => $heroBanners,
            'promoBanner' => $promoBanner,
        ]);
    }

    public function subscribeNewsletter(Request $request): RedirectResponse
    {
        $request->validate([
            'newsletter_email' => ['required', 'email', 'max:191'],
        ]);

        return back()->with('status', 'Thank you for subscribing to our seasonal lookbook and updates.');
    }
}
