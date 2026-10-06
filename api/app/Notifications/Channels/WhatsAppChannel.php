<?php

declare(strict_types=1);

namespace App\Notifications\Channels;

use App\Contracts\NotificationChannelContract;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Log;

/**
 * Étape 4, Lot 4C. Mock volontaire — l'API WhatsApp Business exige une
 * vérification d'entreprise Meta que le projet n'a pas encore, même
 * logique que les mocks OCR/antivirus de l'Étape 1 : journalise pour
 * rester observable et testable, avec un point d'extension clair
 * (sendViaWhatsAppBusinessApi()) pour un vrai fournisseur plus tard.
 *
 * Requiert que la Notification expose toWhatsApp($notifiable) retournant
 * une chaîne, ou null (aucun envoi).
 */
class WhatsAppChannel implements NotificationChannelContract
{
    public function send(mixed $notifiable, Notification $notification): void
    {
        if (! method_exists($notification, 'toWhatsApp')) {
            return;
        }

        $message = $notification->toWhatsApp($notifiable);

        if ($message === null) {
            return;
        }

        Log::info('whatsapp (mock)', [
            'to' => $notifiable->phone ?? null,
            'message' => $message,
        ]);
    }
}
