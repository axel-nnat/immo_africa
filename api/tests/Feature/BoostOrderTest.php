<?php

use App\Models\BoostOrder;
use App\Models\Listing;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

it('le propriétaire peut commander un boost sur sa propre annonce publiée', function () {
    $owner = User::factory()->create(['role' => 'owner']);
    $listing = Listing::factory()->for($owner, 'owner')->create(['status' => 'published']);
    Sanctum::actingAs($owner);

    $response = $this->postJson("/api/v1/listings/{$listing->id}/boost", ['plan' => 'one_week']);

    $response->assertCreated();
    $response->assertJsonPath('data.status', 'pending');
    $response->assertJsonPath('data.duration_days', 7);
    $response->assertJsonPath('data.amount', 1000);
});

it('refuse de booster une annonce pas encore publiée', function () {
    $owner = User::factory()->create(['role' => 'owner']);
    $listing = Listing::factory()->for($owner, 'owner')->create(['status' => 'draft']);
    Sanctum::actingAs($owner);

    $response = $this->postJson("/api/v1/listings/{$listing->id}/boost", ['plan' => 'one_week']);

    $response->assertStatus(403);
});

it('refuse à un tiers de booster l\'annonce d\'un autre propriétaire', function () {
    $owner = User::factory()->create(['role' => 'owner']);
    $listing = Listing::factory()->for($owner, 'owner')->create(['status' => 'published']);
    $intruder = User::factory()->create(['role' => 'owner']);
    Sanctum::actingAs($intruder);

    $response = $this->postJson("/api/v1/listings/{$listing->id}/boost", ['plan' => 'one_week']);

    $response->assertStatus(403);
});

it('rejette un plan inconnu', function () {
    $owner = User::factory()->create(['role' => 'owner']);
    $listing = Listing::factory()->for($owner, 'owner')->create(['status' => 'published']);
    Sanctum::actingAs($owner);

    $response = $this->postJson("/api/v1/listings/{$listing->id}/boost", ['plan' => 'six_months']);

    $response->assertStatus(422);
});

it('le propriétaire peut consulter sa propre commande de boost', function () {
    $owner = User::factory()->create(['role' => 'owner']);
    $listing = Listing::factory()->for($owner, 'owner')->create();
    $order = BoostOrder::create([
        'listing_id' => $listing->id,
        'owner_id' => $owner->id,
        'duration_days' => 3,
        'amount' => 500,
        'status' => 'pending',
    ]);
    Sanctum::actingAs($owner);

    $response = $this->getJson("/api/v1/boost-orders/{$order->id}");

    $response->assertOk();
    $response->assertJsonPath('data.id', $order->id);
});

it('refuse à un tiers de consulter la commande de boost d\'un autre propriétaire', function () {
    $owner = User::factory()->create(['role' => 'owner']);
    $listing = Listing::factory()->for($owner, 'owner')->create();
    $order = BoostOrder::create([
        'listing_id' => $listing->id,
        'owner_id' => $owner->id,
        'duration_days' => 3,
        'amount' => 500,
        'status' => 'pending',
    ]);
    $intruder = User::factory()->create(['role' => 'owner']);
    Sanctum::actingAs($intruder);

    $response = $this->getJson("/api/v1/boost-orders/{$order->id}");

    $response->assertStatus(404);
});
