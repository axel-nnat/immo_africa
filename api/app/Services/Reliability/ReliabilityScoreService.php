<?php

namespace App\Services\Reliability;

use App\Models\User;

/**
 * Score de fiabilité (Tome II, 1.5) : "un cumul de faits vérifiés", jamais
 * un jugement moral. Barème exact :
 *   - CNI vérifiée              +30
 *   - Téléphone confirmé        +20
 *   - Email confirmé            +10
 *   - Historique sans litige    +20 (aucun signalement en six mois)
 *   - Avis positifs             +1 par avis, si moyenne ≥ 4/5
 *   - Titre foncier joint       +20 (propriétaires uniquement)
 */
class ReliabilityScoreService
{
    private const CNI_VERIFIED_POINTS = 30;

    private const PHONE_CONFIRMED_POINTS = 20;

    private const EMAIL_CONFIRMED_POINTS = 10;

    private const NO_DISPUTE_HISTORY_POINTS = 20;

    private const LAND_TITLE_POINTS = 20;

    private const POSITIVE_REVIEW_THRESHOLD = 4.0;

    public function calculate(User $user): int
    {
        return array_sum($this->breakdown($user));
    }

    /**
     * Détail par critère plutôt qu'un seul entier opaque — cohérent avec
     * l'esprit du 1.5 ("un cumul de faits vérifiés"), et directement
     * réutilisable pour un futur affichage du "pourquoi ce score" côté
     * interface.
     *
     * @return array<string, int>
     */
    public function breakdown(User $user): array
    {
        return [
            'cni_verified' => $user->cni_verified_at !== null ? self::CNI_VERIFIED_POINTS : 0,
            'phone_confirmed' => $user->phone_verified_at !== null ? self::PHONE_CONFIRMED_POINTS : 0,
            'email_confirmed' => $user->email_verified_at !== null ? self::EMAIL_CONFIRMED_POINTS : 0,
            'no_dispute_history' => $this->noDisputeHistoryPoints($user),
            'positive_reviews' => $this->positiveReviewsPoints($user),
            'land_title_attached' => $this->landTitlePoints($user),
        ];
    }

    /**
     * "Aucun signalement en six mois" (1.5) — vrai si aucun litige n'a
     * jamais été enregistré, ou si le dernier remonte à plus de 6 mois.
     */
    private function noDisputeHistoryPoints(User $user): int
    {
        if ($user->last_dispute_at === null) {
            return self::NO_DISPUTE_HISTORY_POINTS;
        }

        return $user->last_dispute_at->lt(now()->subMonths(6))
            ? self::NO_DISPUTE_HISTORY_POINTS
            : 0;
    }

    /**
     * "+1 par avis, note moyenne égale ou supérieure à 4/5" (1.5) : la
     * condition porte sur la MOYENNE, mais le nombre de points est le
     * NOMBRE d'avis (pas un forfait) — aucun point si la moyenne est
     * insuffisante, même avec de nombreux avis.
     */
    private function positiveReviewsPoints(User $user): int
    {
        $reviews = $user->reviewsReceived();
        $count = $reviews->count();

        if ($count === 0) {
            return 0;
        }

        $average = (float) $reviews->avg('rating');

        return $average >= self::POSITIVE_REVIEW_THRESHOLD ? $count : 0;
    }

    /**
     * "Réservé aux propriétaires" (1.5) — un titre foncier vérifié sur un
     * compte non-propriétaire (cas anormal) ne rapporte rien.
     */
    private function landTitlePoints(User $user): int
    {
        if ($user->role !== 'owner') {
            return 0;
        }

        return $user->land_title_verified_at !== null ? self::LAND_TITLE_POINTS : 0;
    }

    /**
     * Rafraîchit et persiste le score dans la colonne de cache
     * `users.reliability_score` (Tome II 1.5 — le calcul source de vérité
     * reste toujours ce service, cette colonne n'est qu'un cache pour
     * éviter de recalculer à chaque lecture).
     */
    public function refreshAndPersist(User $user): int
    {
        $score = $this->calculate($user);
        $user->forceFill(['reliability_score' => $score])->save();

        return $score;
    }
}
