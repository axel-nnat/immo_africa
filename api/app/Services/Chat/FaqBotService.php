<?php

declare(strict_types=1);

namespace App\Services\Chat;

use App\Contracts\AiProviderContract;
use App\Enums\ListingStatus;
use App\Models\Conversation;
use App\Models\Listing;
use App\Models\Message;
use App\Models\User;
use App\Notifications\HumanHandoffNeededNotification;
use App\Services\Listings\ListingLocationFormatter;

/**
 * Étape 4, Lot 4B (Tome III 1.4, point 2 ; Section C.3).
 *
 * L'IA ne fait QUE classifier l'intention (price/availability/address/
 * out_of_script) via sortie structurée — la réponse elle-même vient d'un
 * template déterministe rempli avec les vraies données de l'annonce
 * (templateFor()). Aucun texte généré par l'IA n'atteint jamais
 * l'utilisateur : c'est ce qui rend le bot prévisible et élimine tout
 * risque d'hallucination sur un prix ou une adresse.
 */
class FaqBotService
{
    private const CONFIDENCE_THRESHOLD = 0.6;

    private readonly ListingLocationFormatter $locationFormatter;

    public const INTENT_PRICE = 'price';

    public const INTENT_AVAILABILITY = 'availability';

    public const INTENT_ADDRESS = 'address';

    public const INTENT_OUT_OF_SCRIPT = 'out_of_script';

    public const INTENTS = [
        self::INTENT_PRICE,
        self::INTENT_AVAILABILITY,
        self::INTENT_ADDRESS,
        self::INTENT_OUT_OF_SCRIPT,
    ];

    public function __construct(
        private readonly AiProviderContract $ai,
        private readonly ConversationService $conversations,
        ?ListingLocationFormatter $locationFormatter = null,
    ) {
        $this->locationFormatter = $locationFormatter ?? app(ListingLocationFormatter::class);
    }

    public function respond(Message $incoming): void
    {
        // Garde-fou redondant avec le filtre de MessageObserver (qui évite
        // même de mettre ce job en file pour un message du bot) — défense
        // en profondeur contre toute boucle d'auto-réponse, y compris si
        // ce service est un jour appelé par un autre chemin que l'observer.
        if ($this->isBotMessage($incoming)) {
            return;
        }

        $conversation = $incoming->conversation()->with('listing')->first();

        if ($conversation === null || $conversation->needs_human_at !== null) {
            return;
        }

        $listing = $conversation->listing;

        if ($listing === null) {
            $this->handOffToHuman($conversation, $incoming);

            return;
        }

        $result = $this->classify((string) $incoming->content);

        if ($result === null
            || $result['confidence'] < self::CONFIDENCE_THRESHOLD
            || $result['intent'] === self::INTENT_OUT_OF_SCRIPT
        ) {
            $this->handOffToHuman($conversation, $incoming);

            return;
        }

        $this->sendBotMessage(
            $conversation,
            $this->templateFor($result['intent'], $listing),
            $result['intent'],
            $result['confidence'],
        );
    }

    /**
     * @return array{intent: string, confidence: float}|null null si le
     *                                                       fournisseur échoue ou renvoie une sortie non conforme — jamais une exception qui remonte, pour que respond() puisse alors transférer proprement à un humain plutôt que planter le job.
     */
    private function classify(string $text): ?array
    {
        $schema = [
            'type' => 'object',
            'properties' => [
                'intent' => ['type' => 'string', 'enum' => self::INTENTS],
                'confidence' => ['type' => 'number', 'minimum' => 0, 'maximum' => 1],
            ],
            'required' => ['intent', 'confidence'],
        ];

        $system = 'Tu classes une question posée dans la messagerie d\'une plateforme immobilière '
            .'camerounaise en une seule catégorie parmi : price (prix, loyer, coût, négociation du prix), '
            .'availability (disponibilité, dates, si le bien est encore libre), address (localisation, '
            .'quartier, comment s\'y rendre), out_of_script (toute autre question — plainte, négociation '
            .'des conditions, question ambiguë ou hors sujet). Réponds uniquement via l\'outil fourni.';

        try {
            $result = $this->ai->extractStructured($system, $text, $schema);
        } catch (\Throwable $e) {
            report($e);

            return null;
        }

        if (! isset($result['intent'], $result['confidence'])
            || ! in_array($result['intent'], self::INTENTS, true)
            || ! is_numeric($result['confidence'])
        ) {
            return null;
        }

        return ['intent' => (string) $result['intent'], 'confidence' => (float) $result['confidence']];
    }

    private function templateFor(string $intent, Listing $listing): string
    {
        return match ($intent) {
            self::INTENT_PRICE => sprintf(
                'Le loyer affiché pour cette annonce est de %s FCFA.',
                number_format((float) $listing->price, 0, ',', ' '),
            ),
            self::INTENT_AVAILABILITY => $listing->status === ListingStatus::Published
                ? 'Ce bien est actuellement disponible.'
                : "Ce bien n'est plus disponible pour le moment.",
            self::INTENT_ADDRESS => 'Localisation indicative : '.$this->locationFormatter->format(
                $listing->landmark,
                $listing->neighborhood,
                $listing->city,
            ).'.',
            default => "Je transmets votre question à l'autre participant.",
        };
    }

    private function sendBotMessage(Conversation $conversation, string $content, string $intent, float $confidence): void
    {
        $this->conversations->sendMessage($conversation, $this->botUser(), [
            'type' => Message::TYPE_TEXT,
            'content' => $content,
            'metadata' => ['source' => 'faq_bot', 'intent' => $intent, 'confidence' => $confidence],
        ]);
    }

    private function handOffToHuman(Conversation $conversation, Message $incoming): void
    {
        if ($conversation->needs_human_at !== null) {
            return;
        }

        $conversation->forceFill(['needs_human_at' => now()])->save();

        $recipient = $conversation->otherParticipant($incoming->sender);
        $recipient?->notify(new HumanHandoffNeededNotification($conversation));
    }

    private function isBotMessage(Message $message): bool
    {
        return data_get($message->metadata, 'source') === 'faq_bot';
    }

    private function botUser(): User
    {
        $userId = config('services.faq_bot.user_id');

        if (! $userId) {
            throw new \RuntimeException(
                "FAQ_BOT_USER_ID n'est pas configuré. Crée un compte utilisateur dédié au bot et "
                .'renseigne son id dans .env (voir résumé de session).',
            );
        }

        return User::findOrFail($userId);
    }
}
