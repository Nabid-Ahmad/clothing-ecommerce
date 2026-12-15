<?php

namespace App\Http\Controllers\Webhooks;

use App\Http\Controllers\Controller;
use App\Services\Payments\PaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PaymentWebhookController extends Controller
{
    public function __construct(
        private readonly PaymentService $paymentService,
    ) {}

    public function __invoke(Request $request, string $provider): JsonResponse
    {
        $result = $this->paymentService->handleWebhook($provider, $request);

        return response()->json([
            'status' => $result['status'],
            'message' => $result['message'],
        ], $result['http_status']);
    }
}
