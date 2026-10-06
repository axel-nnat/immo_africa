<?php

use App\Enums\InstallmentPlanStatus;
use App\Enums\InstallmentStatus;
use App\Enums\PaymentPurpose;
use App\Models\InstallmentPlan;
use App\Models\User;
use App\Services\Payments\Installments\InstallmentPlanService;
use App\Services\Payments\PaymentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;

require_once __DIR__.'/../../Support/InstallmentTestHelpers.php';

uses(RefreshDatabase::class);

const IPS_INIT_URL = 'https://api-checkout.cinetpay.com/v2/payment';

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

function fakeInit(): void
{
    Http::fake([IPS_INIT_URL => Http::response(['code' => '201', 'data' => ['payment_token' => 't', 'payment_url' => 'https://checkout.cinetpay.com/payment/t']])]);
}

/* ---------- Création ---------- */

it('crée un échéancier en 3 versements avec les échéances espacées de 10 jours', function () {
    $plan = makePlan(150000, 3, startsOn: '2026-10-01');

    expect($plan->status)->toBe(InstallmentPlanStatus::Active)
        ->and($plan->installments)->toHaveCount(3)
        ->and($plan->installments->pluck('amount')->all())->toBe([50000, 50000, 50000])
        ->and($plan->installments->map(fn ($i) => $i->due_on->format('Y-m-d'))->all())->toBe(['2026-10-01', '2026-10-11', '2026-10-21'])
        ->and($plan->installments->every(fn ($i) => $i->status === InstallmentStatus::Pending))->toBeTrue();
});

it('un paiement en une fois est un échéancier à un seul versement', function () {
    $plan = makePlan(75000, 1);

    expect($plan->installments)->toHaveCount(1)->and($plan->installments[0]->amount)->toBe(75000);
});

it('refuse un second échéancier actif pour le même paiement, mais accepte une autre finalité', function () {
    $payer = User::factory()->create();
    makePlan(75000, 1, $payer, purpose: PaymentPurpose::Deposit);

    expect(fn () => makePlan(75000, 1, $payer, purpose: PaymentPurpose::Deposit))->toThrow(DomainException::class);
    expect(fn () => makePlan(75000, 1, $payer, purpose: PaymentPurpose::FirstRent))->not->toThrow(DomainException::class);
});

it('n\'écrit rien quand le nombre de versements est invalide', function () {
    expect(fn () => makePlan(150000, 4))->toThrow(InvalidArgumentException::class);
    expect(InstallmentPlan::count())->toBe(0);
});

/* ---------- Ouverture du paiement d'un versement ---------- */

it('ouvre le paiement du premier versement, montant calculé côté serveur, adossé au versement', function () {
    fakeInit();
    $plan = makePlan(150000, 3);
    $first = $plan->installments[0];
    $payer = User::findOrFail($plan->payer_id);

    $payment = app(InstallmentPlanService::class)->startPayment($first, $payer, app(PaymentService::class));

    expect((int) $payment->amount)->toBe(50000)
        ->and($payment->payable_type)->toBe($first->getMorphClass())
        ->and((int) $payment->payable_id)->toBe($first->getKey())
        ->and($payment->purpose)->toBe('first_rent')
        ->and($payment->status)->toBe('pending')
        ->and($payment->description)->toContain('versement 1 sur 3');
});

it('inclut la pénalité dans le montant à payer', function () {
    fakeInit();
    $plan = makePlan(150000, 3);
    $first = $plan->installments[0];
    $first->update(['penalty_amount' => 1000, 'penalty_applied_at' => now()]);

    $payment = app(InstallmentPlanService::class)->startPayment($first->refresh(), User::findOrFail($plan->payer_id), app(PaymentService::class));

    expect((int) $payment->amount)->toBe(51000);
});

it('impose de régler les versements dans l\'ordre', function () {
    fakeInit();
    $plan = makePlan(150000, 3);

    expect(fn () => app(InstallmentPlanService::class)->startPayment($plan->installments[1], User::findOrFail($plan->payer_id), app(PaymentService::class)))
        ->toThrow(DomainException::class);
    Http::assertNothingSent();
});

it('ne crée jamais deux sessions de paiement pour le même versement', function () {
    fakeInit();
    $plan = makePlan(150000, 3);
    $payer = User::findOrFail($plan->payer_id);
    $service = app(InstallmentPlanService::class);

    $one = $service->startPayment($plan->installments[0], $payer, app(PaymentService::class));
    $two = $service->startPayment($plan->installments[0], $payer, app(PaymentService::class));

    expect($two->getKey())->toBe($one->getKey());
    Http::assertSentCount(1);
});

it('considère aussi un paiement échoué mais programmé pour relance comme déjà ouvert', function () {
    Http::fake();
    $plan = makePlan(150000, 3);
    $first = $plan->installments[0];
    $retrying = makeInstallmentPayment($first, ['status' => 'failed', 'failure_reason' => 'gateway_unavailable', 'next_retry_at' => now()->addMinutes(10)]);

    $payment = app(InstallmentPlanService::class)->startPayment($first, User::findOrFail($plan->payer_id), app(PaymentService::class));

    expect($payment->getKey())->toBe($retrying->getKey());
    Http::assertNothingSent();
});

it('refuse l\'ouverture du paiement par un autre utilisateur', function () {
    Http::fake();
    $plan = makePlan(150000, 3);

    expect(fn () => app(InstallmentPlanService::class)->startPayment($plan->installments[0], User::factory()->create(), app(PaymentService::class)))
        ->toThrow(DomainException::class);
    Http::assertNothingSent();
});

it('refuse de payer un versement déjà réglé', function () {
    Http::fake();
    $plan = makePlan(75000, 1);
    $plan->installments[0]->update(['status' => InstallmentStatus::Paid, 'paid_at' => now()]);

    expect(fn () => app(InstallmentPlanService::class)->startPayment($plan->installments[0]->refresh(), User::findOrFail($plan->payer_id), app(PaymentService::class)))
        ->toThrow(DomainException::class);
});
