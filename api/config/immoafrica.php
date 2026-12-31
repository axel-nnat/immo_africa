<?php

return [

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

    /*
    |--------------------------------------------------------------------------
    | Phase de lancement
    |--------------------------------------------------------------------------
    | L'équipe (rôle admin) publie elle-même les biens qu'on lui confie, et les
    | visiteurs la contactent sans compte. À passer à false pour revenir à la
    | règle « administrateur : accès strictement interne » (Tome II 1.2).
    */
    'launch_mode' => (bool) env('IMMOAFRICA_LAUNCH_MODE', true),

    // Clé partagée avec le relais Cloudflare (deploy/cloudflare), qui transmet
    // l'adresse IP réelle du visiteur. Vide : l'en-tête du relais est ignoré.
    'relay_key' => env('PROXY_KEY', ''),

    // Coordonnées par défaut, tant que l'équipe ne les a pas changées dans
    // l'administration (page Réglages).
    'admin_phone' => env('ADMIN_PHONE'),
    'contact_whatsapp' => env('CONTACT_WHATSAPP', env('ADMIN_PHONE')),

];
