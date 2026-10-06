<?php

declare(strict_types=1);

use App\Enums\ListingStatus;
use App\Http\Resources\ListingSearchResource;
use App\Models\Listing;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('returns the formatted location on the public listing detail endpoint', function () {
    $listing = Listing::factory()->create([
        'status' => ListingStatus::Published,
        'landmark' => 'Face pharmacie du Carrefour',
        'neighborhood' => 'Bonamoussadi',
        'city' => 'Douala',
    ]);

    $this->getJson("/api/v1/listings/{$listing->id}")
        ->assertOk()
        ->assertJsonPath('data.landmark', 'Face pharmacie du Carrefour')
        ->assertJsonPath('data.display_location', 'Face pharmacie du Carrefour, Bonamoussadi, Douala');
});

it('returns the formatted location from the search result resource', function () {
    $resource = new ListingSearchResource([
        'id' => 42,
        'usage_class' => 'residential',
        'property_type' => 'apartment',
        'price_period' => 'month',
        'title' => 'Appartement',
        'description' => null,
        'price' => 100000,
        'surface_m2' => null,
        'city' => 'Douala',
        'neighborhood' => 'Bonamoussadi',
        'landmark' => 'Bonamoussadi, face pharmacie',
        'amenities' => [],
        'indice_immoafrica' => null,
        'is_boosted' => false,
        '_geo' => null,
        'photo_urls' => [],
    ]);

    expect($resource->resolve()['landmark'])->toBe('Bonamoussadi, face pharmacie')
        ->and($resource->resolve()['display_location'])->toBe('Bonamoussadi, face pharmacie, Douala');
});
