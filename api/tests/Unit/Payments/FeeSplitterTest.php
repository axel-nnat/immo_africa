<?php

use App\Services\Payments\Fees\FeeSplitter;

it('répartit 2 000 FCFA de frais de dossier en 1 000 / 1 000 (Tome II §7.3)', function () {
    $split = (new FeeSplitter)->split(2000);

    expect($split->tenantShare)->toBe(1000)->and($split->ownerShare)->toBe(1000);
});

it('répartit 5 000 FCFA de rédaction du bail en 2 500 / 2 500 (Tome II §7.3)', function () {
    $split = (new FeeSplitter)->split(5000);

    expect($split->tenantShare)->toBe(2500)->and($split->ownerShare)->toBe(2500);
});

it('quand le total ne se coupe pas en deux, le locataire paie la part la plus faible', function () {
    $split = (new FeeSplitter)->split(2005);

    expect($split->tenantShare)->toBe(1000)->and($split->ownerShare)->toBe(1005);
});

it('la somme des parts vaut toujours le total et chaque part est multiple de 5', function (int $total) {
    $split = (new FeeSplitter)->split($total);

    expect($split->tenantShare + $split->ownerShare)->toBe($total)
        ->and($split->tenantShare % 5)->toBe(0)
        ->and($split->ownerShare % 5)->toBe(0);
})->with([5, 10, 15, 2000, 2005, 5000, 12345 * 5]);

it('refuse un total nul, négatif ou non multiple de 5', function (int $total) {
    expect(fn () => (new FeeSplitter)->split($total))->toThrow(InvalidArgumentException::class);
})->with([0, -2000, 2003]);
