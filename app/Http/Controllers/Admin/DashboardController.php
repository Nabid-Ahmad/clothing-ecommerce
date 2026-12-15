<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Enums\ProductStatus;
use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Order;
use App\Models\Product;
use App\Services\Reports\SalesReportService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(private readonly SalesReportService $reports) {}

    public function __invoke(Request $request): View
    {
        $admin = $request->user('admin');
        $canSeeSales = $admin?->can('reports.view') ?? false;

        $data = [
            'canSeeSales' => $canSeeSales,
            'recentActivities' => ActivityLog::query()->with('causer')->latest('created_at')->limit(8)->get(),
            'needsAttention' => [
                'pending_orders' => Order::query()->where('status', OrderStatus::Pending)->count(),
                'processing_orders' => Order::query()->whereIn('status', [OrderStatus::Confirmed, OrderStatus::Processing, OrderStatus::Packed])->count(),
                'out_of_stock' => Product::query()->where('status', ProductStatus::Published)->where('track_inventory', true)->where('stock_quantity', '<=', 0)->count(),
                'low_stock' => Product::query()->where('status', ProductStatus::Published)->where('track_inventory', true)
                    ->where('stock_quantity', '>', 0)->whereColumn('stock_quantity', '<=', 'low_stock_threshold')->count(),
            ],
        ];

        if ($canSeeSales) {
            $todayFrom = now()->startOfDay();
            $monthFrom = now()->subDays(29)->startOfDay();
            $now = now();

            $data['today'] = $this->reports->summary($todayFrom, $now);
            $data['month'] = $this->reports->summary($monthFrom, $now);
            $data['daily'] = $this->reports->daily(now()->subDays(13)->startOfDay(), $now)->values();
            $data['topProducts'] = $this->reports->topProducts($monthFrom, $now, 5);
            $data['recentOrders'] = Order::query()->latest('placed_at')->limit(6)->get();
            $data['lowStockProducts'] = Product::query()->where('status', ProductStatus::Published)->where('track_inventory', true)
                ->whereColumn('stock_quantity', '<=', 'low_stock_threshold')->orderBy('stock_quantity')->limit(6)->get(['id', 'name', 'sku', 'stock_quantity', 'low_stock_threshold']);
        }

        return view('admin.dashboard', $data);
    }
}
