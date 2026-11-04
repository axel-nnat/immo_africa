<?php

return [
    'dispute_escalation_hours' => (int) env('DISPUTE_ESCALATION_HOURS', 72),
    'conversation_retention_months' => (int) env('CONVERSATION_RETENTION_MONTHS', 12),

    // Proposition à valider juridiquement avant l'utilisation de vraies CNI.
    'cni_retention_months' => (int) env('CNI_RETENTION_MONTHS', 60),

    /*
    |--------------------------------------------------------------------------
    | Vérification par téléphone (Tome II 1.3, 1.4 niveau 1 ; Tome III 6.1)
    |--------------------------------------------------------------------------
    | "code de vérification par SMS, valable cinq minutes, trois tentatives
    | maximums" (Tome II 1.3) — "expiration des codes après cinq minutes,
    | blocage après trois échecs" (Tome III 6.1).
    |
    | cache_store est volontairement dédié (OTP_CACHE_STORE), distinct du
    | CACHE_STORE général de l'application : l'app peut tourner sur un cache
    | par défaut différent sans que cela affecte le stockage des OTP, et un
    | environnement de test peut basculer sur `array` sans toucher au reste
    | de la config cache (voir docs/decisions/0008).
    */
    'otp' => [
        'ttl_minutes' => (int) env('OTP_TTL_MINUTES', 5),
        'max_attempts' => (int) env('OTP_MAX_ATTEMPTS', 3),
        'cache_store' => env('OTP_CACHE_STORE', 'redis'),
        'code_length' => 6,
    ],

    /*
    |--------------------------------------------------------------------------
    | Fournisseurs mockés — point d'extension explicite
    |--------------------------------------------------------------------------
    | Chaque driver correspond à un binding dans
    | AppServiceProvider::register(). Passer de "mock" à un vrai fournisseur
    | (SMS, OCR, antivirus) se fait en ajoutant une classe implémentant
    | l'interface correspondante et en changeant le binding — jamais en
    | modifiant les services qui les consomment.
    */
    'sms' => [
        'driver' => env('SMS_DRIVER', 'mock'),
    ],

    'ocr' => [
        'driver' => env('OCR_DRIVER', 'mock'),
    ],

    'antivirus' => [
        'driver' => env('ANTIVIRUS_DRIVER', 'mock'),
    ],

];
