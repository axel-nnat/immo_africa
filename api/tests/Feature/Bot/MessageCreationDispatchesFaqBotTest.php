<?php

declare(strict_types=1);

use App\Jobs\RespondToFaqBotMessage;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->sender = User::factory()->create(['phone_verified_at' => now()]);
    $this->conversation = Conversation::factory()->create(['participant_one_id' => $this->sender->id]);
});

it('dispatches the FAQ bot job when a human posts a text message', function () {
    Bus::fake();

    Message::factory()->create([
        'conversation_id' => $this->conversation->id,
        'sender_id' => $this->sender->id,
        'type' => Message::TYPE_TEXT,
    ]);

    Bus::assertDispatched(RespondToFaqBotMessage::class);
});

it('does not dispatch the bot job for a non-text message', function () {
    Bus::fake();

    Message::factory()->create([
        'conversation_id' => $this->conversation->id,
        'sender_id' => $this->sender->id,
        'type' => Message::TYPE_PHOTO,
        'attachment_url' => 'https://cdn.example.com/photo.jpg',
        'content' => null,
    ]);

    Bus::assertNotDispatched(RespondToFaqBotMessage::class);
});

it('does not dispatch the bot job for a message the bot itself sent', function () {
    Bus::fake();

    Message::factory()->create([
        'conversation_id' => $this->conversation->id,
        'sender_id' => $this->sender->id,
        'type' => Message::TYPE_TEXT,
        'metadata' => ['source' => 'faq_bot', 'intent' => 'price', 'confidence' => 0.9],
    ]);

    Bus::assertNotDispatched(RespondToFaqBotMessage::class);
});

it('does not dispatch the bot job once a human handoff is already flagged', function () {
    $this->conversation->forceFill(['needs_human_at' => now()])->save();

    Bus::fake();

    Message::factory()->create([
        'conversation_id' => $this->conversation->id,
        'sender_id' => $this->sender->id,
        'type' => Message::TYPE_TEXT,
    ]);

    Bus::assertNotDispatched(RespondToFaqBotMessage::class);
});

it('still updates last_message_at even when the bot job is not dispatched', function () {
    Bus::fake();

    $message = Message::factory()->create([
        'conversation_id' => $this->conversation->id,
        'sender_id' => $this->sender->id,
        'type' => Message::TYPE_PHOTO,
        'attachment_url' => 'https://cdn.example.com/photo.jpg',
        'content' => null,
    ]);

    expect($this->conversation->fresh()->last_message_at->eq($message->created_at))->toBeTrue();
});
