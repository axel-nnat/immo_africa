<?php

declare(strict_types=1);

use App\Services\Listings\ListingLocationFormatter;

it('formats a repere first, avoids repeated neighborhoods, and normalizes whitespace', function (
    ?string $landmark,
    ?string $neighborhood,
    ?string $city,
    string $expected,
) {
    expect(app(ListingLocationFormatter::class)->format($landmark, $neighborhood, $city))
        ->toBe($expected);
})->with([
    'repere first' => ['Face pharmacie du Carrefour', 'Bonamoussadi', 'Douala', 'Face pharmacie du Carrefour, Bonamoussadi, Douala'],
    'neighborhood already in repere' => ['Bonamoussadi, près du marché', 'Bonamoussadi', 'Douala', 'Bonamoussadi, près du marché, Douala'],
    'case and accents ignored for duplicate check' => ['Cité des Palmiers', 'cite des palmiers', 'Douala', 'Cité des Palmiers, Douala'],
    'blank repere' => ['  ', 'Bonamoussadi', 'Douala', 'Bonamoussadi, Douala'],
    'repere alone' => ['Face du marché', null, null, 'Face du marché'],
    'blank neighborhood' => ['Face du marché', ' ', 'Douala', 'Face du marché, Douala'],
    'all location parts blank' => [null, '', '  ', ''],
    'whitespace normalized' => ["  Face   du \t Carrefour ", '  Bonamoussadi  ', ' Douala ', 'Face du Carrefour, Bonamoussadi, Douala'],
]);

it('limits long locations to 140 characters at a word boundary', function () {
    $longRepere = str_repeat('repere ', 28).'abcd';

    expect(mb_strlen($longRepere))->toBe(200);

    $location = app(ListingLocationFormatter::class)->format(
        $longRepere,
        'Bonamoussadi',
        'Douala',
    );

    expect(mb_strlen($location))->toBeLessThanOrEqual(140)
        ->and(str_ends_with($location, ','))->toBeFalse()
        ->and($location)->toBe(implode(' ', array_fill(0, 20, 'repere')));
});

it('does not return the literal null text', function () {
    expect(app(ListingLocationFormatter::class)->format(null, null, null))
        ->not->toContain('null');
});
