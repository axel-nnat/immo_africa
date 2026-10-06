<?php

use App\Enums\InstallmentStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;

require_once __DIR__.'/../../Support/InstallmentTestHelpers.php';

uses(RefreshDatabase::class);

beforeEach(function () {
    configureCinetPayForTests();
    config([
        'payments.installments.max_count' => 3,
        'payments.installments.interval_days' => 10,
        'payments.installments.grace_days' => 3,
        'payments.installments.late_penalty_percent' => 2,
        'payments.amount_multiple' => 5,
    ]);
});

function runPenalties(): void
{
    test()->artisan('payments:apply-late-penalties')->assertExitCode(0);
}

it('applique 2 % de pénalité dès le lendemain du dernier jour de grâce', function () {
    $plan = makePlan(50000, 1, startsOn: '2026-10-01');
    $this->travelTo(now()->setDate(2026, 10, 5)->setTime(10, 0));

    runPenalties();

    $installment = $plan->installments[0]->refresh();
    expect($installment->penalty_amount)->toBe(1000)
        ->and($installment->penalty_applied_at)->not->toBeNull()
        ->and($installment->totalDue())->toBe(51000);
});

it('n\'applique rien pendant le délai de grâce (3 jours, bornes incluses)', function () {
    $plan = makePlan(50000, 1, startsOn: '2026-10-01');
    $this->travelTo(now()->setDate(2026, 10, 4)->setTime(10, 0));

    runPenalties();

    expect($plan->installments[0]->refresh()->penalty_amount)->toBe(0)
        ->and($plan->installments[0]->penalty_applied_at)->toBeNull();
});

it('est idempotente : relancer ne double jamais la pénalité', function () {
    $plan = makePlan(50000, 1, startsOn: '2026-10-01');
    $this->travelTo(now()->setDate(2026, 10, 5)->setTime(10, 0));

    runPenalties();
    $this->travelTo(now()->setDate(2026, 11, 20)->setTime(10, 0));
    runPenalties();

    expect($plan->installments[0]->refresh()->penalty_amount)->toBe(1000);
});

it('ne touche pas un versement déjà réglé', function () {
    $plan = makePlan(50000, 1, startsOn: '2026-10-01');
    $plan->installments[0]->update(['status' => InstallmentStatus::Paid, 'paid_at' => now()]);
    $this->travelTo(now()->setDate(2026, 10, 20)->setTime(10, 0));

    runPenalties();

    expect($plan->installments[0]->refresh()->penalty_amount)->toBe(0);
});

it('attend la fin d\'un paiement en cours avant d\'appliquer la pénalité', function () {
    $plan = makePlan(50000, 1, startsOn: '2026-10-01');
    makeInstallmentPayment($plan->installments[0], ['status' => 'pending']);
    $this->travelTo(now()->setDate(2026, 10, 10)->setTime(10, 0));

    runPenalties();

    expect($plan->installments[0]->refresh()->penalty_amount)->toBe(0)
        ->and($plan->installments[0]->penalty_applied_at)->toBeNull();
});

it('n\'applique que les versements en retard, pas ceux à venir', function () {
    $plan = makePlan(150000, 3, startsOn: '2026-10-01');
    $this->travelTo(now()->setDate(2026, 10, 5)->setTime(10, 0));

    runPenalties();

    $penalties = $plan->installments->map(fn ($i) => $i->refresh()->penalty_amount)->all();
    expect($penalties)->toBe([1000, 0, 0]);
});

it('n\'applique aucune pénalité quand le taux est à 0 %', function () {
    config(['payments.installments.late_penalty_percent' => 0]);
    $plan = makePlan(50000, 1, startsOn: '2026-10-01');
    $this->travelTo(now()->setDate(2026, 12, 1)->setTime(10, 0));

    runPenalties();

    expect($plan->installments[0]->refresh()->penalty_amount)->toBe(0);
});
