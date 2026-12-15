<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Http\Requests\Storefront\CustomerAddressRequest;
use App\Models\CustomerAddress;
use App\Models\Order;
use App\Models\User;
use App\Rules\BangladeshPhone;
use App\Services\Orders\OrderFulfillmentService;
use App\Support\BangladeshLocations;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;
use InvalidArgumentException;

class AccountController extends Controller
{
    public function __invoke(Request $request): View
    {
        /** @var User $customer */
        $customer = $request->user('web');
        $customer->load(['customerProfile', 'addresses']);

        $recentOrders = $customer->orders()->with('items')->limit(5)->get();
        $wishlistCount = $customer->wishlists()->count();

        return view('storefront.account.dashboard', [
            'customer' => $customer,
            'recentOrders' => $recentOrders,
            'wishlistCount' => $wishlistCount,
        ]);
    }

    public function profile(Request $request): View
    {
        /** @var User $customer */
        $customer = $request->user('web');
        $customer->load('customerProfile');

        return view('storefront.account.profile', ['customer' => $customer]);
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        /** @var User $customer */
        $customer = $request->user('web');

        if ($request->filled('phone')) {
            $request->merge(['phone' => BangladeshPhone::normalize((string) $request->input('phone'))]);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:191', Rule::unique('users', 'email')->ignore($customer->id)],
            'phone' => ['nullable', 'string', new BangladeshPhone, Rule::unique('users', 'phone')->ignore($customer->id)],
            'marketing_opt_in' => ['nullable', 'boolean'],
        ]);

        $customer->update([
            'name' => $validated['name'],
            'email' => strtolower($validated['email']),
            'phone' => $validated['phone'] ?? null,
        ]);

        $customer->customerProfile()->updateOrCreate([], [
            'marketing_opt_in' => $request->boolean('marketing_opt_in'),
        ]);

        return back()->with('status', 'Profile updated successfully.');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        /** @var User $customer */
        $customer = $request->user('web');

        $validated = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);

        if (! Hash::check($validated['current_password'], $customer->password)) {
            return back()->withErrors(['current_password' => 'Current password does not match.']);
        }

        $customer->update(['password' => $validated['password']]);

        return back()->with('status', 'Password updated successfully.');
    }

    public function addresses(Request $request): View
    {
        /** @var User $customer */
        $customer = $request->user('web');

        return view('storefront.account.addresses', [
            'customer' => $customer,
            'addresses' => $customer->addresses()->orderByDesc('is_default_shipping')->get(),
            'locations' => BangladeshLocations::divisionsWithDistricts(),
        ]);
    }

    public function storeAddress(CustomerAddressRequest $request): RedirectResponse
    {
        /** @var User $customer */
        $customer = $request->user('web');
        $data = $request->validated();

        if ($request->boolean('is_default_shipping')) {
            $customer->addresses()->update(['is_default_shipping' => false]);
        }

        $customer->addresses()->create([
            'label' => $data['label'],
            'recipient_name' => $data['recipient_name'],
            'phone' => $data['phone'],
            'division' => $data['division'],
            'district' => $data['district'],
            'upazila_thana' => $data['upazila_thana'],
            'postal_code' => $data['postal_code'] ?? null,
            'address_line' => $data['address_line'],
            'is_default_shipping' => $request->boolean('is_default_shipping'),
        ]);

        return back()->with('status', 'Address added to your address book.');
    }

    public function destroyAddress(Request $request, CustomerAddress $address): RedirectResponse
    {
        /** @var User $customer */
        $customer = $request->user('web');
        abort_unless($address->user_id === $customer->id, 403);

        $address->delete();

        return back()->with('status', 'Address removed.');
    }

    public function orders(Request $request): View
    {
        /** @var User $customer */
        $customer = $request->user('web');

        return view('storefront.account.orders', [
            'customer' => $customer,
            'orders' => $customer->orders()->with('items')->paginate(10),
        ]);
    }

    public function showOrder(Request $request, Order $order): View
    {
        /** @var User $customer */
        $customer = $request->user('web');
        abort_unless($order->user_id === $customer->id, 403);

        $order->load([
            'items',
            'shipments.courier',
            'statusHistories' => fn ($q) => $q->where('is_customer_visible', true),
        ]);

        return view('storefront.account.order-show', [
            'customer' => $customer,
            'order' => $order,
        ]);
    }

    public function orderInvoice(Request $request, Order $order): View
    {
        /** @var User $customer */
        $customer = $request->user('web');
        abort_unless($order->user_id === $customer->id, 403);

        $order->load(['items', 'payments', 'shipments.courier']);

        return view('invoices.order', ['order' => $order]);
    }

    public function cancelOrder(Request $request, Order $order, OrderFulfillmentService $fulfillmentService): RedirectResponse
    {
        /** @var User $customer */
        $customer = $request->user('web');
        abort_unless($order->user_id === $customer->id, 403);

        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:300'],
        ]);

        try {
            $fulfillmentService->requestCustomerCancellation($order, $customer, $validated['reason']);
        } catch (InvalidArgumentException $exception) {
            return back()->withErrors(['order' => $exception->getMessage()]);
        }

        return back()->with('status', "Order {$order->order_number} has been cancelled.");
    }

    public function requestReturn(Request $request, Order $order, OrderFulfillmentService $fulfillmentService): RedirectResponse
    {
        /** @var User $customer */
        $customer = $request->user('web');
        abort_unless($order->user_id === $customer->id, 403);

        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:300'],
        ]);

        try {
            $fulfillmentService->requestCustomerReturn($order, $customer, $validated['reason']);
        } catch (InvalidArgumentException $exception) {
            return back()->withErrors(['order' => $exception->getMessage()]);
        }

        return back()->with('status', "Return request submitted for order {$order->order_number}.");
    }

    public function wishlist(Request $request): View
    {
        /** @var User $customer */
        $customer = $request->user('web');

        $items = $customer->wishlists()
            ->with(['product.images', 'product.category:id,name,slug', 'product.brand:id,name,slug'])
            ->get()
            ->filter(fn ($w): bool => $w->product !== null);

        return view('storefront.account.wishlist', [
            'customer' => $customer,
            'wishlistItems' => $items,
        ]);
    }
}
