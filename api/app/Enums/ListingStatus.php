<?php

namespace App\Enums;

/**
 * Statut du cycle de vie d'une annonce. Reflète l'enum MySQL `status` sur
 * `listings` (migration Étape 0, 5 valeurs — `archived` en plus des 4
 * mentionnées dans les prompts sources).
 *
 * Cycle : Draft -> PendingModeration -> (Published | Rejected) -> Archived.
 * Rejected peut repartir vers PendingModeration via un nouveau submit()
 * après correction.
 */
enum ListingStatus: string
{
    case Draft = 'draft';
    case PendingModeration = 'pending_moderation';
    case Published = 'published';
    case Rejected = 'rejected';
    case Archived = 'archived';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Brouillon',
            self::PendingModeration => 'En modération',
            self::Published => 'Publiée',
            self::Rejected => 'Rejetée',
            self::Archived => 'Archivée',
        };
    }

    /**
     * Statuts comptant comme "annonce active" pour le quota gratuit du
     * Propriétaire (docs/decisions/0013). Une annonce rejetée ou archivée
     * ne doit pas consommer indéfiniment un des 2 emplacements gratuits.
     *
     * @return list<self>
     */
    public static function countsTowardFreeQuota(): array
    {
        return [self::Draft, self::PendingModeration, self::Published];
    }
}
