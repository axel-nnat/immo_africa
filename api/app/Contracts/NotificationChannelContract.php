<?php

declare(strict_types=1);

namespace App\Contracts;

use Illuminate\Notifications\Notification;

/**
 * Étape 4, Lot 4C (Tome III 1.4, point 3).
 *
 * Signature volontairement identique à ce que Laravel attend nativement
 * d'un canal de notification personnalisé (send($notifiable, $notification)).
 * Ce n'est pas un système parallèle : PushChannel et WhatsAppChannel restent
 * de vrais canaux Laravel, utilisables via via() sur n'importe quelle
 * Notification, exactement comme le canal SMS existant depuis l'Étape 1.
 * L'interface documente et type le contrat commun — elle ne change rien
 * au fonctionnement de Laravel, qui résout un canal par duck-typing.
 */
interface NotificationChannelContract
{
    public function send(mixed $notifiable, Notification $notification): void;
}
