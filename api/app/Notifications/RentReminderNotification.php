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

        $dueDate = $this->rentPayment->due_date;
        $message = sprintf(
            match (true) {
                $dueDate->equalTo(today()->addDays(3)) => 'ImmoAfrica : votre loyer de %s FCFA (%s) est dû le %s, dans 3 jours.',
                $dueDate->lt(today()) => 'ImmoAfrica : votre loyer de %s FCFA (%s), dû le %s, est en retard.',
                default => 'ImmoAfrica : votre loyer de %s FCFA (%s) est dû le %s.',
            },
            number_format($this->rentPayment->rent_amount + (int) $this->rentPayment->charges_amount, 0, ',', ' '),
            $lease->listing->title ?? 'votre logement',
            $dueDate->translatedFormat('d F Y')
        );

        return app(SmsSegmentCounter::class)->truncateToSingleSegment($message);
    }
}
