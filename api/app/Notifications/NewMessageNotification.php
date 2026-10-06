<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Models\Message;
use App\Notifications\Channels\SmsChannel;
use App\Notifications\Channels\PushChannel;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;

/**
 * Étape 4, Lot 4C. Déclenchée pour CHAQUE message (y compris les réponses
 * du bot — celui qui attend une réponse doit être notifié quel qu'en soit
 * l'auteur), contrairement au filtre du bot lui-même qui, lui, ignore les
 * messages du bot pour éviter une boucle. Ce sont deux filtres différents
 * pour deux besoins différents — voir MessageObserver.
 *
 * ASSOMPTION à vérifier : le canal SMS existant (Étape 1/3) est référencé
 * ici par l'alias 'sms', en supposant qu'un Notification::extend('sms',
 * ...) a déjà été enregistré quelque part. Si le canal SMS existant est
 * plutôt réservé par son nom de classe complet, un seul ajustement dans
 * via() ci-dessous (et dans HumanHandoffNeededNotification).
 */
class NewMessageNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(private readonly Message $message)
    {
    }

    public function via(mixed $notifiable): array
    {
        return [SmsChannel::class, PushChannel::class];
    }

    public function toSms(mixed $notifiable): string
    {
        return 'ImmoAfrica — nouveau message : '.$this->bodyText();
    }

    /**
     * @return array{title: string, body: string, data: array<string, string>}
     */
    public function toPush(mixed $notifiable): array
    {
        return [
            'title' => 'Nouveau message',
            'body' => $this->bodyText(),
            'data' => ['conversation_id' => (string) $this->message->conversation_id],
        ];
    }

    private function bodyText(): string
    {
        return match ($this->message->type) {
            Message::TYPE_TEXT => Str::limit((string) $this->message->content, 100),
            Message::TYPE_PHOTO => 'Vous avez reçu une photo.',
            Message::TYPE_LISTING_SHARE => 'Une annonce vous a été partagée.',
            Message::TYPE_VISIT_REQUEST => 'Une demande de visite a été envoyée.',
            default => 'Vous avez reçu un nouveau message.',
        };
    }
}
