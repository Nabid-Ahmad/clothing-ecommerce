<?php

namespace App\Services\Payments;

use App\Enums\PaymentMethod;
use App\Models\Order;
use App\Models\Payment;
use Illuminate\Http\Request;

class ConfigurableGatewayDriver implements PaymentGatewayInterface
{
    public function __construct(
        private readonly PaymentMethod $method,
        private readonly bool $offline = false,
        private readonly ?string $webhookSecretConfigKey = null,
    ) {}

    public function code(): string
    {
        return $this->method->value;
    }

    public function label(): string
    {
        return $this->method->label();
    }

    public function isConfigured(): bool
    {
        if ($this->offline) {
            return true;
        }

        if ($this->webhookSecretConfigKey === null) {
            return false;
        }

        $secret = config($this->webhookSecretConfigKey);

        return is_string($secret) && trim($secret) !== '';
    }

    public function initiate(Order $order, Payment $payment): array
    {
        if ($this->offline) {
            return [
                'status' => 'pending',
                'redirect_url' => null,
                'message' => $this->method === PaymentMethod::Cod
                    ? 'Order confirmed for Cash on Delivery.'
                    : 'Awaiting manual bank transfer verification by store administration.',
            ];
        }

        if (! $this->isConfigured()) {
            return [
                'status' => 'unconfigured',
                'redirect_url' => null,
                'message' => "{$this->label()} gateway credentials are not configured yet.",
            ];
        }

        return [
            'status' => 'processing',
            'redirect_url' => null,
            'message' => "{$this->label()} payment session initialized.",
        ];
    }

    public function verifyCallback(Request $request): array
    {
        if ($this->offline || $this->webhookSecretConfigKey === null) {
            return [
                'valid' => false,
                'merchant_reference' => null,
                'transaction_id' => null,
                'amount' => null,
                'status' => 'failed',
                'error' => 'Webhooks are not supported for offline payment methods.',
            ];
        }

        $secret = (string) config($this->webhookSecretConfigKey, '');
        if ($secret === '') {
            return [
                'valid' => false,
                'merchant_reference' => null,
                'transaction_id' => null,
                'amount' => null,
                'status' => 'failed',
                'error' => "{$this->label()} webhook secret is not configured.",
            ];
        }

        $providedSignature = (string) $request->header('X-Webhook-Signature', '');
        $expectedSignature = hash_hmac('sha256', (string) $request->getContent(), $secret);

        if ($providedSignature === '' || ! hash_equals($expectedSignature, $providedSignature)) {
            return [
                'valid' => false,
                'merchant_reference' => $request->input('merchant_reference'),
                'transaction_id' => $request->input('transaction_id'),
                'amount' => null,
                'status' => 'failed',
                'error' => 'Invalid webhook signature.',
            ];
        }

        return [
            'valid' => true,
            'merchant_reference' => $request->input('merchant_reference'),
            'transaction_id' => $request->input('transaction_id'),
            'amount' => is_numeric($request->input('amount')) ? (float) $request->input('amount') : null,
            'status' => strtolower((string) $request->input('status', 'failed')),
            'error' => null,
        ];
    }
}
