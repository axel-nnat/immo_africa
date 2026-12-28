<?php

/*
 * Règles métier des paiements (fractionné, pénalités, frais).
 * ATTENTION : les valeurs par défaut ci-dessous sont des PROPOSITIONS d'ingénierie.
 * Les Tomes fixent le principe (2 à 3 versements, pénalité « configurable ») mais pas les chiffres :
 * à valider par le fondateur avant la bêta (décision 0031).
 */
return [
    // Démo en ligne (APP_ENV=staging) : paiements simulés, sans argent réel (décision 0042). Sans effet en production.
    'simulated_on_staging' => (bool) env('PAYMENTS_SIMULATED_ON_STAGING', false),

    'installments' => [
        // Tome III 1.6 : loyer réglable en deux ou trois versements.
        'max_count' => (int) env('PAYMENTS_INSTALLMENTS_MAX', 3),
        // Jours entre deux échéances successives.
        'interval_days' => (int) env('PAYMENTS_INSTALLMENT_INTERVAL_DAYS', 10),
        // Retard toléré avant application de la pénalité.
        'grace_days' => (int) env('PAYMENTS_LATE_GRACE_DAYS', 3),
        // Pénalité unique (non cumulative) en % du versement en retard. 0 = aucune pénalité.
        // DÉCISION 0035 (P5) : en PRODUCTION, laisser à 0 tant que la clause n'a pas été relue par un juriste
        // camerounais/OHADA et inscrite dans le bail. La valeur 2 ci-dessous sert au développement et aux tests.
        'late_penalty_percent' => (float) env('PAYMENTS_LATE_PENALTY_PERCENT', env('APP_ENV') === 'production' ? 0 : 2),

        // DÉCISION 0035 (P1) : seuls ces paiements peuvent être réglés en plusieurs versements (Tome III 1.6 : « loyer »).
        // La caution, les frais et les réservations se règlent en UNE fois. Pour revenir sur la règle : modifier cette liste
        // (et consigner le changement dans une nouvelle décision qui remplace la 0035).
        'fractionable_purposes' => ['first_rent', 'monthly_rent'],
    ],

    // Tous les montants doivent rester des multiples de cette valeur (contrainte CinetPay).
    'amount_multiple' => (int) env('CINETPAY_AMOUNT_MULTIPLE', 5),
];
