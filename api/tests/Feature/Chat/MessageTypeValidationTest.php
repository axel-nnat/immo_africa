<?php

declare(strict_types=1);

use App\Models\Conversation;
use App\Models\Listing;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->sender = User::factory()->create(['phone_verified_at' => now()]);
    $this->other = User::factory()->create(['phone_verified_at' => now()]);
    $this->conversation = Conversation::factory()->create([
        'participant_one_id' => $this->sender->id,
        'participant_two_id' => $this->other->id,
    ]);
});

it('requires content for a text message', function () {
    $this->actingAs($this->sender)
        ->postJson("/api/v1/conversations/{$this->conversation->id}/messages", ['type' => 'text'])
        ->assertStatus(422)
        ->assertJsonValidationErrors('content');
});

it('accepts a valid text message', function () {
    $this->actingAs($this->sender)
        ->postJson("/api/v1/conversations/{$this->conversation->id}/messages", [
            'type' => 'text',
            'content' => 'La visite est-elle possible samedi matin ?',
        ])
        ->assertCreated();
});

it('requires attachment_url for a photo message', function () {
    $this->actingAs($this->sender)
        ->postJson("/api/v1/conversations/{$this->conversation->id}/messages", ['type' => 'photo'])
        ->assertStatus(422)
        ->assertJsonValidationErrors('attachment_url');
});

it('accepts a valid photo message', function () {
    $this->actingAs($this->sender)
        ->postJson("/api/v1/conversations/{$this->conversation->id}/messages", [
            'type' => 'photo',
            'attachment_url' => 'https://cdn.example.com/photo.jpg',
        ])
        ->assertCreated();
});

it('requires metadata.listing_id for a listing_share message', function () {
    $this->actingAs($this->sender)
        ->postJson("/api/v1/conversations/{$this->conversation->id}/messages", ['type' => 'listing_share'])
        ->assertStatus(422)
        ->assertJsonValidationErrors('metadata.listing_id');
});

it('accepts a valid listing_share message', function () {
    $shared = Listing::factory()->create();

    $this->actingAs($this->sender)
        ->postJson("/api/v1/conversations/{$this->conversation->id}/messages", [
            'type' => 'listing_share',
            'metadata' => ['listing_id' => $shared->id],
        ])
        ->assertCreated()
        ->assertJsonPath('metadata.listing_id', $shared->id);
});

it('requires a future metadata.requested_at for a visit_request message', function () {
    $this->actingAs($this->sender)
        ->postJson("/api/v1/conversations/{$this->conversation->id}/messages", [
            'type' => 'visit_request',
            'metadata' => ['requested_at' => now()->subDay()->toDateTimeString()],
        ])
        ->assertStatus(422)
        ->assertJsonValidationErrors('metadata.requested_at');
});

it('accepts a valid visit_request message', function () {
    $this->actingAs($this->sender)
        ->postJson("/api/v1/conversations/{$this->conversation->id}/messages", [
            'type' => 'visit_request',
            'metadata' => ['requested_at' => now()->addDays(2)->toDateTimeString(), 'note' => 'Le matin si possible'],
        ])
        ->assertCreated();
});

it('forbids a non-participant from posting a message', function () {
    $outsider = User::factory()->create(['phone_verified_at' => now()]);

    $this->actingAs($outsider)
        ->postJson("/api/v1/conversations/{$this->conversation->id}/messages", [
            'type' => 'text',
            'content' => 'Je ne devrais pas pouvoir écrire ici.',
        ])
        ->assertForbidden();
});
