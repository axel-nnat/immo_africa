<?php

use App\Enums\CommissionBeneficiary;
use App\Enums\CommissionStatus;
use App\Models\Commission;
use App\Models\User;
use App\Services\Commission\CommissionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;

require_once __DIR__.'/../../Support/CommissionTestHelpers.php';

uses(RefreshDatabase::class);

beforeEach(function () {
    config([
        'commission.min_percent' => 3,
        'commission.max_percent' => 5,
        'commission.amount_multiple' => 5,
        'commission.beneficiary' => 'agent',
    ]);
});

function accrueFor(User $agent, int $base = 75000, float $percent = 4.0, ?User $source = null): ?Commission
{
    bindFakeResolver($agent, $base, $percent);

    return app(CommissionService::class)->accrue($source ?? User::factory()->create());
}

it('la table commissions existe après migration', function () {
    expect(Schema::hasTable('commissions'))->toBeTrue();
});

it('enregistre la commission aux trois taux du Tome II sur 75 000 FCFA', function (float $percent, int $bp, int $expected) {
    $agent = User::factory()->create();

    $commission = accrueFor($agent, 75000, $percent);

    expect($commission->amount)->toBe($expected)
        ->and($commission->rate_basis_points)->toBe($bp)
        ->and($commission->base_amount)->toBe(75000)
        ->and($commission->status)->toBe(CommissionStatus::Accrued)
        ->and($commission->beneficiary)->toBe(CommissionBeneficiary::Agent)
        ->and($commission->agent_id)->toBe($agent->getKey());
})->with([
    '3 %' => [3.0, 300, 2250],
    '4 %' => [4.0, 400, 3000],
    '5 %' => [5.0, 500, 3750],
]);

it('est idempotente : une seule commission par transaction', function () {
    $agent = User::factory()->create();
    $source = User::factory()->create();

    $first = accrueFor($agent, 75000, 4.0, $source);
    $second = accrueFor($agent, 75000, 4.0, $source);

    expect($second->getKey())->toBe($first->getKey())->and(Commission::count())->toBe(1);
});

it('n\'enregistre rien sans résolveur branché (comportement par défaut)', function () {
    $result = app(CommissionService::class)->accrue(User::factory()->create());

    expect($result)->toBeNull()->and(Commission::count())->toBe(0);
});

it('n\'enregistre rien quand la commission calculée est nulle', function () {
    $agent = User::factory()->create();

    expect(accrueFor($agent, 50, 3.0))->toBeNull()->and(Commission::count())->toBe(0);
});

it('fige le bénéficiaire à la création : changer la configuration plus tard n\'altère pas l\'historique', function () {
    $agent = User::factory()->create();
    $before = accrueFor($agent);

    config(['commission.beneficiary' => 'platform']);
    $after = accrueFor($agent);

    expect($before->refresh()->beneficiary)->toBe(CommissionBeneficiary::Agent)
        ->and($after->beneficiary)->toBe(CommissionBeneficiary::Platform);
});

it('retombe sur « agent » quand la configuration du bénéficiaire est invalide', function () {
    config(['commission.beneficiary' => 'n-importe-quoi']);

    expect(accrueFor(User::factory()->create())->beneficiary)->toBe(CommissionBeneficiary::Agent);
});

/* ---------- Cycle de vie ---------- */

it('rend une commission exigible, de façon idempotente', function () {
    $commission = accrueFor(User::factory()->create());
    $service = app(CommissionService::class);

    $released = $service->release($commission);
    $again = $service->release($released);

    expect($released->status)->toBe(CommissionStatus::Released)
        ->and($released->released_at)->not->toBeNull()
        ->and($again->status)->toBe(CommissionStatus::Released);
});

it('enregistre le versement uniquement depuis l\'état exigible', function () {
    $commission = accrueFor(User::factory()->create());
    $service = app(CommissionService::class);

    expect(fn () => $service->markPaidOut($commission, 'PAYOUT-001'))->toThrow(DomainException::class);

    $service->release($commission);
    $paid = $service->markPaidOut($commission->refresh(), 'PAYOUT-001');

    expect($paid->status)->toBe(CommissionStatus::PaidOut)
        ->and($paid->payout_reference)->toBe('PAYOUT-001')
        ->and($paid->paid_out_at)->not->toBeNull();
});

it('refuse de verser une commission revenant à la plateforme', function () {
    config(['commission.beneficiary' => 'platform']);
    $commission = accrueFor(User::factory()->create());
    $service = app(CommissionService::class);
    $service->release($commission);

    expect(fn () => $service->markPaidOut($commission->refresh(), 'PAYOUT-002'))->toThrow(DomainException::class);
});

it('annule une commission non versée et garde la raison', function () {
    $commission = accrueFor(User::factory()->create());

    $cancelled = app(CommissionService::class)->cancel($commission, 'Bail annulé avant la remise des clés');

    expect($cancelled->status)->toBe(CommissionStatus::Cancelled)
        ->and($cancelled->cancel_reason)->toBe('Bail annulé avant la remise des clés')
        ->and($cancelled->cancelled_at)->not->toBeNull();
});

it('refuse d\'annuler une commission déjà versée', function () {
    $commission = accrueFor(User::factory()->create());
    $service = app(CommissionService::class);
    $service->release($commission);
    $service->markPaidOut($commission->refresh(), 'PAYOUT-003');

    expect(fn () => $service->cancel($commission->refresh(), 'trop tard'))->toThrow(DomainException::class);
});

it('refuse de rendre exigible une commission annulée', function () {
    $commission = accrueFor(User::factory()->create());
    $service = app(CommissionService::class);
    $service->cancel($commission, 'annulée');

    expect(fn () => $service->release($commission->refresh()))->toThrow(DomainException::class);
});

/* ---------- Solde ---------- */

it('calcule le solde d\'un agent par statut, sans mélanger les autres agents ni la plateforme', function () {
    $agent = User::factory()->create();
    $other = User::factory()->create();
    $service = app(CommissionService::class);

    $a = accrueFor($agent, 75000, 4.0);                 // 3 000 accrued
    $b = accrueFor($agent, 100000, 5.0);                // 5 000 → released
    $c = accrueFor($agent, 50000, 3.0);                 // 1 500 → paid_out
    $service->release($b);
    $service->release($c);
    $service->markPaidOut($c->refresh(), 'PAYOUT-004');
    accrueFor($other, 200000, 5.0);                      // autre agent : ignoré
    config(['commission.beneficiary' => 'platform']);
    accrueFor($agent, 80000, 4.0);                       // revenu plateforme : ignoré

    expect($service->balanceFor($agent))->toBe(['accrued' => 3000, 'released' => 5000, 'paid_out' => 1500]);
});

it('un agent sans commission a un solde nul', function () {
    expect(app(CommissionService::class)->balanceFor(User::factory()->create()))->toBe(['accrued' => 0, 'released' => 0, 'paid_out' => 0]);
});
