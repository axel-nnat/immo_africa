<?php

/*
 * Commission liée aux transactions générées par un agent certifié (Tome II 4.4 : « 3 à 5 % »).
 * Les bornes viennent du Tome II ; le taux par défaut (4 %) et le bénéficiaire sont des PROPOSITIONS (décision 0032).
 * Ce fichier remplace celui du Lot 6C-1 : il ajoute uniquement la clé `beneficiary`.
 */
return [
    'min_percent' => (float) env('COMMISSION_MIN_PERCENT', 3),
    'max_percent' => (float) env('COMMISSION_MAX_PERCENT', 5),
    'default_percent' => (float) env('COMMISSION_DEFAULT_PERCENT', 4),

    // La commission est arrondie au multiple le plus proche de cette valeur (montants payables via mobile money).
    'amount_multiple' => (int) env('CINETPAY_AMOUNT_MULTIPLE', 5),

    // Qui reçoit la commission : « agent » (lecture A : due à l'agent) ou « platform » (lecture B : revenu ImmoAfrica).
    // Valeur FIGÉE sur chaque écriture au moment de sa création : changer ce réglage n'altère pas l'historique.
    'beneficiary' => env('COMMISSION_BENEFICIARY', 'agent'),
];
