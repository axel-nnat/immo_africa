<?php

namespace App\Services\Otp;

use App\Notifications\OtpCodeNotification;
use Illuminate\Contracts\Cache\Repository as CacheRepository;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Notification;

/**
 * Tome II 1.3 : "code de vérification par SMS, valable cinq minutes, trois
 * tentatives maximums". Tome III 6.1 : "expiration des codes après cinq
 * minutes, blocage après trois échecs".
 *
 * Stockage en Cache (Memurai/Redis en local, voir docs/decisions/0005 et
 * 0008), pas de table dédiée : le TTL est natif, et le compteur de
 * tentatives vit dans une entrée séparée avec la même durée de vie que le
 * code. Store dédié (immoafrica.otp.cache_store, clé OTP_CACHE_STORE),
 * distinct du cache général de l'application — voir config/immoafrica.php.
 */
class OtpService
{
    protected function store(): CacheRepository
    {
        return Cache::store(config('immoafrica.otp.cache_store'));
    }

    protected function codeKey(string $phone): string
    {
        return "otp:code:{$phone}";
    }

    protected function attemptsKey(string $phone): string
    {
        return "otp:attempts:{$phone}";
    }

    public function generateAndSend(string $phone): void
    {
        // Bornes explicites pour un code à `immoafrica.otp.code_length`
        // chiffres (6, cf. config/immoafrica.php) : 100000-999999.
        $code = (string) random_int(100000, 999999);
        $ttlMinutes = (int) config('immoafrica.otp.ttl_minutes');

        $this->store()->put($this->codeKey($phone), $code, now()->addMinutes($ttlMinutes));
        // Un nouvel envoi repart sur un compteur de tentatives à zéro.
        $this->store()->forget($this->attemptsKey($phone));

        Notification::route('sms', $phone)->notify(new OtpCodeNotification($code, $ttlMinutes));
    }

    /**
     * Incrémente le compteur de tentatives à chaque appel, quel que soit le
     * résultat, et invalide le code une fois le nombre maximal de tentatives
     * atteint (Tome II 1.3) — même un code correct présenté après le
     * blocage est refusé : il faut redemander un OTP.
     */
    public function verify(string $phone, string $code): bool
    {
        $maxAttempts = (int) config('immoafrica.otp.max_attempts');
        $ttlMinutes = (int) config('immoafrica.otp.ttl_minutes');
        $attempts = (int) $this->store()->get($this->attemptsKey($phone), 0);

        if ($attempts >= $maxAttempts) {
            return false;
        }

        $storedCode = $this->store()->get($this->codeKey($phone));

        if ($storedCode === null) {
            return false; // jamais demandé, ou expiré
        }

        if (! hash_equals((string) $storedCode, $code)) {
            $attempts++;
            $this->store()->put($this->attemptsKey($phone), $attempts, now()->addMinutes($ttlMinutes));

            if ($attempts >= $maxAttempts) {
                $this->store()->forget($this->codeKey($phone));
            }

            return false;
        }

        $this->store()->forget($this->codeKey($phone));
        $this->store()->forget($this->attemptsKey($phone));

        return true;
    }
}
