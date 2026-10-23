<?php

declare(strict_types=1);

use App\Contracts\AiProviderContract;
use App\Models\Conversation;
use App\Models\Listing;
use App\Models\Message;
use App\Models\User;
use App\Notifications\Channels\PushChannel;
use App\Notifications\Channels\SmsChannel;
use App\Notifications\Channels\WhatsAppChannel;
use App\Notifications\HumanHandoffNeededNotification;
use App\Services\Chat\ConversationService;
use App\Services\Chat\FaqBotService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;

uses(RefreshDatabase::class);

it('uses SMS, Push and WhatsApp channels', function () {
    $conversation = Conversation::factory()->create();
    $notification = new HumanHandoffNeededNotification($conversation);

    expect($notification->via(null))->toBe([SmsChannel::class, PushChannel::class, WhatsAppChannel::class]);
});

it('is actually sent by FaqBotService when handing off to a human', function () {
    Notification::fake();
    // Message::factory()->create() plus bas déclenche MessageObserver, qui
    // redéclencherait RespondToFaqBotMessage indépendamment de l'appel
    // manuel à $bot->respond() ci-dessous — Queue::fake() neutralise ce
    // second déclenchement pour isoler ce que ce test vérifie réellement.
    Queue::fake();

    $asker = User::factory()->create(['phone_verified_at' => now()]);
    $recipient = User::factory()->create(['phone_verified_at' => now()]);
    $listing = Listing::factory()->create();
    $conversation = Conversation::factory()->create([
        'listing_id' => $listing->id,
        'participant_one_id' => $asker->id,
        'participant_two_id' => $recipient->id,
    ]);

    $ai = Mockery::mock(AiProviderContract::class);
    $ai->shouldReceive('extractStructured')->andReturn(['intent' => 'out_of_script', 'confidence' => 0.9]);

    $incoming = Message::factory()->create([
        'conversation_id' => $conversation->id,
        'sender_id' => $asker->id,
        'type' => 'text',
        'content' => 'Je veux négocier le prix de 30%.',
    ]);

    $bot = new FaqBotService($ai, app(ConversationService::class));
    $bot->respond($incoming);

    Notification::assertSentTo($recipient, HumanHandoffNeededNotification::class);
});

it('does not send a second handoff notification once needs_human_at is already set', function () {
    Notification::fake();
    Queue::fake();

    $asker = User::factory()->create(['phone_verified_at' => now()]);
    $recipient = User::factory()->create(['phone_verified_at' => now()]);
    $listing = Listing::factory()->create();
    $conversation = Conversation::factory()->create([
        'listing_id' => $listing->id,
        'participant_one_id' => $asker->id,
        'participant_two_id' => $recipient->id,
        'needs_human_at' => now(),
    ]);

    $ai = Mockery::mock(AiProviderContract::class);
    $ai->shouldReceive('extractStructured')->never();

    $incoming = Message::factory()->create([
        'conversation_id' => $conversation->id,
        'sender_id' => $asker->id,
        'type' => 'text',
        'content' => 'Une autre question.',
    ]);

    $bot = new FaqBotService($ai, app(ConversationService::class));
    $bot->respond($incoming);

    Notification::assertNotSentTo($recipient, HumanHandoffNeededNotification::class);
});
