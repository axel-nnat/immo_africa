<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Models\Booking;
use App\Notifications\Channels\SmsChannel;
use Illuminate\Notifications\Notification;

final class BookingReviewReminderNotification extends Notification
{
    public function __construct(private readonly Booking $booking, private readonly int $daysSinceCompletion) {}

    public function via(object $notifiable): array
    {
        return [SmsChannel::class];
    }

    public function toSms(object $notifiable): string
    {
        return sprintf(
            'ImmoAfrica : partagez votre avis sur le séjour %s terminé il y a %d jours.',
            $this->booking->reference,
            $this->daysSinceCompletion,
        );
    }
}
