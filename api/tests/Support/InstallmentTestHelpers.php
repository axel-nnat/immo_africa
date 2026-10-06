<?php

use App\Enums\PaymentPurpose;
use App\Models\InstallmentPlan;
use App\Models\Payment;
use App\Models\PaymentInstallment;
use App\Models\User;
use App\Services\Payments\Installments\InstallmentPlanService;

require_once __DIR__.'/PaymentTestHelpers.php';

/** Crée un échéancier dont le payable est le payeur lui-même (stand-in polymorphe pour les tests). */
function makePlan(int $total = 150000, int $count = 3, ?User $payer = null, string $startsOn = '2026-10-01', PaymentPurpose $purpose = PaymentPurpose::FirstRent): InstallmentPlan
{
    $payer ??= User::factory()->create();

    return app(InstallmentPlanService::class)->create($payer, $payer, $purpose, $total, $count, new DateTimeImmutable($startsOn));
}

/** Un paiement RÉUSSI adossé à un versement, au montant dû par défaut. */
function makeInstallmentPayment(PaymentInstallment $installment, array $overrides = []): Payment
{
    return makePayment(array_merge([
        'payable_type' => $installment->getMorphClass(),
        'payable_id' => $installment->getKey(),
        'payer_id' => $installment->plan->payer_id,
        'amount' => $installment->totalDue(),
        'status' => 'succeeded',
        'paid_at' => now(),
    ], $overrides));
}
