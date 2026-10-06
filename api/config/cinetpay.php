<?php

/*
 * Configuration CinetPay (API « checkout » documentée sur docs.cinetpay.com).
 * Aucune valeur secrète ici : tout passe par .env (Section C.1).
 */
return [
    'api_key' => env('CINETPAY_API_KEY'),
    'site_id' => env('CINETPAY_SITE_ID'),
    // Clé secrète utilisée pour vérifier l'en-tête x-token des notifications.
    'secret_key' => env('CINETPAY_SECRET_KEY'),

    'base_url' => env('CINETPAY_BASE_URL', 'https://api-checkout.cinetpay.com/v2'),
    'notify_url' => env('CINETPAY_NOTIFY_URL'),
    'return_url' => env('CINETPAY_RETURN_URL'),

    // Le franc CFA du Cameroun est le XAF (le XOF concerne l'Afrique de l'Ouest).
    'currency' => env('CINETPAY_CURRENCY', 'XAF'),
    'channels' => env('CINETPAY_CHANNELS', 'MOBILE_MONEY'),
    'language' => 'fr',

    // La doc CinetPay impose un montant multiple de 5.
    'amount_multiple' => (int) env('CINETPAY_AMOUNT_MULTIPLE', 5),
    'timeout' => (int) env('CINETPAY_TIMEOUT', 15),

    /*
     * Ordre des champs concaténés pour recalculer le token HMAC-SHA256.
     * Paramétrable ici : si le bac à sable CinetPay révèle un ordre différent,
     * on corrige cette liste sans toucher au code.
     */
    'signature_fields' => [
        'cpm_site_id',
        'cpm_trans_id',
        'cpm_trans_date',
        'cpm_amount',
        'cpm_currency',
        'signature',
        'payment_method',
        'cel_phone_num',
        'cpm_phone_prefixe',
        'cpm_language',
        'cpm_version',
        'cpm_payment_config',
        'cpm_page_action',
        'cpm_custom',
        'cpm_designation',
        'cpm_error_message',
    ],

    'retry' => [
        'max_attempts' => 5,
        // Délai (minutes) avant la relance n°1, n°2, ... d'une initiation échouée côté passerelle.
        'backoff_minutes' => [2, 10, 30, 120, 720],
        // Un paiement « pending » est re-vérifié auprès de CinetPay après ce délai sans notification.
        'poll_after_minutes' => 5,
        // Un paiement resté « pending » au-delà est marqué « expired ».
        'expire_after_minutes' => 60,
    ],
];
