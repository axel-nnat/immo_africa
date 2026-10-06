<?php

use App\Events\InstallmentPlanCompleted;
use App\Models\Commission;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

require_once __DIR__.'/../../Support/InstallmentTestHelpers.php';
require_once __DIR__.'/../../Support/CommissionTestHelpers.php';

uses(RefreshDatabase::class);

beforeEach(function () {
    configureCinetPayForTests();
    config(['commission.beneficiary' => 'agent', 'commission.amount_multiple' => 5]);
});

it('enregistre la commission quand un échéancier est complété et qu\'un agent est associé', function () {
    $agent = User::factory()->create();
    bindFakeResolver($agent, 75000, 4.0);
    $plan = makePlan(75000, 1);

    event(new InstallmentPlanCompleted($plan));

    $commission = Commission::first();
    expect(Commission::count())->toBe(1)
        ->and($commission->amount)->toBe(3000)
        ->and($commission->agent_id)->toBe($agent->getKey())
        ->and($commission->source_id)->toBe($plan->getKey());
});

it('n\'enregistre qu\'une commission même si l\'événement est rejoué', function () {
    bindFakeResolver(User::factory()->create(), 75000, 4.0);
    $plan = makePlan(75000, 1);

    event(new InstallmentPlanCompleted($plan));
    event(new InstallmentPlanCompleted($plan));

    expect(Commission::count())->toBe(1);
});

it('ne fait rien et ne plante pas sans résolveur réel (comportement actuel du projet)', function () {
    $plan = makePlan(75000, 1);

    event(new InstallmentPlanCompleted($plan));

    expect(Commission::count())->toBe(0);
});
