<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ProductStatus;
use App\Enums\ProductType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ProductRequest;
use App\Models\Attribute;
use App\Models\Brand;
use App\Models\Product;
use App\Models\ProductImage;
use App\Services\ActivityLogger;
use App\Services\Catalog\CategoryTreeService;
use App\Services\Catalog\ProductService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function __construct(
        private readonly ProductService $productService,
        private readonly CategoryTreeService $categoryTreeService,
        private readonly ActivityLogger $activityLogger,
    ) {}

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $categoryId = $request->query('category_id');
        $brandId = $request->query('brand_id');
        $status = (string) $request->query('status', '');
        $type = (string) $request->query('type', '');

        $products = Product::query()
            ->with(['category', 'brand', 'primaryImage'])
            ->withCount('variants')
            ->when($search !== '', fn ($q) => $q->where(fn ($sq) => $sq
                ->where('name', 'like', "%{$search}%")
                ->orWhere('sku', 'like', "%{$search}%")
                ->orWhere('slug', 'like', "%{$search}%")))
            ->when($categoryId, fn ($q) => $q->where('category_id', $categoryId))
            ->when($brandId, fn ($q) => $q->where('brand_id', $brandId))
            ->when($status !== '', fn ($q) => $q->where('status', $status))
            ->when($type !== '', fn ($q) => $q->where('product_type', $type))
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return view('admin.products.index', [
            'products' => $products,
            'categories' => $this->categoryTreeService->flatHierarchy(),
            'brands' => Brand::query()->orderBy('name')->get(),
            'statuses' => ProductStatus::cases(),
            'types' => ProductType::cases(),
            'filters' => [
                'search' => $search,
                'category_id' => $categoryId,
                'brand_id' => $brandId,
                'status' => $status,
                'type' => $type,
            ],
        ]);
    }

    public function create(): View
    {
        return view('admin.products.form', $this->formData(new Product([
            'product_type' => ProductType::Simple,
            'status' => ProductStatus::Draft,
            'track_inventory' => true,
            'low_stock_threshold' => 5,
        ])));
    }

    public function store(ProductRequest $request): RedirectResponse
    {
        $product = $this->productService->create(
            data: $request->validated(),
            uploadedImages: (array) $request->file('images', []),
            actor: $request->user('admin'),
        );

        return redirect()
            ->route('admin.products.edit', $product)
            ->with('status', "Product '{$product->name}' created successfully.");
    }

    public function edit(Product $product): View
    {
        $product->load([
            'secondaryCategories',
            'images',
            'variants.attributeValues',
            'attributeValues',
            'relatedProducts',
            'seoMeta',
        ]);

        return view('admin.products.form', $this->formData($product));
    }

    public function update(ProductRequest $request, Product $product): RedirectResponse
    {
        $updated = $this->productService->update(
            product: $product,
            data: $request->validated(),
            uploadedImages: (array) $request->file('images', []),
            actor: $request->user('admin'),
        );

        return redirect()
            ->route('admin.products.edit', $updated)
            ->with('status', "Product '{$updated->name}' updated successfully.");
    }

    public function destroy(Request $request, Product $product): RedirectResponse
    {
        $name = $product->name;
        $sku = $product->sku;
        $product->delete();

        $this->activityLogger->log(
            logName: 'product',
            event: 'deleted',
            description: "Archived/soft-deleted product {$name} ({$sku}). Inventory ledger preserved.",
            causer: $request->user('admin'),
            subject: $product,
            request: $request,
        );

        return redirect()->route('admin.products.index')->with('status', 'Product deleted successfully.');
    }

    public function bulkAction(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'action' => ['required', 'in:publish,draft,archive,delete'],
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:products,id'],
        ]);

        $admin = $request->user('admin');
        $action = $validated['action'];

        if ($action === 'publish' && ! $admin->can('products.publish')) {
            abort(403, 'You do not have permission to publish products.');
        }

        if ($action === 'delete' && ! $admin->can('products.delete')) {
            abort(403, 'You do not have permission to delete products.');
        }

        $query = Product::query()->whereIn('id', $validated['ids']);

        match ($action) {
            'publish' => $query->update(['status' => ProductStatus::Published->value, 'published_at' => now()]),
            'draft' => $query->update(['status' => ProductStatus::Draft->value]),
            'archive' => $query->update(['status' => ProductStatus::Archived->value]),
            'delete' => $query->delete(),
        };

        return redirect()->route('admin.products.index')->with('status', 'Bulk action applied successfully.');
    }

    public function setPrimaryImage(Product $product, ProductImage $image): RedirectResponse
    {
        abort_unless($image->product_id === $product->id, 404);
        $this->productService->setPrimaryImage($image);

        return back()->with('status', 'Main product image updated.');
    }

    public function destroyImage(Product $product, ProductImage $image): RedirectResponse
    {
        abort_unless($image->product_id === $product->id, 404);
        $this->productService->deleteImage($image);

        return back()->with('status', 'Product image deleted.');
    }

    /**
     * @return array<string, mixed>
     */
    private function formData(Product $product): array
    {
        return [
            'product' => $product,
            'categories' => $this->categoryTreeService->flatHierarchy(),
            'brands' => Brand::query()->where('is_active', true)->orderBy('name')->get(),
            'attributes' => Attribute::query()->with('values')->orderBy('sort_order')->orderBy('name')->get(),
            'relatedCandidates' => Product::query()
                ->when($product->exists, fn ($q) => $q->where('id', '!=', $product->id))
                ->orderBy('name')
                ->limit(100)
                ->get(['id', 'name', 'sku']),
            'statuses' => ProductStatus::cases(),
            'types' => ProductType::cases(),
        ];
    }
}
