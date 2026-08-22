<?php

namespace App\Policies;

use App\Models\Listing;
use App\Models\User;

/**
 * Tome II, tableau 1.2. Seule la publication d'annonce est concrètement
 * actionnable et testable à l'Étape 1 (le reste du tableau — recherche,
 * réservation, portefeuille agent, modération... — dépend de
 * fonctionnalités construites aux étapes suivantes et sera porté par leurs
 * propres Policies le moment venu, ex. ApplicationPolicy à l'Étape 5).
 *
 * create() couvre donc les 4 rôles d'un coup sur cette seule action :
 *   - Demandeur  : refusé  ("ne peut pas publier d'annonce", 1.2)
 *   - Propriétaire : autorisé sous 2 annonces gratuites (1.2)
 *   - Agent      : autorisé seulement si badge de certification (1.2, 4.2)
 *   - Administrateur : refusé ("accès strictement interne", 1.2)
 *
 * Hypothèse (à ajuster à l'Étape 2 si besoin) : le plafond de 2 annonces
 * gratuites compte TOUTES les annonces du propriétaire, sans filtrer par
 * statut — le schéma complet de `listings` (statuts, cycle de vie) n'est
 * pas encore entre mes mains à cette étape ; seule la colonne `owner_id`
 * est confirmée (relation User::listings()).
 */
class ListingPolicy
{
    private const FREE_TIER_LISTING_LIMIT = 2;

    public function create(User $user): bool
    {
        return match ($user->role) {
            'owner' => $this->ownerCanCreate($user),
            'agent' => $this->agentCanCreate($user),
            default => false,
        };
    }

    private function ownerCanCreate(User $user): bool
    {
        return Listing::where('owner_id', $user->id)->count() < self::FREE_TIER_LISTING_LIMIT;
    }

    private function agentCanCreate(User $user): bool
    {
        return $user->agent_certification_status === 'certified';
    }
}
