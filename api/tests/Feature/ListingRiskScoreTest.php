<?php

use App\Models\Listing;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

it('submit() calcule et persiste le score de risque sur l\'annonce', function () {
    $owner = User::factory()->create(['role' => 'owner']);
    $listing = Listing::factory()->for($owner, 'owner')->draft()->create([
        'description' => null, // +15
        'amenities' => [],     // +10
        'photo_urls' => [],    // +25
    ]);
    Sanctum::actingAs($owner);

    $response = $this->postJson("/api/v1/listings/{$listing->id}/submit");

    $response->assertOk();
    $response->assertJsonMissingPath('data.risk_score');
    expect($listing->fresh()->risk_score)->toBe(50);
});

it('submit() n\'empêche jamais la modération, quel que soit le score (Tome I 7.4)', function () {
    // Score maximal atteignable par construction, mais le statut suit
    // toujours pending_moderation — aucun raccourci vers "published".
    $owner = User::factory()->create(['role' => 'owner']);
    $listing = Listing::factory()->for($owner, 'owner')->draft()->create([
        'description' => null,
        'amenities' => [],
        'photo_urls' => [],
    ]);
    Sanctum::actingAs($owner);

    $response = $this->postJson("/api/v1/listings/{$listing->id}/submit");

    $response->assertJsonPath('data.status', 'pending_moderation');
});
