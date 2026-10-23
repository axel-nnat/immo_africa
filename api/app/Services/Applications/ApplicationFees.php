<?php

namespace App\Services\Applications;

/**
 * Tome II §7.3 — frais de dossier : 2 000 FCFA au total, 50/50 entre le
 * propriétaire et le candidat. (Un audit externe du dépôt daté du
 * 2026-09-25 proposait 300 FCFA pour le Lot 5A — chiffre introuvable dans
 * la source, corrigé ici. Le test ApplicationCreationGuardsTest verrouille
 * cette valeur pour éviter une régression.)
 *
 * Modèle d'état seulement pour le Lot 5A (`applications.dossier_fee_settled_at`) —
 * le prélèvement réel arrive à l'Étape 6 avec l'intégration CinetPay.
 */
final class ApplicationFees
{
    public const DOSSIER_FEE_TOTAL_FCFA = 2000;

    public const DOSSIER_FEE_SPLIT_RATIO = 0.5; // 50 / 50
}
