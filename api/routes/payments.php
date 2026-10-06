<?php

use App\Http\Controllers\Payments\CinetPayWebhookController;
use App\Http\Controllers\Payments\PaymentController;
use Illuminate\Support\Facades\Route;

Route::prefix('api')->middleware('api')->group(function () {
    // GET : test d'URL de notification prévu par CinetPay. POST : notification réelle.
    Route::get('/webhooks/cinetpay', [CinetPayWebhookController::class, 'ping']);
    Route::post('/webhooks/cinetpay', [CinetPayWebhookController::class, 'handle'])->middleware('throttle:cinetpay-webhook');

    Route::prefix('v1')->middleware(['auth:sanctum', 'throttle:payments-read'])->group(function () {
        Route::get('/payments/{payment}', [PaymentController::class, 'show']);
    });
});
