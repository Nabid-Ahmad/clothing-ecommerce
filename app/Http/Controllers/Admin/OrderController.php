<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\ShipmentStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\OrderStatusUpdateRequest;
use App\Http\Requests\Admin\ShipmentCreateRequest;
use App\Models\Courier;
use App\Models\Order;
use App\Models\Shipment;
use App\Services\Couriers\ShipmentService;
use App\Services\Orders\OrderFulfillmentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use InvalidArgumentException;
use RuntimeException;

class OrderController extends Controller
{
    public function __construct(
        private readonly OrderFulfillmentService $fulfillmentService,
        private readonly ShipmentService $shipmentService,
    ) {}

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $status = (string) $request->query('status', '');
        $paymentStatus = (string) $request->query('payment_status', '');
        $paymentMethod = (string) $request->query('payment_method', '');

        $orders = Order::query()
            ->withCount('items')
            ->when($search !== '', fn ($q) => $q->where(fn ($sq) => $sq
                ->where('order_number', 'like', "%{$search}%")
                ->orWhere('customer_name', 'like', "%{$search}%")
                ->orWhere('customer_phone', 'like', "%{$search}%")
                ->orWhere('customer_email', 'like', "%{$search}%")))
            ->when($status !== '', fn ($q) => $q->where('status', $status))
            ->when($paymentStatus !== '', fn ($q) => $q->where('payment_status', $paymentStatus))
            ->when($paymentMethod !== '', fn ($q) => $q->where('payment_method', $paymentMethod))
            ->latest('placed_at')
            ->paginate(15)
            ->withQueryString();

        $summary = [
            'total' => Order::query()->count(),
            'pending' => Order::query()->where('status', OrderStatus::Pending)->count(),
            'processing' => Order::query()->whereIn('status', [OrderStatus::Confirmed, OrderStatus::Processing, OrderStatus::Packed])->count(),
            'delivered' => Order::query()->where('status', OrderStatus::Delivered)->count(),
            'cancelled' => Order::query()->where('status', OrderStatus::Cancelled)->count(),
            'paid_total' => (float) Order::query()->sum('paid_amount'),
            'due_total' => (float) Order::query()->whereNotIn('status', [OrderStatus::Cancelled, OrderStatus::Refunded])->sum('due_amount'),
            'revenue' => (float) Order::query()->whereNotIn('status', [OrderStatus::Cancelled, OrderStatus::Refunded])->sum('grand_total'),
        ];

        return view('admin.orders.index', [
            'orders' => $orders,
            'summary' => $summary,
            'statuses' => OrderStatus::cases(),
            'paymentStatuses' => PaymentStatus::cases(),
            'paymentMethods' => PaymentMethod::cases(),
            'filters' => [
                'search' => $search,
                'status' => $status,
                'payment_status' => $paymentStatus,
                'payment_method' => $paymentMethod,
            ],
        ]);
    }

    public function show(Order $order): View
    {
        $order->load([
            'items',
            'payments.verifier',
            'shipments.courier',
            'statusHistories.changedBy',
            'user',
        ]);

        return view('admin.orders.show', [
            'order' => $order,
            'allowedStatuses' => $order->status->allowedTransitions(),
            'couriers' => Courier::query()->where('is_active', true)->orderBy('name')->get(),
            'shipmentStatuses' => ShipmentStatus::cases(),
        ]);
    }

    public function updateStatus(OrderStatusUpdateRequest $request, Order $order): RedirectResponse
    {
        $data = $request->validated();
        $newStatus = OrderStatus::from($data['status']);

        if ($newStatus === OrderStatus::Cancelled && ! $request->user('admin')->can('orders.cancel')) {
            abort(403, 'You do not have permission to cancel orders.');
        }

        try {
            $this->fulfillmentService->transitionStatus(
                order: $order,
                newStatus: $newStatus,
                actor: $request->user('admin'),
                comment: $data['comment'] ?? null,
                customerVisible: $request->boolean('is_customer_visible', true),
                restoreStockOnCancelOrReturn: $request->boolean('restore_stock', true),
            );
        } catch (InvalidArgumentException $exception) {
            return back()->withErrors(['status' => $exception->getMessage()]);
        }

        return back()->with('status', "Order status updated to {$newStatus->label()}.");
    }

    public function restockReturn(Request $request, Order $order): RedirectResponse
    {
        try {
            $restocked = $this->fulfillmentService->restockReturnedOrder($order, $request->user('admin'));
        } catch (InvalidArgumentException $exception) {
            return back()->withErrors(['status' => $exception->getMessage()]);
        }

        return back()->with('status', $restocked
            ? 'Returned items were added back to stock.'
            : 'Stock for this order was already restored or never deducted.');
    }

    public function updateNote(Request $request, Order $order): RedirectResponse
    {
        $validated = $request->validate([
            'admin_note' => ['nullable', 'string', 'max:2000'],
        ]);

        $order->update(['admin_note' => $validated['admin_note'] ?? null]);

        return back()->with('status', 'Internal admin note saved.');
    }

    public function bulkStatus(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:orders,id'],
            'status' => ['required', Rule::enum(OrderStatus::class)],
        ]);

        $targetStatus = OrderStatus::from($validated['status']);
        if ($targetStatus === OrderStatus::Cancelled && ! $request->user('admin')->can('orders.cancel')) {
            abort(403, 'You do not have permission to cancel orders.');
        }

        $updated = 0;
        foreach (Order::query()->whereIn('id', $validated['ids'])->get() as $order) {
            if ($order->status->canTransitionTo($targetStatus)) {
                $this->fulfillmentService->transitionStatus($order, $targetStatus, $request->user('admin'), 'Bulk status update.');
                $updated++;
            }
        }

        return back()->with('status', "{$updated} order(s) updated to {$targetStatus->label()}.");
    }

    public function createShipment(ShipmentCreateRequest $request, Order $order): RedirectResponse
    {
        $data = $request->validated();
        $courier = Courier::query()->findOrFail($data['courier_id']);

        try {
            $this->shipmentService->createShipment($order, $courier, $data, $request->user('admin'));
        } catch (InvalidArgumentException|RuntimeException $exception) {
            return back()->withErrors(['courier_id' => $exception->getMessage()]);
        }

        return back()->with('status', "Shipment created via {$courier->name}.");
    }

    public function updateShipmentStatus(Request $request, Order $order, Shipment $shipment): RedirectResponse
    {
        abort_unless($shipment->order_id === $order->id, 404);

        $validated = $request->validate([
            'status' => ['required', Rule::enum(ShipmentStatus::class)],
            'failure_reason' => ['nullable', 'string', 'max:255'],
        ]);

        $this->shipmentService->updateStatus(
            shipment: $shipment,
            status: ShipmentStatus::from($validated['status']),
            failureReason: $validated['failure_reason'] ?? null,
            actor: $request->user('admin'),
        );

        return back()->with('status', 'Shipment status updated.');
    }

    public function invoice(Order $order): View
    {
        $order->load(['items', 'payments', 'shipments.courier']);

        return view('invoices.order', [
            'order' => $order,
        ]);
    }
}
