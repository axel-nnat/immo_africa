<?php

declare(strict_types=1);

use App\Models\Conversation;
use App\Models\Message;
use App\Models\User;
use App\Notifications\NewMessageNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;

uses(RefreshDatabase::class);

it('notifies the other participant, never the sender, when a message is created', function () {
    Notification::fake();
    // La création du message déclenche aussi RespondToFaqBotMessage (Lot
    // 4B) — Queue::fake() l'empêche de s'exécuter et d'appeler l'API
    // Claude réellement ; ce test ne porte que sur la notification.
    Queue::fake();

    $sender = User::factory()->create(['phone_verified_at' => now()]);
    $recipient = User::factory()->create(['phone_verified_at' => now()]);
    $conversation = Conversation::factory()->create([
        'participant_one_id' => $sender->id,
        'participant_two_id' => $recipient->id,
    ]);

    Message::factory()->create([
        'conversation_id' => $conversation->id,
        'sender_id' => $sender->id,
        'type' => Message::TYPE_TEXT,
        'content' => 'Bonjour !',
    ]);

    Notification::assertSentTo($recipient, NewMessageNotification::class);
    Notification::assertNotSentTo($sender, NewMessageNotification::class);
});

it('also notifies on a bot-sourced message, unlike the bot dispatch filter', function () {
    Notification::fake();
    Queue::fake();

    $asker = User::factory()->create(['phone_verified_at' => now()]);
    $other = User::factory()->create(['phone_verified_at' => now()]);
    $conversation = Conversation::factory()->create([
        'participant_one_id' => $asker->id,
        'participant_two_id' => $other->id,
    ]);

    Message::factory()->create([
        'conversation_id' => $conversation->id,
        'sender_id' => $other->id,
        'type' => Message::TYPE_TEXT,
        'content' => 'Le loyer est de 250 000 FCFA.',
        'metadata' => ['source' => 'faq_bot', 'intent' => 'price', 'confidence' => 0.9],
    ]);

    Notification::assertSentTo($asker, NewMessageNotification::class);
});

it('produces a type-appropriate body for each message type', function () {
    $cases = [
        Message::TYPE_TEXT => 'Un message assez court pour ne pas être tronqué.',
        Message::TYPE_PHOTO => 'Vous avez reçu une photo.',
        Message::TYPE_LISTING_SHARE => 'Une annonce vous a été partagée.',
        Message::TYPE_VISIT_REQUEST => 'Une demande de visite a été envoyée.',
    ];

    foreach ($cases as $type => $expectedBody) {
        $message = Message::factory()->make([
            'type' => $type,
            'content' => $type === Message::TYPE_TEXT ? $expectedBody : null,
        ]);

        $notification = new NewMessageNotification($message);
        $push = $notification->toPush(null);

        expect($push['body'])->toBe($expectedBody);
    }
});
