<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PaymentMethod;
use App\Enums\PaymentTransactionStatus;
use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Services\Payments\PaymentGatewayManager;
use App\Services\Payments\PaymentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use InvalidArgumentException;

class PaymentController extends Controller
{
    public function __construct(
        private readonly PaymentService $paymentService,
        private readonly PaymentGatewayManager $gatewayManager,
    ) {}

    public function index(Request $request): View
    {
        $status = (string) $request->query('status', '');
        $gateway = (string) $request->query('gateway', '');

        $payments = Payment::query()
            ->with(['order:id,order_number,customer_name,grand_total', 'verifier:id,name'])
            ->when($status !== '', fn ($q) => $q->where('status', $status))
            ->when($gateway !== '', fn ($q) => $q->where('gateway', $gateway))
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('admin.payments.index', [
            'payments' => $payments,
            'gatewayStatuses' => $this->gatewayManager->allStatuses(),
            'statuses' => PaymentTransactionStatus::cases(),
            'methods' => PaymentMethod::cases(),
            'status' => $status,
            'gateway' => $gateway,
        ]);
    }

    public function verify(Request $request, Payment $payment): RedirectResponse
    {
        $validated = $request->validate([
            'transaction_id' => ['nullable', 'string', 'max:150'],
            'amount' => ['nullable', 'numeric', 'min:0.01'],
            'admin_note' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $this->paymentService->verifyManualPayment(
                payment: $payment,
                transactionId: $validated['transaction_id'] ?? null,
                verifiedAmount: isset($validated['amount']) ? (float) $validated['amount'] : null,
                actor: $request->user('admin'),
                note: $validated['admin_note'] ?? null,
            );
        } catch (InvalidArgumentException $exception) {
            return back()->withErrors(['payment' => $exception->getMessage()]);
        }

        return back()->with('status', 'Payment verified and order totals updated.');
    }

    public function fail(Request $request, Payment $payment): RedirectResponse
    {
        $validated = $request->validate([
            'admin_note' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $this->paymentService->markFailed($payment, $request->user('admin'), $validated['admin_note'] ?? null);
        } catch (InvalidArgumentException $exception) {
            return back()->withErrors(['payment' => $exception->getMessage()]);
        }

        return back()->with('status', 'Payment marked as failed.');
    }

    public function refund(Request $request, Payment $payment): RedirectResponse
    {
        $validated = $request->validate([
            'admin_note' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $this->paymentService->markRefunded($payment, $request->user('admin'), $validated['admin_note'] ?? null);
        } catch (InvalidArgumentException $exception) {
            return back()->withErrors(['payment' => $exception->getMessage()]);
        }

        return back()->with('status', 'Payment refunded.');
    }
}
