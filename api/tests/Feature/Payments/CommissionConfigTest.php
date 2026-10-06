<?php

use App\Services\Commission\CommissionCalculator;
use App\Services\Commission\CommissionRate;

it('a des valeurs par défaut conformes au Tome II (bornes 3 à 5 %, défaut 4 %)', function () {
    expect(config('commission.min_percent'))->toBe(3.0)
        ->and(config('commission.max_percent'))->toBe(5.0)
        ->and(CommissionRate::fromConfig()->basisPoints)->toBe(400);
});

it('applique les bornes de la configuration', function () {
    config(['commission.min_percent' => 3, 'commission.max_percent' => 5]);

    expect(fn () => CommissionRate::fromConfig(7))->toThrow(InvalidArgumentException::class);
    expect(CommissionRate::fromConfig(3)->basisPoints)->toBe(300);
});

it('le calculateur lit le multiple depuis la configuration', function () {
    config(['commission.amount_multiple' => 5]);

    expect(CommissionCalculator::fromConfig()->compute(75000, CommissionRate::fromConfig(4))->amount)->toBe(3000);
});

it('db:dump-columns liste les colonnes et signale une table absente', function () {
    $this->artisan('db:dump-columns', ['tables' => ['payments', 'table_fantome']])
        ->expectsOutputToContain('## payments')
        ->expectsOutputToContain('provider_reference')
        ->expectsOutputToContain('## table_fantome : ABSENTE')
        ->assertExitCode(0);
});
