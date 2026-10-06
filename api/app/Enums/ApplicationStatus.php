<?php

namespace App\Enums;

/**
 * Étape 5, Lot 5A — Tome II §3.4.
 *
 * String-backed pour correspondre exactement aux valeurs déjà stockées dans
 * la colonne `applications.status` (restée en varchar libre depuis
 * l'Étape 0 — Décision 0028). Les transitions autorisées vivent dans
 * ApplicationStateMachine, pas ici : cet enum ne fait que nommer les états.
 */
enum ApplicationStatus: string
{
    case Draft = 'draft';
    case Submitted = 'submitted';
    case UnderReview = 'under_review';
    case ForwardedToOwner = 'forwarded_to_owner';
    case Accepted = 'accepted';
    case Rejected = 'rejected';
    case Withdrawn = 'withdrawn';
    case LeaseSigned = 'lease_signed';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Brouillon',
            self::Submitted => 'Soumise',
            self::UnderReview => 'En vérification interne',
            self::ForwardedToOwner => 'Transmise au propriétaire',
            self::Accepted => 'Acceptée',
            self::Rejected => 'Refusée',
            self::Withdrawn => 'Retirée',
            self::LeaseSigned => 'Bail signé',
        };
    }

    /** États dans lesquels le candidat peut encore retirer sa candidature. */
    public function isWithdrawable(): bool
    {
        return in_array($this, [self::Draft, self::Submitted, self::UnderReview, self::ForwardedToOwner], true);
    }

    /** États "finaux" — plus aucune transition sortante autorisée. */
    public function isFinal(): bool
    {
        return in_array($this, [self::Rejected, self::Withdrawn, self::LeaseSigned], true);
    }
}
