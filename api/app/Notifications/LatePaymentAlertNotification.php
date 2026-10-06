<?php

namespace App\Notifications;

use App\Models\RentPayment;
use App\Notifications\Channels\SmsChannel;
use App\Notifications\Contracts\CriticalNotification;
use App\Services\Notifications\SmsSegmentCounter;
use Illuminate\Notifications\Notification;

/**
 * Tome II §3.6 : "un retard de plus de cinq jours déclenche une alerte
 * simultanée au propriétaire et au garant."
 *
 * Le garant n'a pas de compte User (juste un nom/téléphone en JSON sur
 * `applications.guarantor_info`) : il est notifié via
 * Notification::route(SmsChannel::class, $telephone)->notify(...) —
 * pattern standard Laravel pour un destinataire "à la volée". À
 * confirmer que SmsChannel supporte bien le routage à la volée (lit
 * $notifiable->routeNotificationFor(...) plutôt que $notifiable->phone
 * en dur) — voir MANIFEST.md.
 */
class LatePaymentAlertNotification extends Notification implements CriticalNotification
{
    public function __construct(private readonly RentPayment $rentPayment) {}

    public function via(object $notifiable): array
    {
        return NotificationChannelResolver::resolve($this, [SmsChannel::class]);
    }

    public function toSms(object $notifiable): string
    {
        $lease = $this->rentPayment->lease;

        $message = sprintf(
            'ImmoAfrica : le loyer de %s (mois %d, %s FCFA) accuse plus de 5 jours de retard.',
            $lease->listing->title ?? 'ce logement',
            $this->rentPayment->month_number,
            number_format($this->rentPayment->rent_amount, 0, ',', ' ')
        );

        return app(SmsSegmentCounter::class)->truncateToSingleSegment($message);
    }
}
