<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Rules\BangladeshPhone;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OrderTrackingController extends Controller
{
    public function index(Request $request): View
    {
        $order = null;
        $notFound = false;

        if ($request->filled('order_number') && $request->filled('phone')) {
            $orderNumber = strtoupper(trim((string) $request->input('order_number')));
            $phone = BangladeshPhone::normalize((string) $request->input('phone'));

            $order = Order::query()
                ->where('order_number', $orderNumber)
                ->where('customer_phone', $phone)
                ->with([
                    'items',
                    'shipments.courier',
                    'statusHistories' => fn ($q) => $q->where('is_customer_visible', true),
                ])
                ->first();

            $notFound = $order === null;
        }

        return view('storefront.track-order', [
            'order' => $order,
            'notFound' => $notFound,
        ]);
    }
}
