<?php

namespace App\Listeners;

use App\Events\PaymentSucceeded;
use App\Services\Payments\Installments\InstallmentPlanService;

/**
 * Découverte automatique (Laravel 11+/12) grâce au type de $event. Vérifier avec : php artisan event:list
 */
class SettleInstallmentOnPaymentSucceeded
{
    public function handle(PaymentSucceeded $event): void
    {
        app(InstallmentPlanService::class)->settle($event->payment);
    }
}
