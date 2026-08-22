<?php

namespace App\Enums;

/**
 * Cycle de vie de la vérification CNI (Tome II 1.3, étape 6). Colonne créée
 * à cette étape (migration 2026_08_18_000002) — aucun code existant n'en
 * dépend, donc un cast enum natif ne risque de casser aucune comparaison
 * ailleurs (contrairement à `role`, laissé en chaîne brute par prudence).
 */
enum CniReviewStatus: string
{
    case NotSubmitted = 'not_submitted';
    case Verified = 'verified';
    case PendingManualReview = 'pending_manual_review';
    case Rejected = 'rejected';
}
