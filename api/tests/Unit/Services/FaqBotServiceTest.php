<?php

declare(strict_types=1);

use App\Contracts\AiProviderContract;
use App\Models\Conversation;
use App\Models\Listing;
use App\Models\Message;
use App\Models\User;
use App\Services\Chat\FaqBotService;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->botUser = User::factory()->create();
    config(['services.faq_bot.user_id' => $this->botUser->id]);

    $this->asker = User::factory()->create();
    $this->listing = Listing::factory()->create([
        'price' => 185000,
        'status' => 'published',
        'neighborhood' => 'Bonamoussadi',
        'city' => 'Douala',
        'landmark' => 'Face pharmacie du Carrefour',
    ]);
    $this->conversation = Conversation::factory()->create([
        'listing_id' => $this->listing->id,
        'participant_two_id' => $this->asker->id,
    ]);

    // withoutEvents() désactive MessageObserver le temps de cette création.
    // En QUEUE_CONNECTION=sync (voir phpunit.xml), sans ça,
    // RespondToFaqBotMessage s'exécuterait immédiatement avec le vrai
    // AiProviderContract (aucun mock encore installé à ce stade du
    // beforeEach) et poserait needs_human_at avant même le corps du test —
    // faussant chaque assertion sur $this->incoming / $this->conversation.
    $this->incoming = Message::withoutEvents(fn () => Message::factory()->create([
        'conversation_id' => $this->conversation->id,
        'sender_id' => $this->asker->id,
        'type' => Message::TYPE_TEXT,
        'content' => 'Une question sur ce bien.',
    ]));
});

it('answers a price question with the real listing price, in FCFA', function () {
    $this->mock(AiProviderContract::class, function ($mock) {
        $mock->shouldReceive('extractStructured')->once()->andReturn(['intent' => 'price', 'confidence' => 0.95]);
    });

    app(FaqBotService::class)->respond($this->incoming);

    $reply = $this->conversation->messages()->latest('id')->first();

    expect($reply->sender_id)->toBe($this->botUser->id)
        ->and($reply->content)->toBe('Le loyer affiché pour cette annonce est de 185 000 FCFA.')
        ->and($reply->metadata)->toEqual(['source' => 'faq_bot', 'intent' => 'price', 'confidence' => 0.95])
        ->and($this->conversation->fresh()->needs_human_at)->toBeNull();
});

it('answers an availability question for a published listing', function () {
    $this->mock(AiProviderContract::class, fn ($mock) => $mock->shouldReceive('extractStructured')
        ->once()->andReturn(['intent' => 'availability', 'confidence' => 0.8]));

    app(FaqBotService::class)->respond($this->incoming);

    expect($this->conversation->messages()->latest('id')->first()->content)
        ->toBe('Ce bien est actuellement disponible.');
});

it('answers an availability question for an unpublished listing', function () {
    $this->listing->update(['status' => 'rejected']);

    $this->mock(AiProviderContract::class, fn ($mock) => $mock->shouldReceive('extractStructured')
        ->once()->andReturn(['intent' => 'availability', 'confidence' => 0.8]));

    app(FaqBotService::class)->respond($this->incoming);

    expect($this->conversation->messages()->latest('id')->first()->content)
        ->toBe("Ce bien n'est plus disponible pour le moment.");
});

it('answers an address question including the repere descriptif', function () {
    $this->mock(AiProviderContract::class, fn ($mock) => $mock->shouldReceive('extractStructured')
        ->once()->andReturn(['intent' => 'address', 'confidence' => 0.9]));

    app(FaqBotService::class)->respond($this->incoming);

    expect($this->conversation->messages()->latest('id')->first()->content)
        ->toBe('Localisation indicative : Face pharmacie du Carrefour, Bonamoussadi, Douala.');
});

