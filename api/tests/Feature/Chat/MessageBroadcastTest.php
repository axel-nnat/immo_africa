<?php

declare(strict_types=1);

use App\Events\MessageSent;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\User;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;

uses(RefreshDatabase::class);

it('dispatches MessageSent when a message is posted', function () {
    Event::fake([MessageSent::class]);

    $sender = User::factory()->create(['phone_verified_at' => now()]);
    $other = User::factory()->create(['phone_verified_at' => now()]);
    $conversation = Conversation::factory()->create([
        'participant_one_id' => $sender->id,
        'participant_two_id' => $other->id,
    ]);

    $this->actingAs($sender)
        ->postJson("/api/v1/conversations/{$conversation->id}/messages", [
            'type' => 'text',
            'content' => 'Bonjour, la visite est-elle possible samedi ?',
        ])
        ->assertCreated();

    Event::assertDispatched(
        MessageSent::class,
        fn (MessageSent $event) => $event->message->conversation_id === $conversation->id,
    );
});

it('broadcasts on a private channel named after the conversation', function () {
    $message = Message::factory()->make(['conversation_id' => 42]);

    $channels = (new MessageSent($message))->broadcastOn();

    expect($channels)->toHaveCount(1)
        ->and($channels[0])->toBeInstanceOf(PrivateChannel::class)
        ->and($channels[0]->name)->toBe('private-conversation.42');
});

it('uses a dedicated broadcast event name', function () {
    $message = Message::factory()->make(['conversation_id' => 1]);

    expect((new MessageSent($message))->broadcastAs())->toBe('message.sent');
});
