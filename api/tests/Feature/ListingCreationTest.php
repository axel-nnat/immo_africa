<?php

use App\Enums\ListingStatus;
use App\Enums\UsageClass;
use App\Models\Listing;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

function makeOwnerUser(): User
{
    return User::factory()->create([
        'role' => 'owner',
        'phone_verified_at' => now(),
    ]);
}

$validPayload = fn (array $overrides = []) => array_merge([
    'usage_class' => 'residential',
    'property_type' => 'studio',
    'price_period' => 'month',
    'title' => 'Studio meublé à Bonamoussadi',
    'price' => 85000,
    'city' => 'Douala',
    'neighborhood' => 'Bonamoussadi',
    'lat' => 4.0669,
    'lng' => 9.7370,
], $overrides);

it('crée une annonce résidentielle en brouillon avec un type cohérent', function () use ($validPayload) {
    $owner = makeOwnerUser();
    Sanctum::actingAs($owner);

    $response = $this->postJson('/api/v1/listings', $validPayload());

    $response->assertCreated();
    $response->assertJsonPath('success', true);
    $response->assertJsonPath('data.status', ListingStatus::Draft->value);

    $listing = Listing::where('owner_id', $owner->id)->first();
    expect($listing->usage_class)->toBe(UsageClass::Residential);
});

it('refuse un bien business avec un type résidentiel', function () use ($validPayload) {
    Sanctum::actingAs(makeOwnerUser());

    $response = $this->postJson('/api/v1/listings', $validPayload([
        'usage_class' => 'business',
        'property_type' => 'apartment', // incohérent : résidentiel sous business
    ]));

    $response->assertStatus(422);
    $response->assertJsonValidationErrors('property_type');
});

it('refuse un bien résidentiel avec un type business', function () use ($validPayload) {
    Sanctum::actingAs(makeOwnerUser());

    $response = $this->postJson('/api/v1/listings', $validPayload([
        'usage_class' => 'residential',
        'property_type' => 'warehouse', // incohérent : business sous résidentiel
    ]));

    $response->assertStatus(422);
    $response->assertJsonValidationErrors('property_type');
});

it('accepte un type résidentiel partagé par la classe évènement', function () use ($validPayload) {
    Sanctum::actingAs(makeOwnerUser());

    $response = $this->postJson('/api/v1/listings', $validPayload([
        'usage_class' => 'event',
        'property_type' => 'apartment', // chevauchement volontaire, décision 0014
        'price_period' => 'day',
    ]));

    $response->assertCreated();
});

it('refuse event_hall pour la classe résidentielle', function () use ($validPayload) {
    Sanctum::actingAs(makeOwnerUser());

    $response = $this->postJson('/api/v1/listings', $validPayload([
        'property_type' => 'event_hall',
    ]));

    $response->assertStatus(422);
    $response->assertJsonValidationErrors('property_type');
});

it('ne compte pas les annonces rejetées ou archivées dans le quota gratuit', function () {
    $owner = makeOwnerUser();
    Listing::factory()->for($owner, 'owner')->create(['status' => 'rejected']);
    Listing::factory()->for($owner, 'owner')->create(['status' => 'archived']);
    Listing::factory()->for($owner, 'owner')->create(['status' => 'published']);

    // 3 annonces réelles, 1 seule "active" (published) : le quota de 2
    // gratuites laisse encore de la place — comportement affiné en 0013.
    expect($owner->can('create', Listing::class))->toBeTrue();
});

it('bloque un propriétaire à sa 3e annonce active gratuite', function () {
    $owner = makeOwnerUser();
    Listing::factory()->for($owner, 'owner')->count(2)->create(); // published par défaut

    expect($owner->can('create', Listing::class))->toBeFalse();
});

it('transitionne une annonce de brouillon vers en_moderation via submit', function () {
    $owner = makeOwnerUser();
    $listing = Listing::factory()->for($owner, 'owner')->draft()->create();
    Sanctum::actingAs($owner);

    $response = $this->postJson("/api/v1/listings/{$listing->id}/submit");

    $response->assertOk();
    $response->assertJsonPath('data.status', ListingStatus::PendingModeration->value);
});

it('refuse de soumettre une annonce déjà publiée', function () {
    $owner = makeOwnerUser();
    $listing = Listing::factory()->for($owner, 'owner')->create(); // published par défaut
    Sanctum::actingAs($owner);

    $response = $this->postJson("/api/v1/listings/{$listing->id}/submit");

    $response->assertStatus(409);
});

it('refuse à un tiers de soumettre l\'annonce d\'un autre propriétaire', function () {
    $owner = makeOwnerUser();
    $intruder = makeOwnerUser();
    $listing = Listing::factory()->for($owner, 'owner')->draft()->create();
    Sanctum::actingAs($intruder);

    $response = $this->postJson("/api/v1/listings/{$listing->id}/submit");

    $response->assertStatus(403);
});
