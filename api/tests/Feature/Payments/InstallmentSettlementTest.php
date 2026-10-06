<?php

use App\Enums\InstallmentPlanStatus;
use App\Enums\InstallmentStatus;
use App\Events\InstallmentPlanCompleted;
use App\Events\PaymentSucceeded;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;

require_once __DIR__.'/../../Support/InstallmentTestHelpers.php';

uses(RefreshDatabase::class);

beforeEach(function () {
    configureCinetPayForTests();
    // On ne simule QUE l'événement de sortie : le vrai listener de PaymentSucceeded doit s'exécuter.
    Event::fake([InstallmentPlanCompleted::class]);
});

it('marque le versement réglé quand PaymentSucceeded est émis (listener réellement enregistré)', function () {
    $plan = makePlan(100000, 2);
    $payment = makeInstallmentPayment($plan->installments[0]);

    event(new PaymentSucceeded($payment));

    expect($plan->installments[0]->refresh()->status)->toBe(InstallmentStatus::Paid)
        ->and($plan->installments[0]->paid_at)->not->toBeNull()
        ->and($plan->refresh()->status)->toBe(InstallmentPlanStatus::Active);
    Event::assertNotDispatched(InstallmentPlanCompleted::class);
});

it('complète l\'échéancier et émet InstallmentPlanCompleted une seule fois au dernier versement', function () {
    $plan = makePlan(100000, 2);

    event(new PaymentSucceeded(makeInstallmentPayment($plan->installments[0])));
    event(new PaymentSucceeded(makeInstallmentPayment($plan->installments[1])));

    expect($plan->refresh()->status)->toBe(InstallmentPlanStatus::Completed)->and($plan->completed_at)->not->toBeNull();
    Event::assertDispatchedTimes(InstallmentPlanCompleted::class, 1);
    Event::assertDispatched(InstallmentPlanCompleted::class, fn ($e) => $e->plan->getKey() === $plan->getKey());
});

it('un paiement en une fois complète immédiatement l\'échéancier', function () {
    $plan = makePlan(75000, 1);

    event(new PaymentSucceeded(makeInstallmentPayment($plan->installments[0])));

    expect($plan->refresh()->status)->toBe(InstallmentPlanStatus::Completed);
    Event::assertDispatchedTimes(InstallmentPlanCompleted::class, 1);
});

it('compte la pénalité dans le montant attendu', function () {
    $plan = makePlan(75000, 1);
    $installment = $plan->installments[0];
    $installment->update(['penalty_amount' => 1500, 'penalty_applied_at' => now()]);

    event(new PaymentSucceeded(makeInstallmentPayment($installment->refresh())));

    expect($installment->refresh()->status)->toBe(InstallmentStatus::Paid);
});

it('ne règle PAS un versement et alerte quand le montant reçu diffère du montant dû', function () {
    Log::spy();
    $plan = makePlan(75000, 1);
    $payment = makeInstallmentPayment($plan->installments[0], ['amount' => 5000]);

    event(new PaymentSucceeded($payment));

    expect($plan->installments[0]->refresh()->status)->toBe(InstallmentStatus::Pending);
    Log::shouldHaveReceived('alert')->withArgs(fn ($message) => $message === 'installments.amount_mismatch');
    Event::assertNotDispatched(InstallmentPlanCompleted::class);
});

it('alerte et ne complète rien quand un versement déjà réglé reçoit un second paiement', function () {
    Log::spy();
    $plan = makePlan(100000, 2);
    $first = $plan->installments[0];

    event(new PaymentSucceeded(makeInstallmentPayment($first)));
    event(new PaymentSucceeded(makeInstallmentPayment($first)));

    Log::shouldHaveReceived('alert')->withArgs(fn ($message) => $message === 'installments.duplicate_payment');
    expect($plan->refresh()->status)->toBe(InstallmentPlanStatus::Active);
    Event::assertNotDispatched(InstallmentPlanCompleted::class);
});

it('rejouer deux fois le même événement n\'émet qu\'un seul InstallmentPlanCompleted', function () {
    $plan = makePlan(75000, 1);
    $payment = makeInstallmentPayment($plan->installments[0]);

    event(new PaymentSucceeded($payment));
    event(new PaymentSucceeded($payment));

    Event::assertDispatchedTimes(InstallmentPlanCompleted::class, 1);
});

it('ignore sans erreur un paiement qui n\'est pas adossé à un versement', function () {
    $payment = makePayment(['status' => 'succeeded']);

    event(new PaymentSucceeded($payment));

    Event::assertNotDispatched(InstallmentPlanCompleted::class);
    expect(true)->toBeTrue();
});
