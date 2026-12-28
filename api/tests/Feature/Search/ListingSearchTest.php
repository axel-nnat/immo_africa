<?php

use App\Enums\BoostPlan;
use App\Enums\ListingStatus;
use App\Enums\PropertyType;
use App\Enums\UsageClass;
use App\Models\Listing;
use App\Models\ListingEvaluation;
use App\Models\User;
use App\Services\Inspection\IndiceImmoAfricaService;
use App\Services\Listings\BoostOrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\Support\WaitsForMeilisearchIndexing;

uses(RefreshDatabase::class, WaitsForMeilisearchIndexing::class);

/**
 * Skippe proprement (au lieu de planter avec une erreur de connexion peu
 * lisible) si aucun Meilisearch local n'écoute — au même titre que MySQL
 * via WAMP, c'est une dépendance externe requise pour cette suite,
 * documentée dans docs/decisions/0021 et le résumé de session.
 *
 * Important : la config Scout doit être appliquée AVANT le flush de
 * l'index, sinon flushSearchIndexAndWait() s'exécute avec
 * scout.driver=null (valeur remise par TestCase::setUp() avant chaque
 * test) et ne vide jamais réellement Meilisearch — c'était la cause du
 * flake observé en suite complète (index pollué par les tests précédents).
 */
beforeEach(function () {
    config([
        'scout.driver' => 'meilisearch',
        'scout.queue' => false,
    ]);

    try {
        Http::timeout(1)->get(config('scout.meilisearch.host').'/health')->throw();
    } catch (Throwable) {
        $this->markTestSkipped(
            'Meilisearch n\'est pas joignable sur '.config('scout.meilisearch.host')
            .' — démarrez le service local avant de lancer ce fichier de test.'
        );
    }

    $this->flushSearchIndexAndWait();
});

function publishSearchableListing(array $attributes = []): Listing
{
    return Listing::factory()->create([
        'status' => ListingStatus::Published,
        'published_at' => now(),
        ...$attributes,
    ]);
}

it('trouve une annonce malgré une faute de frappe volontaire', function () {
    $listing = publishSearchableListing([
        'usage_class' => UsageClass::Residential,
        'property_type' => PropertyType::Apartment->value,
        'title' => 'Bel appartement à Bonamoussadi',
        'city' => 'Douala',
        'neighborhood' => 'Bonamoussadi',
        'landmark' => 'Face pharmacie du Carrefour',
    ]);

    $this->waitUntilPublishedAtLeast(1);

    // Faute de frappe volontaire : "Bonamousadi" (un seul "s").
    $response = $this->getJson('/api/v1/search?usage_class=residential&q=Bonamousadi');

    $response->assertOk();
    $results = collect($response->json('data.results'));
    expect($results->pluck('id'))->toContain($listing->id)
        ->and($results->firstWhere('id', $listing->id)['display_location'])
        ->toBe('Face pharmacie du Carrefour, Bonamoussadi, Douala');
});

it('exclut strictement les biens hors classe quand usage_class est fourni', function () {
    $business = publishSearchableListing([
        'usage_class' => UsageClass::Business,
        'property_type' => PropertyType::Shop->value,
        'city' => 'Douala',
    ]);
    $residential = publishSearchableListing([
        'usage_class' => UsageClass::Residential,
        'property_type' => PropertyType::Apartment->value,
        'city' => 'Douala',
    ]);

    $this->waitUntilPublishedAtLeast(2);

    $response = $this->getJson('/api/v1/search?usage_class=business');

    $response->assertOk();
    $ids = collect($response->json('data.results'))->pluck('id');

    expect($ids)->toContain($business->id);
    expect($ids)->not->toContain($residential->id);
});

it('groupe les résultats par classe quand usage_class est absent (Décision 0019)', function () {
    $residential = publishSearchableListing([
        'usage_class' => UsageClass::Residential,
        'property_type' => PropertyType::Studio->value,
    ]);
    $business = publishSearchableListing([
        'usage_class' => UsageClass::Business,
        'property_type' => PropertyType::Office->value,
    ]);
    $event = publishSearchableListing([
        'usage_class' => UsageClass::Event,
        'property_type' => PropertyType::EventHall->value,
    ]);

    expect($this->waitUntilListingIdsIndexed([$residential->id, $business->id, $event->id], 10000))
        ->toBeTrue('Meilisearch n\'a pas indexé les 3 annonces attendues dans le délai imparti.');

    $response = $this->getJson('/api/v1/search');

    $response->assertOk();
    $response->assertJsonPath('data.mode', 'grouped');

    $grouped = $response->json('data.grouped_by_usage_class');

    expect($grouped)->toHaveKeys(['residential', 'business', 'event']);
    expect(collect($grouped['residential']['results'])->pluck('id'))->toContain($residential->id);
    expect(collect($grouped['business']['results'])->pluck('id'))->toContain($business->id);
    expect(collect($grouped['event']['results'])->pluck('id'))->toContain($event->id);

    // Aucun mélange : un id d'une classe n'apparaît jamais dans une autre.
    expect(collect($grouped['residential']['results'])->pluck('id'))->not->toContain($business->id);
    expect(collect($grouped['business']['results'])->pluck('id'))->not->toContain($event->id);
});

