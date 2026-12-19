<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Inventory\AdjustStockAction;
use App\Enums\ProductType;
use App\Enums\StockMovementType;
use App\Exceptions\InsufficientStockException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StockAdjustmentRequest;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\StockMovement;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class InventoryController extends Controller
{
    public function __construct(
        private readonly AdjustStockAction $adjustStock,
    ) {}

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $stockFilter = (string) $request->query('stock_status', '');

        $products = Product::query()
            ->with(['category', 'brand', 'variants'])
            ->when($search !== '', fn ($q) => $q->where(fn ($sq) => $sq
                ->where('name', 'like', "%{$search}%")
                ->orWhere('sku', 'like', "%{$search}%")
                ->orWhereHas('variants', fn ($vq) => $vq->where('sku', 'like', "%{$search}%"))))
            ->when($stockFilter === 'out', fn ($q) => $q->where(fn ($sq) => $sq
                ->where(fn ($simple) => $simple->where('product_type', ProductType::Simple)->where('stock_quantity', '<=', 0))
                ->orWhereHas('variants', fn ($vq) => $vq->where('is_active', true)->where('stock_quantity', '<=', 0))))
            ->when($stockFilter === 'low', fn ($q) => $q->where(fn ($sq) => $sq
                ->where(fn ($simple) => $simple->where('product_type', ProductType::Simple)
                    ->where('stock_quantity', '>', 0)
                    ->whereColumn('stock_quantity', '<=', 'low_stock_threshold'))
                ->orWhereHas('variants', fn ($vq) => $vq->where('is_active', true)
                    ->where('stock_quantity', '>', 0)
                    ->whereColumn('stock_quantity', '<=', 'low_stock_threshold'))))
            ->when($stockFilter === 'in', fn ($q) => $q->whereColumn('stock_quantity', '>', 'low_stock_threshold'))
            ->orderBy('stock_quantity')
            ->paginate(15)
            ->withQueryString();

        $simpleLowCount = Product::query()
            ->where('product_type', ProductType::Simple)
            ->where('track_inventory', true)
            ->where('stock_quantity', '>', 0)
            ->whereColumn('stock_quantity', '<=', 'low_stock_threshold')
            ->count();

        $variantLowCount = ProductVariant::query()
            ->where('is_active', true)
            ->where('stock_quantity', '>', 0)
            ->whereColumn('stock_quantity', '<=', 'low_stock_threshold')
            ->whereHas('product', fn ($q) => $q->where('product_type', ProductType::Variable)->where('track_inventory', true))
            ->count();

        $simpleOutCount = Product::query()
            ->where('product_type', ProductType::Simple)
            ->where('track_inventory', true)
            ->where('stock_quantity', '<=', 0)
            ->count();

        $variantOutCount = ProductVariant::query()
            ->where('is_active', true)
            ->where('stock_quantity', '<=', 0)
            ->whereHas('product', fn ($q) => $q->where('product_type', ProductType::Variable)->where('track_inventory', true))
            ->count();

        $simpleValuation = (float) Product::query()
            ->where('product_type', ProductType::Simple)
            ->selectRaw('COALESCE(SUM(stock_quantity * COALESCE(cost_price, 0)), 0) as total')
            ->value('total');

        $variantValuation = (float) ProductVariant::query()
            ->join('products', 'products.id', '=', 'product_variants.product_id')
            ->whereNull('products.deleted_at')
            ->whereNull('product_variants.deleted_at')
            ->where('products.product_type', ProductType::Variable->value)
            ->selectRaw('COALESCE(SUM(product_variants.stock_quantity * COALESCE(product_variants.cost_price, products.cost_price, 0)), 0) as total')
            ->value('total');

        $summary = [
            'total_units' => (int) Product::query()->sum('stock_quantity'),
            'low_stock_count' => $simpleLowCount + $variantLowCount,
            'out_of_stock_count' => $simpleOutCount + $variantOutCount,
            'valuation' => round($simpleValuation + $variantValuation, 2),
        ];

        $adjustableProducts = Product::query()
            ->with('variants:id,product_id,name,sku,stock_quantity')
            ->orderBy('name')
            ->get(['id', 'name', 'sku', 'product_type', 'stock_quantity']);

        return view('admin.inventory.index', [
            'products' => $products,
            'summary' => $summary,
            'adjustableProducts' => $adjustableProducts,
            'preselectedProductId' => $request->query('product_id'),
            'movementTypes' => [
                StockMovementType::StockIn,
                StockMovementType::StockOut,
                StockMovementType::Adjustment,
                StockMovementType::Damage,
                StockMovementType::ReturnRestock,
                StockMovementType::TransferIn,
                StockMovementType::TransferOut,
            ],
            'search' => $search,
            'stockFilter' => $stockFilter,
        ]);
    }

    public function adjust(StockAdjustmentRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $product = Product::query()->findOrFail($data['product_id']);
        $variant = ! empty($data['product_variant_id'])
            ? ProductVariant::query()->findOrFail($data['product_variant_id'])
            : null;

        try {
            $this->adjustStock->execute(
                product: $product,
                type: StockMovementType::from($data['type']),
                quantity: (int) $data['quantity'],
                variant: $variant,
                actor: $request->user('admin'),
                reason: $data['reason'],
                note: $data['note'] ?? null,
                unitCost: isset($data['unit_cost']) ? (float) $data['unit_cost'] : null,
                isAbsoluteTarget: $request->boolean('is_absolute_target'),
            );
        } catch (InsufficientStockException|InvalidArgumentException $exception) {
            return back()->withInput()->withErrors(['quantity' => $exception->getMessage()]);
        }

        return redirect()->route('admin.inventory.index')->with('status', 'Stock movement recorded successfully.');
    }

    public function movements(Request $request): View
    {
        $type = (string) $request->query('type', '');
        $search = trim((string) $request->query('search', ''));

        $baseQuery = StockMovement::query()
            ->when($type !== '', fn ($q) => $q->where('type', $type))
            ->when($search !== '', fn ($q) => $q->where(fn ($sq) => $sq
                ->where('reason', 'like', "%{$search}%")
                ->orWhereHas('product', fn ($pq) => $pq->withTrashed()->where('name', 'like', "%{$search}%")->orWhere('sku', 'like', "%{$search}%"))
                ->orWhereHas('variant', fn ($vq) => $vq->withTrashed()->where('sku', 'like', "%{$search}%"))));

        $summary = [
            'total_entries' => (clone $baseQuery)->count(),
            'units_added' => (int) (clone $baseQuery)->where('quantity_change', '>', 0)->sum('quantity_change'),
            'units_deducted' => abs((int) (clone $baseQuery)->where('quantity_change', '<', 0)->sum('quantity_change')),
        ];

        $movements = (clone $baseQuery)
            ->with(['product', 'variant', 'creator'])
            ->latest('created_at')
            ->paginate(25)
            ->withQueryString();

        return view('admin.inventory.movements', [
            'movements' => $movements,
            'summary' => $summary,
            'types' => StockMovementType::cases(),
            'type' => $type,
            'search' => $search,
        ]);
    }

    public function export(): StreamedResponse
    {
        $filename = 'inventory-report-'.now()->format('Y-m-d').'.csv';

        return response()->streamDownload(function (): void {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['Product', 'Type', 'SKU', 'Variant', 'Stock Quantity', 'Low Stock Threshold', 'Cost Price (BDT)', 'Regular Price (BDT)']);

            Product::query()->with('variants')->orderBy('name')->chunk(100, function ($products) use ($handle): void {
                foreach ($products as $product) {
                    if ($product->product_type === ProductType::Variable && $product->variants->isNotEmpty()) {
                        foreach ($product->variants as $variant) {
                            fputcsv($handle, [
                                $product->name,
                                'variable',
                                $variant->sku,
                                $variant->name,
                                $variant->stock_quantity,
                                $variant->low_stock_threshold,
                                $variant->cost_price ?? $product->cost_price,
                                $variant->regular_price ?? $product->regular_price,
                            ]);
                        }
                    } else {
                        fputcsv($handle, [
                            $product->name,
                            $product->product_type->value,
                            $product->sku,
                            '—',
                            $product->stock_quantity,
                            $product->low_stock_threshold,
                            $product->cost_price,
                            $product->regular_price,
                        ]);
                    }
                }
            });

            fclose($handle);
        }, $filename, ['Content-Type' => 'text/csv']);
    }
}
