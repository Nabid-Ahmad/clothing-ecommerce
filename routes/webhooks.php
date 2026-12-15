<?php

use App\Http\Controllers\Webhooks\PaymentWebhookController;
use Illuminate\Support\Facades\Route;

Route::post('/payments/{provider}', PaymentWebhookController::class)
    ->name('webhooks.payments');
