<?php

namespace App\Notifications;

use App\Notifications\Channels\SmsChannel;
use App\Notifications\Contracts\CriticalNotification;
use App\Notifications\Contracts\SmsDuplicateExempt;
use Illuminate\Notifications\Notification;

/**
 * Envoyée via Notification::route('sms', $phone)->notify(...) — pas via
 * $user->notify(...), puisqu'au moment de l'envoi (demande d'OTP) le compte
 * peut ne pas encore exister (Tome II 1.3, étapes 1-2, avant la création
 * du compte à l'étape 3).
 */
class OtpCodeNotification extends Notification implements CriticalNotification, SmsDuplicateExempt
{
    public function __construct(
        private readonly string $code,
        private readonly int $ttlMinutes,
    ) {}

    /**
     * @return array<int, class-string>
     */
    public function via(mixed $notifiable): array
    {
        return [SmsChannel::class];
    }

    public function toSms(mixed $notifiable): string
    {
        return "Votre code ImmoAfrica : {$this->code}. Valable {$this->ttlMinutes} minutes.";
    }
}
