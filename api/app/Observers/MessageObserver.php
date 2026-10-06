<?php

declare(strict_types=1);

namespace App\Observers;

use App\Jobs\RespondToFaqBotMessage;
use App\Models\Message;
use App\Notifications\NewMessageNotification;

/**
 * Étape 4, Lots 4B et 4C. Remplace le hook static::created() posé dans
 * Message.php au Lot 4A — un seul endroit pour tout ce qui doit se
 * produire à la création d'un message, cohérent avec BookingObserver.
 *
 * Deux filtres distincts, à ne pas confondre : shouldTriggerBot() ignore
 * les messages du bot (évite la boucle) ET les messages non-texte ;
 * notifyOtherParticipant() (Lot 4C) s'applique à TOUS les messages, y
 * compris les réponses du bot — celui qui attend une réponse doit être
 * notifié quel qu'en soit l'auteur.
 */
class MessageObserver
{
    public function created(Message $message): void
    {
        $message->conversation()->update(['last_message_at' => $message->created_at]);

        $this->notifyOtherParticipant($message);

        if ($this->shouldTriggerBot($message)) {
            RespondToFaqBotMessage::dispatch($message);
        }
    }

    private function notifyOtherParticipant(Message $message): void
    {
        $recipient = $message->conversation?->otherParticipant($message->sender);

        $recipient?->notify(new NewMessageNotification($message));
    }

    private function shouldTriggerBot(Message $message): bool
    {
        if ($message->type !== Message::TYPE_TEXT) {
            return false;
        }

        if (data_get($message->metadata, 'source') === 'faq_bot') {
            return false;
        }

        $conversation = $message->conversation;

        return $conversation !== null && $conversation->needs_human_at === null;
    }
}
