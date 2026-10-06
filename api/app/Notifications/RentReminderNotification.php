<?php

namespace App\Notifications;

use App\Models\RentPayment;
use App\Notifications\Channels\SmsChannel;
use App\Notifications\Contracts\CriticalNotification;
use App\Services\Notifications\SmsSegmentCounter;
use Illuminate\Notifications\Notification;

/**
 * Tome II §3.6 : "rappel SMS trois jours avant l'échéance."
 *
 * Canal référencé par FQCN (SmsChannel::class), pas par alias string —
 * leçon de l'Étape 4 (voir conventions-and-learnings.md).
 *
 * NOTE : suppose que SmsChannel appelle $notification->toSms($notifiable).
 * Si le nom réel diffère (ex. toArray()), un seul renommage suffit ici.
 */
class RentReminderNotification extends Notification implements CriticalNotification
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
            'ImmoAfrica : votre loyer de %s FCFA (%s) est dû le %s, dans 3 jours.',
            number_format($this->rentPayment->rent_amount, 0, ',', ' '),
            $lease->listing->title ?? 'votre logement',
            $this->rentPayment->due_date->translatedFormat('d F Y')
        );

        return app(SmsSegmentCounter::class)->truncateToSingleSegment($message);
    }
}
