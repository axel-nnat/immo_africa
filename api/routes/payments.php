<?php

use App\Http\Controllers\Api\V1\BoostOrderController;
use App\Http\Controllers\Payments\CinetPayWebhookController;
use App\Http\Controllers\Payments\LeasePaymentController;
use App\Http\Controllers\Payments\PaymentController;
use App\Http\Controllers\Payments\SimulatedPaymentController;
use Illuminate\Support\Facades\Route;

Route::prefix('api')->middleware('api')->group(function () {
    // GET : test d'URL de notification prévu par CinetPay. POST : notification réelle.
    Route::get('/webhooks/cinetpay', [CinetPayWebhookController::class, 'ping']);
    Route::post('/webhooks/cinetpay', [CinetPayWebhookController::class, 'handle'])->middleware('throttle:cinetpay-webhook');

    Route::prefix('v1')->middleware(['auth:sanctum', 'throttle:payments-read'])->group(function () {
        Route::get('/payments/{payment}', [PaymentController::class, 'show']);
    });
    Route::prefix('v1')->middleware(['auth:sanctum', 'throttle:payments-write'])->group(function () {
        Route::post('/leases/{lease}/deposit-payment', [LeasePaymentController::class, 'deposit']);
        Route::post('/rent-payments/{rentPayment}/pay', [LeasePaymentController::class, 'rent']);
        Route::post('/boost-orders/{boostOrder}/pay', [BoostOrderController::class, 'pay']);
        Route::post('/payments/{payment}/simulated-answer', SimulatedPaymentController::class);
    });
});
