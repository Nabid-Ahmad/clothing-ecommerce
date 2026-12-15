<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\Attribute;
use App\Models\Brand;
use App\Models\Category;
use App\Services\Catalog\ProductFilterService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ShopController extends Controller
{
    public function __construct(
        private readonly ProductFilterService $filterService,
    ) {}

    public function index(Request $request): View
    {
        return $this->renderCatalog($request);
    }

    public function category(Request $request, string $slug): View
    {
        $category = Category::query()
            ->where('slug', $slug)
            ->where('is_active', true)
            ->with(['parent', 'children' => fn ($q) => $q->where('is_active', true)->orderBy('sort_order'), 'seoMeta'])
            ->firstOrFail();

        return $this->renderCatalog($request, category: $category);
    }

    public function brand(Request $request, string $slug): View
    {
        $brand = Brand::query()
            ->where('slug', $slug)
            ->where('is_active', true)
            ->with('seoMeta')
            ->firstOrFail();

        return $this->renderCatalog($request, brand: $brand);
    }

    public function search(Request $request): View
    {
        return $this->renderCatalog($request, isSearch: true);
    }

    private function renderCatalog(
        Request $request,
        ?Category $category = null,
        ?Brand $brand = null,
        bool $isSearch = false,
    ): View {
        $filters = $request->only(['category', 'brand', 'q', 'min_price', 'max_price', 'in_stock', 'attr', 'sort']);
        $products = $this->filterService->filter($filters, category: $category, brandId: $brand?->id, perPage: 12);

        $categories = Category::query()
            ->whereNull('parent_id')
            ->where('is_active', true)
            ->with(['children' => fn ($q) => $q->where('is_active', true)->orderBy('sort_order')])
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $brands = Brand::query()->where('is_active', true)->orderBy('name')->get(['id', 'name', 'slug']);

        $filterableAttributes = Attribute::query()
            ->where('is_filterable', true)
            ->with('values')
            ->orderBy('sort_order')
            ->get();

        $hasActiveFilters = count(array_filter([
            $filters['category'] ?? null,
            $filters['brand'] ?? null,
            $filters['q'] ?? null,
            $filters['min_price'] ?? null,
            $filters['max_price'] ?? null,
            $filters['in_stock'] ?? null,
            ! empty($filters['attr']) ? true : null,
        ])) > 0;

        $pageTitle = match (true) {
            $category !== null => $category->seoMeta?->meta_title ?: $category->name,
            $brand !== null => $brand->seoMeta?->meta_title ?: $brand->name,
            $isSearch => 'Search: '.trim((string) ($filters['q'] ?? '')),
            default => 'Shop All Apparel',
        };

        return view('storefront.shop', [
            'products' => $products,
            'activeCategory' => $category,
            'activeBrand' => $brand,
            'isSearch' => $isSearch,
            'categories' => $categories,
            'brands' => $brands,
            'filterableAttributes' => $filterableAttributes,
            'filters' => $filters,
            'hasActiveFilters' => $hasActiveFilters,
            'pageTitle' => $pageTitle,
        ]);
    }
}
