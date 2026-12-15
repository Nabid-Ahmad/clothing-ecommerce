<?php

namespace App\Http\Controllers\Admin;

use App\Enums\CouponType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CouponRequest;
use App\Models\Coupon;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CouponController extends Controller
{
    public function __construct(
        private readonly ActivityLogger $activityLogger,
    ) {}

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $status = (string) $request->query('status', '');

        $coupons = Coupon::query()
            ->when($search !== '', fn ($q) => $q->where(fn ($sq) => $sq
                ->where('code', 'like', '%'.strtoupper($search).'%')
                ->orWhere('name', 'like', "%{$search}%")))
            ->when($status === 'active', fn ($q) => $q->where('is_active', true)
                ->where(fn ($sq) => $sq->whereNull('expires_at')->orWhere('expires_at', '>', now())))
            ->when($status === 'inactive', fn ($q) => $q->where('is_active', false))
            ->when($status === 'expired', fn ($q) => $q->whereNotNull('expires_at')->where('expires_at', '<=', now()))
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return view('admin.coupons.index', [
            'coupons' => $coupons,
            'search' => $search,
            'status' => $status,
        ]);
    }

    public function create(): View
    {
        return view('admin.coupons.form', [
            'coupon' => new Coupon([
                'discount_type' => CouponType::Percentage,
                'is_active' => true,
                'min_order_amount' => 0,
            ]),
            'types' => CouponType::cases(),
        ]);
    }

    public function store(CouponRequest $request): RedirectResponse
    {
        $coupon = Coupon::query()->create($this->payload($request));

        $this->activityLogger->log(
            logName: 'coupon',
            event: 'created',
            description: "Created coupon {$coupon->code}.",
            causer: $request->user('admin'),
            subject: $coupon,
        );

        return redirect()->route('admin.coupons.index')->with('status', "Coupon {$coupon->code} created.");
    }

    public function edit(Coupon $coupon): View
    {
        return view('admin.coupons.form', [
            'coupon' => $coupon,
            'types' => CouponType::cases(),
        ]);
    }

    public function update(CouponRequest $request, Coupon $coupon): RedirectResponse
    {
        $coupon->update($this->payload($request));

        $this->activityLogger->log(
            logName: 'coupon',
            event: 'updated',
            description: "Updated coupon {$coupon->code}.",
            causer: $request->user('admin'),
            subject: $coupon,
        );

        return redirect()->route('admin.coupons.index')->with('status', "Coupon {$coupon->code} updated.");
    }

    public function destroy(Request $request, Coupon $coupon): RedirectResponse
    {
        $coupon->delete();

        $this->activityLogger->log(
            logName: 'coupon',
            event: 'deleted',
            description: "Deleted coupon {$coupon->code}.",
            causer: $request->user('admin'),
            subject: $coupon,
        );

        return redirect()->route('admin.coupons.index')->with('status', "Coupon {$coupon->code} deleted.");
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(CouponRequest $request): array
    {
        $data = $request->validated();

        if ($data['discount_type'] === CouponType::Fixed->value) {
            $data['max_discount_amount'] = null;
        }

        $data['min_order_amount'] = $data['min_order_amount'] ?? 0;

        return $data;
    }
}
