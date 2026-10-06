<?php

declare(strict_types=1);

use App\Models\Conversation;
use App\Models\Listing;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;

uses(RefreshDatabase::class);

it('blocks message sending beyond 20 per minute', function () {
    // Évite tout effet de bord réel du bot FAQ (appel IA) pendant que ce
    // test envoie volontairement beaucoup de messages d'affilée.
    Queue::fake();

    $sender = User::factory()->create(['phone_verified_at' => now()]);
    $other = User::factory()->create(['phone_verified_at' => now()]);
    $conversation = Conversation::factory()->create([
        'participant_one_id' => $sender->id,
        'participant_two_id' => $other->id,
    ]);

    $this->actingAs($sender);

    for ($i = 1; $i <= 20; $i++) {
        $this->postJson("/api/v1/conversations/{$conversation->id}/messages", [
            'type' => 'text',
            'content' => "Message numéro {$i}",
        ])->assertCreated();
    }

    $this->postJson("/api/v1/conversations/{$conversation->id}/messages", [
        'type' => 'text',
        'content' => 'Le 21e, qui doit être bloqué.',
    ])->assertStatus(429);
});

it('blocks starting new conversations beyond 10 per minute', function () {
    $seeker = User::factory()->create(['phone_verified_at' => now()]);
    $this->actingAs($seeker);

    for ($i = 1; $i <= 10; $i++) {
        $owner = User::factory()->create(['phone_verified_at' => now()]);
        $listing = Listing::factory()->create();

        $this->postJson('/api/v1/conversations', [
            'listing_id' => $listing->id,
            'recipient_id' => $owner->id,
        ])->assertCreated();
    }

    $owner = User::factory()->create(['phone_verified_at' => now()]);
    $listing = Listing::factory()->create();

    $this->postJson('/api/v1/conversations', [
        'listing_id' => $listing->id,
        'recipient_id' => $owner->id,
    ])->assertStatus(429);
});
