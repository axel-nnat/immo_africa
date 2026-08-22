<?php

namespace App\Notifications\Channels;

use App\Services\Otp\SmsProviderContract;
use Illuminate\Notifications\Notification;

/**
 * Canal Laravel Notifications personnalisé pour le SMS. Résolu par le
 * conteneur (constructeur injecté), donc le driver réellement utilisé suit
 * le binding SmsProviderContract défini dans AppServiceProvider — aucune
 * classe consommatrice n'a besoin de connaître le driver concret.
 */
class SmsChannel
{
    public function __construct(
        private readonly SmsProviderContract $smsProvider,
    ) {}

    public function send(mixed $notifiable, Notification $notification): void
    {
        if (! method_exists($notification, 'toSms')) {
            return;
        }

        $phoneNumber = $notifiable->routeNotificationFor('sms', $notification);

        if (! $phoneNumber) {
            return;
        }

        $this->smsProvider->send($phoneNumber, $notification->toSms($notifiable));
    }
}
