<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Enums\UserStatus;
use App\Enums\UserType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CustomerStatusUpdateRequest;
use App\Models\CustomerProfile;
use App\Models\Order;
use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class CustomerController extends Controller
{
    public function __construct(
        private readonly ActivityLogger $activityLogger,
    ) {}

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $status = (string) $request->query('status', '');
        $sort = (string) $request->query('sort', 'newest');

        $customers = User::query()
            ->where('user_type', UserType::Customer)
            ->with('customerProfile')
            ->withCount('orders')
            ->when($search !== '', fn ($q) => $q->where(fn ($sq) => $sq
                ->where('name', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%")
                ->orWhere('phone', 'like', "%{$search}%")))
            ->when(UserStatus::tryFrom($status) !== null, fn ($q) => $q->where('status', $status))
            ->when($sort === 'top_spenders', fn ($q) => $q->orderByDesc(
                CustomerProfile::query()->select('total_spent')->whereColumn('customer_profiles.user_id', 'users.id')->limit(1)
            ))
            ->when($sort === 'most_orders', fn ($q) => $q->orderByDesc('orders_count'))
            ->when($sort === 'recent_login', fn ($q) => $q->orderByDesc('last_login_at'))
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        $base = User::query()->where('user_type', UserType::Customer);

        return view('admin.customers.index', [
            'customers' => $customers,
            'search' => $search,
            'status' => $status,
            'sort' => $sort,
            'statuses' => UserStatus::cases(),
            'summary' => [
                'total' => (clone $base)->count(),
                'active' => (clone $base)->where('status', UserStatus::Active)->count(),
                'blocked' => (clone $base)->whereIn('status', [UserStatus::Inactive, UserStatus::Banned])->count(),
                'new_30_days' => (clone $base)->where('created_at', '>=', now()->subDays(30))->count(),
            ],
        ]);
    }

    public function show(User $customer): View
    {
        $this->ensureCustomer($customer);

        $customer->load(['customerProfile', 'addresses']);

        $orders = $customer->orders()->with('items')->limit(10)->get();

        $lifetime = Order::query()
            ->where('user_id', $customer->id)
            ->whereNotIn('status', [OrderStatus::Cancelled, OrderStatus::Refunded, OrderStatus::Returned])
            ->selectRaw('count(*) as orders_count, coalesce(sum(grand_total), 0) as spent')
            ->first();

        return view('admin.customers.show', [
            'customer' => $customer,
            'orders' => $orders,
            'ordersCount' => (int) ($lifetime->orders_count ?? 0),
            'lifetimeSpent' => (float) ($lifetime->spent ?? 0),
            'wishlistCount' => $customer->wishlists()->count(),
            'statuses' => UserStatus::cases(),
        ]);
    }

    public function updateStatus(CustomerStatusUpdateRequest $request, User $customer): RedirectResponse
    {
        $this->ensureCustomer($customer);

        $newStatus = UserStatus::from($request->validated('status'));

        if ($customer->status === $newStatus) {
            return back()->withErrors(['status' => "Customer is already {$newStatus->label()}."]);
        }

        $previous = $customer->status;
        $customer->forceFill(['status' => $newStatus, 'remember_token' => null])->save();

        if ($newStatus !== UserStatus::Active) {
            $this->revokeSessions($customer);
        }

        $this->activityLogger->log(
            logName: 'customer',
            event: 'status_changed',
            description: "Customer {$customer->email} changed from {$previous->label()} to {$newStatus->label()}.",
            causer: $request->user('admin'),
            subject: $customer,
            properties: [
                'from' => $previous->value,
                'to' => $newStatus->value,
                'reason' => $request->validated('reason'),
            ],
        );

        return back()->with('status', "Customer marked as {$newStatus->label()}.");
    }

    public function updateNotes(Request $request, User $customer): RedirectResponse
    {
        $this->ensureCustomer($customer);

        $validated = $request->validate([
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        CustomerProfile::query()->updateOrCreate(
            ['user_id' => $customer->id],
            ['notes' => $validated['notes'] ?? null],
        );

        $this->activityLogger->log(
            logName: 'customer',
            event: 'notes_updated',
            description: "Internal notes updated for customer {$customer->email}.",
            causer: $request->user('admin'),
            subject: $customer,
        );

        return back()->with('status', 'Customer notes saved.');
    }

    private function ensureCustomer(User $user): void
    {
        abort_unless($user->isCustomer(), 404);
    }

    private function revokeSessions(User $customer): void
    {
        if (config('session.driver') === 'database') {
            DB::table(config('session.table', 'sessions'))->where('user_id', $customer->id)->delete();
        }
    }
}
