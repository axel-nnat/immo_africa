<?php

namespace App\Policies;

use App\Models\SavedSearch;
use App\Models\User;

/**
 * Étape 3, Lot 3B (Tome III 1.3 : "jusqu'à 5 alertes sauvegardées par
 * utilisateur"). Le quota ne compte que les alertes ACTIVES
 * (docs/decisions/0022) — mettre une alerte en pause (is_active=false)
 * libère son emplacement sans la supprimer, symétrique du quota
 * d'annonces gratuites de l'Étape 1 (ListingStatus::countsTowardFreeQuota,
 * docs/decisions/0013) qui ignore de la même façon les annonces
 * rejetées/archivées.
 */
class SavedSearchPolicy
{
    private const MAX_ACTIVE_SAVED_SEARCHES = 5;

    public function create(User $user): bool
    {
        return $user->savedSearches()->active()->count() < self::MAX_ACTIVE_SAVED_SEARCHES;
    }

    public function view(User $user, SavedSearch $savedSearch): bool
    {
        return $user->id === $savedSearch->user_id;
    }

    public function update(User $user, SavedSearch $savedSearch): bool
    {
        return $user->id === $savedSearch->user_id;
    }

    public function delete(User $user, SavedSearch $savedSearch): bool
    {
        return $user->id === $savedSearch->user_id;
    }
}
