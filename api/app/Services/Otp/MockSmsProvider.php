<?php

namespace App\Services\Otp;

use Illuminate\Support\Facades\Log;

/**
 * Driver mock (Tome II 1.3 : "utilise Laravel Notifications pour l'envoi
 * SMS, avec un driver mock en dev"). N'envoie rien réellement — journalise
 * pour retrouver le code en environnement de développement.
 *
 * Point d'extension : brancher un vrai fournisseur (ex. Twilio, une
 * passerelle SMS locale) en créant une classe implémentant
 * SmsProviderContract, puis en changeant le binding dans
 * AppServiceProvider::register() (piloté par SMS_DRIVER en .env).
 *
 * Scope volontairement étroit à l'Étape 1 (juste l'envoi de l'OTP) —
 * l'Étape 4 généralisera en interface commune "NotificationChannel"
 * couvrant SMS + push + WhatsApp (Tome III 1.4, 1.6).
 */
class MockSmsProvider implements SmsProviderContract
{
    public function send(string $phoneNumber, string $message): void
    {
        Log::info("[SMS MOCK] À {$phoneNumber} : {$message}");
    }
}
