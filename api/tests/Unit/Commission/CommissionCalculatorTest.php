<?php

use App\Services\Commission\CommissionCalculator;
use App\Services\Commission\CommissionRate;

it('calcule la commission aux trois taux du Tome II (3 %, 4 %, 5 %) sur 75 000 FCFA', function (float $percent, int $expected) {
    $commission = (new CommissionCalculator)->compute(75000, CommissionRate::fromPercent($percent));

    expect($commission->amount)->toBe($expected)
        ->and($commission->base)->toBe(75000)
        ->and($commission->remainder())->toBe(75000 - $expected);
})->with([
    '3 %' => [3.0, 2250],
    '4 %' => [4.0, 3000],
    '5 %' => [5.0, 3750],
]);

it('arrondit au multiple de 5 le plus proche, moitié vers le haut', function (float $percent, int $base, int $expected) {
    expect((new CommissionCalculator)->compute($base, CommissionRate::fromPercent($percent))->amount)->toBe($expected);
})->with([
    '3 % de 33 335 = 1 000,05 → 1 000' => [3.0, 33335, 1000],
    '4 % de 33 335 = 1 333,4 → 1 335' => [4.0, 33335, 1335],
    '5 % de 33 335 = 1 666,75 → 1 665' => [5.0, 33335, 1665],
    '3 % de 50 = 1,5 → 0 (plus proche multiple de 5)' => [3.0, 50, 0],
    '5 % de 150 = 7,5 → 10 (moitié vers le haut)' => [5.0, 150, 10],
]);

it('accepte un taux décimal à deux décimales (3,5 %)', function () {
    // 3,5 % de 100 000 = 3 500 exactement
    expect((new CommissionCalculator)->compute(100000, CommissionRate::fromPercent(3.5))->amount)->toBe(3500);
});

it('la commission est toujours multiple de 5 et ne dépasse jamais la base', function (int $base) {
    foreach ([3.0, 3.5, 4.0, 4.25, 5.0] as $percent) {
        $commission = (new CommissionCalculator)->compute($base, CommissionRate::fromPercent($percent));

        expect($commission->amount % 5)->toBe(0)
            ->and($commission->amount)->toBeLessThanOrEqual($base)
            ->and($commission->amount)->toBeGreaterThanOrEqual(0);
    }
})->with([5, 10, 55, 1000, 33335, 99995, 150000, 2500005]);

it('refuse une base nulle ou négative', function (int $base) {
    expect(fn () => (new CommissionCalculator)->compute($base, CommissionRate::fromPercent(4)))
        ->toThrow(InvalidArgumentException::class);
})->with([0, -75000]);

it('n\'introduit aucune erreur de flottant sur de gros montants', function () {
    // 4 % de 987 654 320 = 39 506 172,8 → multiple de 5 le plus proche : 39 506 175 (écart 2,2 contre 2,8)
    expect((new CommissionCalculator)->compute(987654320, CommissionRate::fromPercent(4))->amount)->toBe(39506175);
});

it('respecte un autre multiple configuré', function () {
    // multiple de 10 : 3 % de 33 335 = 1 000,05 → 1 000
    expect((new CommissionCalculator(10))->compute(33335, CommissionRate::fromPercent(3))->amount)->toBe(1000);
});