it('omits the repere fragment when the listing has none', function () {
    $this->listing->update(['landmark' => null]);

    $this->mock(AiProviderContract::class, fn ($mock) => $mock->shouldReceive('extractStructured')
        ->once()->andReturn(['intent' => 'address', 'confidence' => 0.9]));

    app(FaqBotService::class)->respond($this->incoming);

    expect($this->conversation->messages()->latest('id')->first()->content)
        ->toBe('Localisation indicative : Bonamoussadi, Douala.');
});

it('hands off to a human on an out_of_script intent, without posting a bot reply', function () {
    $this->mock(AiProviderContract::class, fn ($mock) => $mock->shouldReceive('extractStructured')
        ->once()->andReturn(['intent' => 'out_of_script', 'confidence' => 0.9]));

    app(FaqBotService::class)->respond($this->incoming);

    expect($this->conversation->fresh()->needs_human_at)->not->toBeNull()
        ->and($this->conversation->messages()->where('sender_id', $this->botUser->id)->count())->toBe(0);
});

it('hands off to a human when confidence is below the threshold', function () {
    $this->mock(AiProviderContract::class, fn ($mock) => $mock->shouldReceive('extractStructured')
        ->once()->andReturn(['intent' => 'price', 'confidence' => 0.4]));

    app(FaqBotService::class)->respond($this->incoming);

    expect($this->conversation->fresh()->needs_human_at)->not->toBeNull();
});

it('hands off to a human when the AI provider throws', function () {
    $this->mock(AiProviderContract::class, fn ($mock) => $mock->shouldReceive('extractStructured')
        ->once()->andThrow(new RuntimeException('panne réseau')));

    app(FaqBotService::class)->respond($this->incoming);

    expect($this->conversation->fresh()->needs_human_at)->not->toBeNull();
});

it('hands off to a human when the AI provider returns an incomplete payload', function () {
    $this->mock(AiProviderContract::class, fn ($mock) => $mock->shouldReceive('extractStructured')
        ->once()->andReturn(['intent' => 'price'])); // confidence manquante

    app(FaqBotService::class)->respond($this->incoming);

    expect($this->conversation->fresh()->needs_human_at)->not->toBeNull();
});

it('hands off to a human when the conversation has no listing', function () {
    $orphan = Conversation::factory()->create(['listing_id' => null, 'participant_two_id' => $this->asker->id]);
    $message = Message::factory()->create([
        'conversation_id' => $orphan->id,
        'sender_id' => $this->asker->id,
        'type' => Message::TYPE_TEXT,
        'content' => 'Une question',
    ]);

    $this->mock(AiProviderContract::class, fn ($mock) => $mock->shouldNotReceive('extractStructured'));

    app(FaqBotService::class)->respond($message);

    expect($orphan->fresh()->needs_human_at)->not->toBeNull();
});

it('does not call the AI provider a second time once a human handoff is already flagged', function () {
    $this->conversation->forceFill(['needs_human_at' => now()])->save();

    $this->mock(AiProviderContract::class, fn ($mock) => $mock->shouldNotReceive('extractStructured'));

    app(FaqBotService::class)->respond($this->incoming);

    expect(true)->toBeTrue(); // ne plante pas, ne re-déclenche rien.
});

it('never replies to its own bot-sourced messages (defense in depth)', function () {
    $botMessage = Message::factory()->create([
        'conversation_id' => $this->conversation->id,
        'sender_id' => $this->botUser->id,
        'type' => Message::TYPE_TEXT,
        'content' => 'Le loyer affiché est de 185 000 FCFA.',
        'metadata' => ['source' => 'faq_bot', 'intent' => 'price', 'confidence' => 0.95],
    ]);

    $this->mock(AiProviderContract::class, fn ($mock) => $mock->shouldNotReceive('extractStructured'));

    app(FaqBotService::class)->respond($botMessage);

    expect($this->conversation->messages()->count())->toBe(2); // $this->incoming + $botMessage, rien de plus.
});
