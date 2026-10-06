<?php

declare(strict_types=1);

use App\Models\Conversation;
use App\Models\Listing;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('lets a participant view their own conversation', function () {
    $userA = User::factory()->create(['phone_verified_at' => now()]);
    $userB = User::factory()->create(['phone_verified_at' => now()]);
    $conversation = Conversation::factory()->create([
        'participant_one_id' => $userA->id,
        'participant_two_id' => $userB->id,
    ]);

    $this->actingAs($userA)
        ->getJson("/api/v1/conversations/{$conversation->id}")
        ->assertOk()
        ->assertJsonPath('id', $conversation->id);
});

it('forbids a non-participant from viewing a conversation', function () {
    $outsider = User::factory()->create(['phone_verified_at' => now()]);
    $conversation = Conversation::factory()->create();

    $this->actingAs($outsider)
        ->getJson("/api/v1/conversations/{$conversation->id}")
        ->assertForbidden();
});

it('only lists conversations the authenticated user participates in', function () {
    $me = User::factory()->create(['phone_verified_at' => now()]);
    $mine = Conversation::factory()->create(['participant_one_id' => $me->id]);
    Conversation::factory()->create(); // conversation sans rapport

    $response = $this->actingAs($me)
        ->getJson('/api/v1/conversations')
        ->assertOk();

    $ids = collect($response->json('data'))->pluck('id');

    expect($ids)->toContain($mine->id)->and($ids)->toHaveCount(1);
});

it('is idempotent: starting a conversation twice for the same pair and listing returns the same record', function () {
    $userA = User::factory()->create(['phone_verified_at' => now()]);
    $userB = User::factory()->create(['phone_verified_at' => now()]);
    $listing = Listing::factory()->create();

    $first = $this->actingAs($userA)
        ->postJson('/api/v1/conversations', ['listing_id' => $listing->id, 'recipient_id' => $userB->id])
        ->assertCreated()
        ->json('id');

    $second = $this->actingAs($userB)
        ->postJson('/api/v1/conversations', ['listing_id' => $listing->id, 'recipient_id' => $userA->id])
        ->assertCreated()
        ->json('id');

    expect($second)->toBe($first)
        ->and(Conversation::count())->toBe(1);
});

it('rejects starting a conversation with oneself', function () {
    $user = User::factory()->create(['phone_verified_at' => now()]);
    $listing = Listing::factory()->create();

    $this->actingAs($user)
        ->postJson('/api/v1/conversations', ['listing_id' => $listing->id, 'recipient_id' => $user->id])
        ->assertStatus(422);
});

it('prevents starting a conversation when a participant has not verified their phone', function () {
    $verified = User::factory()->create(['phone_verified_at' => now()]);
    $unverified = User::factory()->create(['phone_verified_at' => null]);
    $listing = Listing::factory()->create();

    $this->actingAs($verified)
        ->postJson('/api/v1/conversations', ['listing_id' => $listing->id, 'recipient_id' => $unverified->id])
        ->assertForbidden();
});
