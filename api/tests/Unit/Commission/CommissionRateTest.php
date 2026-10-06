<?php

use App\Services\Commission\CommissionRate;

it('accepte les bornes 3 % et 5 % incluses', function (float $percent, int $basisPoints) {
    expect(CommissionRate::fromPercent($percent)->basisPoints)->toBe($basisPoints);
})->with([[3.0, 300], [4.0, 400], [5.0, 500], [3.5, 350], [4.25, 425]]);

it('refuse un taux hors de la fourchette 3 à 5 %', function (float $percent) {
    expect(fn () => CommissionRate::fromPercent($percent))->toThrow(InvalidArgumentException::class);
})->with([0.0, 2.99, 5.01, 10.0, -4.0]);

it('refuse plus de deux décimales', function () {
    expect(fn () => CommissionRate::fromPercent(3.555))->toThrow(InvalidArgumentException::class);
});

it('accepte un taux fourni sous forme de chaîne', function () {
    expect(CommissionRate::fromPercent('4')->basisPoints)->toBe(400)
        ->and(CommissionRate::fromPercent('3.5')->percent())->toBe(3.5);
});

it('respecte des bornes personnalisées', function () {
    expect(CommissionRate::fromPercent(6, 5.0, 8.0)->basisPoints)->toBe(600);
    expect(fn () => CommissionRate::fromPercent(4, 5.0, 8.0))->toThrow(InvalidArgumentException::class);
});
