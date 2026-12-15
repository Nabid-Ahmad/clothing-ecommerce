<?php

namespace App\Http\Controllers\Storefront;

use App\Actions\Checkout\PlaceCodOrderAction;
use App\Exceptions\InsufficientStockException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Storefront\CheckoutRequest;
use App\Models\Order;
use App\Services\Cart\CartService;
use App\Support\BangladeshLocations;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use InvalidArgumentException;

class CheckoutController extends Controller
{
    public function __construct(
        private readonly CartService $cartService,
        private readonly PlaceCodOrderAction $placeOrder,
    ) {}

    public function index(Request $request): View|RedirectResponse
    {
        $cart = $this->cartService->summary($request);

        if ($cart['items'] === []) {
            return redirect()->route('cart.index')->withErrors(['cart' => 'Add at least one item before checking out.']);
        }

        $customer = $request->user('web');
        $customer?->load('addresses');
        $defaultAddress = $customer?->addresses->firstWhere('is_default_shipping', true) ?? $customer?->addresses->first();

        return view('storefront.checkout', [
            'cart' => $cart,
            'customer' => $customer,
            'defaultAddress' => $defaultAddress,
            'locations' => BangladeshLocations::divisionsWithDistricts(),
        ]);
    }

    public function store(CheckoutRequest $request): RedirectResponse
    {
        try {
            $order = $this->placeOrder->execute($request, $request->validated());
        } catch (InsufficientStockException|InvalidArgumentException $exception) {
            return back()->withInput()->withErrors(['checkout' => $exception->getMessage()]);
        }

        $request->session()->put('last_placed_order', $order->order_number);

        return redirect()->route('checkout.success', ['orderNumber' => $order->order_number]);
    }

    public function success(Request $request, string $orderNumber): View
    {
        $order = Order::query()
            ->where('order_number', $orderNumber)
            ->with('items')
            ->firstOrFail();

        $customer = $request->user('web');
        $isOwner = $customer !== null && $order->user_id === $customer->id;
        $isSessionOrder = $request->session()->get('last_placed_order') === $order->order_number;

        abort_unless($isOwner || $isSessionOrder, 403);

        return view('storefront.checkout-success', [
            'order' => $order,
        ]);
    }
}