it('filtre par rayon géographique', function () {
    // Bonamoussadi (Douala), utilisé comme point de référence.
    $near = publishSearchableListing([
        'usage_class' => UsageClass::Residential,
        'lat' => 4.0730,
        'lng' => 9.7520,
    ]);
    // Yaoundé, à plus de 200 km — hors du rayon de 5 km demandé.
    $far = publishSearchableListing([
        'usage_class' => UsageClass::Residential,
        'lat' => 3.8480,
        'lng' => 11.5021,
    ]);

    $this->waitUntilPublishedAtLeast(2);

    $response = $this->getJson('/api/v1/search?usage_class=residential&lat=4.0730&lng=9.7520&radius_km=5');

    $ids = collect($response->json('data.results'))->pluck('id');
    expect($ids)->toContain($near->id);
    expect($ids)->not->toContain($far->id);
});

it('applique le filtre équipements en intersection (ET, pas OU)', function () {
    $both = publishSearchableListing([
        'usage_class' => UsageClass::Residential,
        'amenities' => ['water_247', 'generator'],
    ]);
    $onlyOne = publishSearchableListing([
        'usage_class' => UsageClass::Residential,
        'amenities' => ['water_247'],
    ]);

    $this->waitUntilPublishedAtLeast(2);

    $response = $this->getJson('/api/v1/search?usage_class=residential&amenities[]=water_247&amenities[]=generator');

    $ids = collect($response->json('data.results'))->pluck('id');
    expect($ids)->toContain($both->id);
    expect($ids)->not->toContain($onlyOne->id);
});

it('trie par prix croissant', function () {
    publishSearchableListing(['usage_class' => UsageClass::Residential, 'price' => 500000]);
    publishSearchableListing(['usage_class' => UsageClass::Residential, 'price' => 50000]);

    $this->waitUntilPublishedAtLeast(2);

    $response = $this->getJson('/api/v1/search?usage_class=residential&sort=price_asc');

    $prices = collect($response->json('data.results'))->pluck('price');
    expect($prices->first())->toBeLessThanOrEqual($prices->last());
});

it('refuse sort=distance_asc sans lat/lng', function () {
    $response = $this->getJson('/api/v1/search?sort=distance_asc');

    $response->assertStatus(422);
    $response->assertJsonValidationErrors('sort');
});

it('n\'indexe jamais une annonce non publiée', function () {
    $draft = Listing::factory()->create([
        'status' => ListingStatus::Draft,
        'usage_class' => UsageClass::Residential,
        'title' => 'Brouillon jamais public',
    ]);

    // Pas d'attente ici : Listing::shouldBeSearchable() renvoie false pour
    // un brouillon, Scout ne tente même pas de l'envoyer à Meilisearch —
    // il n'y a donc aucune course à attendre, l'absence est immédiate.
    $response = $this->getJson('/api/v1/search?usage_class=residential&q=Brouillon');

    $ids = collect($response->json('data.results'))->pluck('id');
    expect($ids)->not->toContain($draft->id);
});

it('respecte le format JSON standard sur une erreur de validation', function () {
    $response = $this->getJson('/api/v1/search?price_min=abc');

    $response->assertStatus(422);
});

it('n’inclut aucun champ de modération interne dans les résultats de recherche', function (): void {
    $listing = publishSearchableListing([
        'risk_score' => 80,
        'moderation_submitted_at' => now()->subHour(),
        'moderation_decided_at' => now(),
        'moderation_reason_code' => 'title_unverifiable',
        'moderation_message' => 'Message interne de contrôle.',
    ]);
    $this->waitUntilPublishedAtLeast(1);

    $response = $this->getJson('/api/v1/search?q='.urlencode((string) $listing->title))->assertOk();
    $serialized = json_encode($response->json(), JSON_THROW_ON_ERROR);

    expect($serialized)->not->toContain(
        'risk_score',
        'moderation_submitted_at',
        'moderation_decided_at',
        'moderation_reason_code',
        'moderation_message',
    );
});

it('met la recherche à jour après une mise en avant et une inspection', function () {
    $listing = publishSearchableListing(['usage_class' => UsageClass::Residential, 'indice_immoafrica' => null, 'boosted_until' => null]);
    $this->waitUntilListingIdsIndexed([$listing->id]);
    $result = fn (): array => $this->getJson('/api/v1/search?usage_class=residential')->json('data.results.0') ?? [];
    expect($result()['is_boosted'])->toBeFalse();

    $boosts = app(BoostOrderService::class);
    $boosts->activate($boosts->createOrder($listing, BoostPlan::OneWeek));
    app(IndiceImmoAfricaService::class)->refreshAndPersist(ListingEvaluation::create([
        'listing_id' => $listing->id,
        'inspector_id' => User::factory()->create()->id,
        'category_scores' => [],
        'risk_flags' => [],
        'inspected_at' => now(),
    ]));

    expect($this->waitUntilSearchable(fn (): bool => $result()['is_boosted'] && $result()['indice_immoafrica'] !== null))->toBeTrue();
});
