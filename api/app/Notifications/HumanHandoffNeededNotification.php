<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Models\Conversation;
use App\Notifications\Channels\SmsChannel;
use App\Notifications\Channels\PushChannel;
use App\Notifications\Channels\WhatsAppChannel;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

/**
 * Étape 4, Lot 4C. Ferme le renvoi laissé explicitement au Lot 4B :
 * FaqBotService::handOffToHuman() envoie maintenant réellement cette
 * notification (voir le patch appliqué à ce fichier dans ce lot).
 *
 * Les trois canaux sont utilisés ici (contrairement à
 * NewMessageNotification, qui reste SMS+Push) : un transfert vers un
 * humain est plus rare et plus important qu'un message ordinaire — le
 * canal WhatsApp mock a plus de sens démontré ici que sur chaque message.
 */
class HumanHandoffNeededNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(private readonly Conversation $conversation)
    {
    }

    public function via(mixed $notifiable): array
    {
        return [SmsChannel::class, PushChannel::class, WhatsAppChannel::class];
    }

    public function toSms(mixed $notifiable): string
    {
        return 'ImmoAfrica — une question nécessite votre réponse dans une conversation.';
    }

    /**
     * @return array{title: string, body: string, data: array<string, string>}
     */
    public function toPush(mixed $notifiable): array
    {
        return [
            'title' => 'Réponse nécessaire',
            'body' => "Le bot ImmoAfrica ne peut pas répondre à cette question — votre réponse est attendue.",
            'data' => ['conversation_id' => (string) $this->conversation->id],
        ];
    }

    public function toWhatsApp(mixed $notifiable): string
    {
        return 'ImmoAfrica — une question dans votre messagerie nécessite une réponse humaine.';
    }
}
