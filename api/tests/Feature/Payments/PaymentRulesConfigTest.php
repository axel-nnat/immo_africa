<?php

use App\Services\Payments\Fees\FeeSplitter;
use App\Services\Payments\Installments\InstallmentPlanner;
use App\Services\Payments\Installments\LatePenaltyCalculator;

it('lit les règles de fractionné depuis config/payments.php', function () {
    config([
        'payments.installments.max_count' => 2,
        'payments.installments.interval_days' => 7,
        'payments.installments.grace_days' => 1,
        'payments.installments.late_penalty_percent' => 5,
        'payments.amount_multiple' => 5,
    ]);

    $planner = InstallmentPlanner::fromConfig();
    $plan = $planner->plan(10000, 2, new DateTimeImmutable('2026-10-01'));

    expect($plan[1]->dueOn->format('Y-m-d'))->toBe('2026-10-08');
    expect(fn () => $planner->plan(10000, 3, new DateTimeImmutable('2026-10-01')))->toThrow(InvalidArgumentException::class);

    $calc = LatePenaltyCalculator::fromConfig();
    expect($calc->penaltyFor(10000, new DateTimeImmutable('2026-10-01'), new DateTimeImmutable('2026-10-03')))->toBe(500);

    expect(FeeSplitter::fromConfig()->split(2000)->tenantShare)->toBe(1000);
});

it('a des valeurs par défaut cohérentes avec les Tomes (max 3 versements, multiple de 5)', function () {
    expect(config('payments.installments.max_count'))->toBe(3)
        ->and(config('payments.amount_multiple'))->toBe(5);
});
