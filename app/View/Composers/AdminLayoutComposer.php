<?php

namespace App\View\Composers;

use App\Enums\OrderStatus;
use App\Models\Order;
use Illuminate\View\View;

class AdminLayoutComposer
{
    public function compose(View $view): void
    {
        $pendingQuery = Order::query()->where('status', OrderStatus::Pending);

        $view->with([
            'pendingOrdersCount' => (clone $pendingQuery)->count(),
            'pendingOrdersList' => (clone $pendingQuery)
                ->latest('placed_at')
                ->limit(6)
                ->get(['id', 'order_number', 'customer_name', 'grand_total', 'placed_at']),
        ]);
    }
}

