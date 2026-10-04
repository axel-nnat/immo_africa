<?php

use App\Models\Listing;
use App\Services\Listings\RiskScoreService;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function scoreOf(Listing $listing): int
{
    return app(RiskScoreService::class)->calculate($listing);
}

it('n\'ajoute aucun point à une annonce complète sans comparables (signal ignoré)', function () {
    $listing = Listing::factory()->create([
        'description' => str_repeat('Bien entretenu, lumineux, proche de tout. ', 3),
        'amenities' => ['eau 24h/24', 'parking'],
        'photo_urls' => [['id' => '1'], ['id' => '2'], ['id' => '3']],
    ]);

    expect(scoreOf($listing))->toBe(0);
});

it('ajoute 15 points pour une description absente ou trop courte', function () {
    $listing = Listing::factory()->create([
        'description' => null,
        'amenities' => ['parking'],
        'photo_urls' => [['id' => '1'], ['id' => '2'], ['id' => '3']],
    ]);

    expect(scoreOf($listing))->toBe(15);
});

it('ajoute 25 points pour moins de 3 photos', function () {
    $listing = Listing::factory()->create([
        'description' => str_repeat('Description correcte et suffisamment longue. ', 2),
        'amenities' => ['parking'],
        'photo_urls' => [['id' => '1']],
    ]);

    expect(scoreOf($listing))->toBe(25);
});

it('ajoute 10 points pour une absence totale d\'équipements', function () {
    $listing = Listing::factory()->create([
        'description' => str_repeat('Description correcte et suffisamment longue. ', 2),
        'amenities' => [],
        'photo_urls' => [['id' => '1'], ['id' => '2'], ['id' => '3']],
    ]);

    expect(scoreOf($listing))->toBe(10);
});

it('ajoute 30 points quand le prix est un outlier vs au moins 5 comparables du quartier', function () {
    Listing::factory()->count(5)->create([
        'usage_class' => 'residential',
        'property_type' => 'apartment',
        'price_period' => 'month',
        'status' => 'published',
        'city' => 'Douala',
        'neighborhood' => 'Bonamoussadi',
        'price' => 100000,
    ]);

    $outlier = Listing::factory()->create([
        'usage_class' => 'residential',
        'property_type' => 'apartment',
        'price_period' => 'month',
        'status' => 'published',
        'city' => 'Douala',
        'neighborhood' => 'Bonamoussadi',
        'price' => 500000, // 5x la médiane des comparables
        'description' => str_repeat('Description correcte et suffisamment longue. ', 2),
        'amenities' => ['parking'],
        'photo_urls' => [['id' => '1'], ['id' => '2'], ['id' => '3']],
    ]);

    expect(scoreOf($outlier))->toBe(30);
});

it('ignore le signal de prix quand moins de 5 comparables existent', function () {
    Listing::factory()->count(2)->create([
        'usage_class' => 'residential',
        'property_type' => 'apartment',
        'price_period' => 'month',
        'status' => 'published',
        'city' => 'Douala',
        'neighborhood' => 'Bonamoussadi',
        'price' => 100000,
    ]);

    $listing = Listing::factory()->create([
        'usage_class' => 'residential',
        'property_type' => 'apartment',
        'price_period' => 'month',
        'status' => 'published',
        'city' => 'Douala',
        'neighborhood' => 'Bonamoussadi',
        'price' => 900000, // écart énorme mais seulement 2 comparables au quartier, aucun repli ville non plus
        'description' => str_repeat('Description correcte et suffisamment longue. ', 2),
        'amenities' => ['parking'],
        'photo_urls' => [['id' => '1'], ['id' => '2'], ['id' => '3']],
    ]);

    expect(scoreOf($listing))->toBe(0);
});

it('replie sur la médiane ville quand le quartier n\'a pas assez de comparables', function () {
    Listing::factory()->count(5)->create([
        'usage_class' => 'residential',
        'property_type' => 'apartment',
        'price_period' => 'month',
        'status' => 'published',
        'city' => 'Douala',
        'neighborhood' => 'Akwa', // quartier différent, mais même ville
        'price' => 100000,
    ]);

    $listing = Listing::factory()->create([
        'usage_class' => 'residential',
        'property_type' => 'apartment',
        'price_period' => 'month',
        'status' => 'published',
        'city' => 'Douala',
        'neighborhood' => 'Bonamoussadi', // 0 comparable direct au quartier
        'price' => 500000,
        'description' => str_repeat('Description correcte et suffisamment longue. ', 2),
        'amenities' => ['parking'],
        'photo_urls' => [['id' => '1'], ['id' => '2'], ['id' => '3']],
    ]);

    expect(scoreOf($listing))->toBe(30);
});

it('cumule correctement plusieurs facteurs à la fois', function () {
    // Description absente (+15) + moins de 3 photos (+25) + aucun
    // équipement (+10), sans comparables pour le prix (+0) = 50. La somme
    // max des 4 facteurs (15+25+10+30=80) n'atteint jamais le plafond de
    // 100 codé en défense dans le service — ce test vérifie le cumul, pas
    // le plafonnement, qui n'est pas atteignable avec ces poids.
    $listing = Listing::factory()->create([
        'description' => null,
        'amenities' => [],
        'photo_urls' => [],
    ]);

    expect(scoreOf($listing))->toBe(50);
});

it('explique le score avec les mêmes poids que calculate', function () {
    Listing::factory()->count(5)->create([
        'usage_class' => 'residential',
        'property_type' => 'apartment',
        'price_period' => 'month',
        'status' => 'published',
        'city' => 'Douala',
        'neighborhood' => 'Bonamoussadi',
        'price' => 100000,
    ]);

    $listing = Listing::factory()->create([
        'usage_class' => 'residential',
        'property_type' => 'apartment',
        'price_period' => 'month',
        'status' => 'published',
        'city' => 'Douala',
        'neighborhood' => 'Bonamoussadi',
        'price' => 500000,
        'description' => null,
        'amenities' => [],
        'photo_urls' => [],
    ]);
    $service = app(RiskScoreService::class);
    $flags = $service->explain($listing);

    expect(array_column($flags, 'code'))->toBe([
        'short_description',
        'few_photos',
        'no_amenities',
        'price_outlier',
    ])->and(array_column($flags, 'points'))->toBe([15, 25, 10, 30])
        ->and(array_sum(array_column($flags, 'points')))->toBe($service->calculate($listing));
});
