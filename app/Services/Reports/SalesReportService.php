<?php

namespace App\Services\Reports;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\OrderItem;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class SalesReportService
{
    /**
     * Statuses that no longer count as revenue.
     *
     * @return list<string>
     */
    private function excludedStatuses(): array
    {
        return [OrderStatus::Cancelled->value, OrderStatus::Returned->value, OrderStatus::Refunded->value];
    }

    /**
     * @return Builder<Order>
     */
    private function countedOrders(CarbonInterface $from, CarbonInterface $to): Builder
    {
        return Order::query()
            ->whereBetween('placed_at', [$from, $to])
            ->whereNotIn('status', $this->excludedStatuses());
    }

    /**
     * @return array{orders: int, revenue: float, discounts: float, shipping: float, average_order_value: float, cancelled: int, returned: int, unique_customers: int}
     */
    public function summary(CarbonInterface $from, CarbonInterface $to): array
    {
        $row = $this->countedOrders($from, $to)
            ->selectRaw('COUNT(*) as orders, COALESCE(SUM(grand_total),0) as revenue, COALESCE(SUM(discount_amount),0) as discounts, COALESCE(SUM(shipping_cost),0) as shipping, COUNT(DISTINCT customer_phone) as customers')
            ->first();

        $orders = (int) $row->orders;
        $revenue = round((float) $row->revenue, 2);

        $problem = Order::query()
            ->whereBetween('placed_at', [$from, $to])
            ->whereIn('status', [OrderStatus::Cancelled->value, OrderStatus::Returned->value, OrderStatus::Refunded->value])
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return [
            'orders' => $orders,
            'revenue' => $revenue,
            'discounts' => round((float) $row->discounts, 2),
            'shipping' => round((float) $row->shipping, 2),
            'average_order_value' => $orders > 0 ? round($revenue / $orders, 2) : 0.0,
            'cancelled' => (int) ($problem[OrderStatus::Cancelled->value] ?? 0),
            'returned' => (int) (($problem[OrderStatus::Returned->value] ?? 0) + ($problem[OrderStatus::Refunded->value] ?? 0)),
            'unique_customers' => (int) $row->customers,
        ];
    }

    /**
     * Revenue and order count per calendar day (days with no sales are included as zero).
     *
     * @return Collection<string, array{date: string, orders: int, revenue: float}>
     */
    public function daily(CarbonInterface $from, CarbonInterface $to): Collection
    {
        $rows = $this->countedOrders($from, $to)->get(['placed_at', 'grand_total'])
            ->groupBy(fn (Order $order): string => $order->placed_at->format('Y-m-d'));

        $days = collect();
        for ($day = $from->copy()->startOfDay(); $day->lte($to); $day->addDay()) {
            $key = $day->format('Y-m-d');
            $group = $rows->get($key, collect());
            $days->put($key, [
                'date' => $key,
                'orders' => $group->count(),
                'revenue' => round((float) $group->sum('grand_total'), 2),
            ]);
        }

        return $days;
    }

    /**
     * @return Collection<int, object{product_name: string, sku: string, quantity: int, revenue: float}>
     */
    public function topProducts(CarbonInterface $from, CarbonInterface $to, int $limit = 10): Collection
    {
        return OrderItem::query()
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->whereBetween('orders.placed_at', [$from, $to])
            ->whereNotIn('orders.status', $this->excludedStatuses())
            ->whereNull('orders.deleted_at')
            ->groupBy('order_items.product_id', 'order_items.product_name', 'order_items.sku')
            ->orderByDesc(DB::raw('SUM(order_items.line_total)'))
            ->limit($limit)
            ->get([
                'order_items.product_name',
                'order_items.sku',
                DB::raw('SUM(order_items.quantity) as quantity'),
                DB::raw('SUM(order_items.line_total) as revenue'),
            ]);
    }

    /**
     * @return Collection<string, int>
     */
    public function statusBreakdown(CarbonInterface $from, CarbonInterface $to): Collection
    {
        return Order::query()
            ->whereBetween('placed_at', [$from, $to])
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status')
            ->map(fn ($total): int => (int) $total);
    }

    /**
     * @return Collection<string, array{orders: int, revenue: float}>
     */
    public function paymentMethodBreakdown(CarbonInterface $from, CarbonInterface $to): Collection
    {
        return $this->countedOrders($from, $to)
            ->selectRaw('payment_method, COUNT(*) as orders, COALESCE(SUM(grand_total),0) as revenue')
            ->groupBy('payment_method')
            ->get()
            ->mapWithKeys(fn ($row): array => [(string) ($row->payment_method->value ?? $row->payment_method) => [
                'orders' => (int) $row->orders,
                'revenue' => round((float) $row->revenue, 2),
            ]]);
    }
}
