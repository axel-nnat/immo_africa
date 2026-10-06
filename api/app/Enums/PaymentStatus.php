<?php

namespace App\Enums;

/**
 * Cycle de vie d'un paiement. Toujours comparer contre PaymentStatus::Case,
 * jamais contre une string brute (leçon de l'Étape 5).
 */
enum PaymentStatus: string
{
    case Pending = 'pending';
    case Succeeded = 'succeeded';
    case Failed = 'failed';
    case Expired = 'expired';
    // Argent reçu mais situation anormale (montant différent, paiement tardif) : revue manuelle.
    case NeedsReview = 'needs_review';

    /** @return list<PaymentStatus> */
    public function allowedNext(): array
    {
        return match ($this) {
            self::Pending => [self::Succeeded, self::Failed, self::Expired, self::NeedsReview],
            self::Failed => [self::Pending, self::NeedsReview],
            self::Expired => [self::NeedsReview],
            self::NeedsReview => [self::Succeeded, self::Failed],
            self::Succeeded => [],
        };
    }

    public function canTransitionTo(self $next): bool
    {
        return in_array($next, $this->allowedNext(), true);
    }

    /** Tolère une colonne castée en enum ou restée en string. */
    public static function fromValue(mixed $raw): ?self
    {
        if ($raw instanceof self) {
            return $raw;
        }

        return is_string($raw) ? self::tryFrom($raw) : null;
    }
}
