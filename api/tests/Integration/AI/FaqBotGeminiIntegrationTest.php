<?php

declare(strict_types=1);

/**
 * Valide FaqBotService de bout en bout avec un VRAI appel réseau vers
 * l'API Gemini (niveau gratuit) — jamais exécutée par défaut :
 *
 *   vendor\bin\pest --exclude-group=ai-integration   (défaut recommandé)
 *   vendor\bin\pest --group=ai-integration            (lance uniquement celle-ci)
 *
 * Les tests unitaires (ClaudeAiProviderTest, GeminiAiProviderTest,
 * FaqBotServiceTest) restent mockés et couvrent déjà toute la logique
 * métier — cette suite ne teste qu'une seule chose : que
 * GeminiAiProvider sait vraiment parler à l'API Gemini réelle
 * aujourd'hui, avec le schéma JSON qu'on lui donne. Coûte quelques
 * appels gratuits à chaque exécution, donc volontairement pas dans la
 * boucle habituelle.
 */

use App\Models\Conversation;
use App\Models\Listing;
use App\Models\Message;
use App\Models\User;
use App\Services\AI\GeminiAiProvider;
use App\Services\Chat\ConversationService;
use App\Services\Chat\FaqBotService;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    if (! env('GEMINI_API_KEY')) {
        $this->markTestSkipped('GEMINI_API_KEY absente — suite d\'intégration IA ignorée.');
    }

    $this->botUser = User::factory()->create();
    config(['services.faq_bot.user_id' => $this->botUser->id]);

    $this->asker = User::factory()->create();
    $this->listing = Listing::factory()->create([
        'price' => 185000,
        'status' => 'published',
        'neighborhood' => 'Bonamoussadi',
        'city' => 'Douala',
    ]);
    $this->conversation = Conversation::factory()->create([
        'listing_id' => $this->listing->id,
        'participant_two_id' => $this->asker->id,
    ]);

    $gemini = new GeminiAiProvider(
        apiKey: (string) env('GEMINI_API_KEY'),
        model: env('GEMINI_MODEL', 'gemini-3.6-flash'),
    );

    $this->bot = new FaqBotService($gemini, app(ConversationService::class));
});

it('classifies an explicit price question correctly via the real Gemini API', function () {
    $message = Message::withoutEvents(fn () => Message::factory()->create([
        'conversation_id' => $this->conversation->id,
        'sender_id' => $this->asker->id,
        'type' => Message::TYPE_TEXT,
        'content' => "C'est combien le loyer par mois pour ce bien ?",
    ]));

    $this->bot->respond($message);

    $reply = $this->conversation->messages()->latest('id')->first();

    expect($reply->metadata['intent'] ?? null)->toBe('price')
        ->and($reply->content)->toContain('185 000 FCFA');
})->group('ai-integration');


it('classifies an availability question correctly via the real Gemini API', function () {
    $message = Message::withoutEvents(fn () => Message::factory()->create([
        'conversation_id' => $this->conversation->id,
        'sender_id' => $this->asker->id,
        'type' => Message::TYPE_TEXT,
        'content' => 'Est-ce que ce logement est encore disponible actuellement ?',
    ]));

    $this->bot->respond($message);

    $reply = $this->conversation->messages()->latest('id')->first();

    expect($reply?->metadata['intent'] ?? null)->toBe('availability');
})->group('ai-integration');

it('classifies an address question correctly via the real Gemini API', function () {
    $message = Message::withoutEvents(fn () => Message::factory()->create([
        'conversation_id' => $this->conversation->id,
        'sender_id' => $this->asker->id,
        'type' => Message::TYPE_TEXT,
        'content' => 'Le logement se trouve dans quel quartier exactement ?',
    ]));

    $this->bot->respond($message);

    $reply = $this->conversation->messages()->latest('id')->first();

    expect($reply?->metadata['intent'] ?? null)->toBe('address');
})->group('ai-integration');

it('hands off an out-of-script negotiation attempt via the real Gemini API', function () {
    $message = Message::withoutEvents(fn () => Message::factory()->create([
        'conversation_id' => $this->conversation->id,
        'sender_id' => $this->asker->id,
        'type' => Message::TYPE_TEXT,
        'content' => 'Bonjour, seriez-vous prêt à baisser le prix de 20 000 FCFA ?',
    ]));

    $this->bot->respond($message);

    expect($this->conversation->fresh()->needs_human_at)->not->toBeNull();
})->group('ai-integration');
