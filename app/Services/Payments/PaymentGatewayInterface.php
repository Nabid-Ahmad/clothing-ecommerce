<?php

namespace App\Services\Payments;

use App\Models\Order;
use App\Models\Payment;
use Illuminate\Http\Request;

interface PaymentGatewayInterface
{
    public function code(): string;

    public function label(): string;

    public function isConfigured(): bool;

    /**
     * @return array{status: string, redirect_url: ?string, message: string}
     */
    public function initiate(Order $order, Payment $payment): array;

    /**
     * Verify an inbound webhook/callback request and extract normalized transaction data.
     *
     * @return array{
     *   valid: bool,
     *   merchant_reference: ?string,
     *   transaction_id: ?string,
     *   amount: ?float,
     *   status: string,
     *   error: ?string
     * }
     */
    public function verifyCallback(Request $request): array;
}
