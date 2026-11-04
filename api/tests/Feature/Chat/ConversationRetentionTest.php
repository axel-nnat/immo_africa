<?php

use App\Models\Conversation;
use App\Models\Message;
use App\Models\User;
use App\Services\Chat\ConversationRetentionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;

uses(RefreshDatabase::class);

it('conserve une conversation récente et archive une conversation de plus de douze mois', function () {
    Carbon::setTestNow('2026-11-03 10:00:00');
    $recent = Conversation::factory()->create(['last_message_at' => now()->subMonths(11)]);
    $old = Conversation::factory()->create(['last_message_at' => now()->subMonths(12)->subDay()]);

    $result = app(ConversationRetentionService::class)->process();

    expect($result['archived'])->toBe(1)
        ->and($result['purged'])->toBe(0)
        ->and($recent->fresh()->archived_at)->toBeNull()
        ->and($old->fresh()->archived_at)->not->toBeNull();
});

it('purge une conversation ancienne seulement après demande explicite', function () {
    Carbon::setTestNow('2026-11-03 10:00:00');
    $conversation = Conversation::factory()->create([
        'last_message_at' => now()->subMonths(13),
    ]);
    Message::factory()->create([
        'conversation_id' => $conversation->id,
        'sender_id' => $conversation->participant_one_id,
        'content' => 'Message à purger',
    ]);
    app(ConversationRetentionService::class)->requestPurge($conversation);
    $conversation->fresh()->update(['last_message_at' => now()->subMonths(13)]);
    $result = app(ConversationRetentionService::class)->process();

    expect($result['purged'])->toBe(1)
        ->and(Conversation::find($conversation->id))->toBeNull()
        ->and(Message::where('conversation_id', $conversation->id)->exists())->toBeFalse();
});

it('permet à un participant de demander la purge sans permettre à un tiers', function () {
    $conversation = Conversation::factory()->create();
    $participant = User::findOrFail($conversation->participant_one_id);
    $other = User::factory()->create();

    $this->actingAs($participant)
        ->deleteJson("/api/v1/conversations/{$conversation->id}")
        ->assertAccepted()
        ->assertJsonPath('success', true);

    $this->actingAs($other)
        ->deleteJson("/api/v1/conversations/{$conversation->id}")
        ->assertForbidden();
});

afterEach(function () {
    Carbon::setTestNow();
});
