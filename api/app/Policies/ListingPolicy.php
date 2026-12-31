<?php

namespace App\Policies;

use App\Enums\ListingStatus;
use App\Models\Listing;
use App\Models\User;

/**
 * Tome II, tableau 1.2. create() couvre les 4 rôles. view()/update()/
 * submit() ajoutés au Lot 2A, inspect() au Lot 2C, boost() au Lot 2D.
 *
 * boost() : seul le propriétaire d'une annonce PUBLIÉE peut la booster —
 * booster une annonce pas encore visible n'a pas de sens (Tome III 1.2 :
 * le boost achète de la visibilité sur une annonce déjà en ligne).
 */
class ListingPolicy
{
    private const FREE_TIER_LISTING_LIMIT = 2;

    public function create(User $user): bool
    {
        return match ($user->role) {
            'owner' => $this->ownerCanCreate($user),
            'agent' => $this->agentCanCreate($user),
            // Phase de lancement : l'équipe publie elle-même les biens que
            // les propriétaires lui confient, sans limite gratuite.
            'admin' => (bool) config('immoafrica.launch_mode'),
            default => false,
        };
    }

    public function view(?User $user, Listing $listing): bool
    {
        if ($listing->status === ListingStatus::Published) {
            return true;
        }

        return $user !== null && $user->id === $listing->owner_id;
    }

    public function update(User $user, Listing $listing): bool
    {
        if ($listing->status === ListingStatus::Archived) {
            return false;
        }

        return $user->id === $listing->owner_id;
    }

    /**
     * Suppression : le propriétaire de l'annonce, ou l'équipe pendant la
     * phase de lancement (elle publie pour le compte des propriétaires).
     */
    public function delete(User $user, Listing $listing): bool
    {
        return $user->id === $listing->owner_id
            || ($user->role === 'admin' && (bool) config('immoafrica.launch_mode'));
    }

    public function submit(User $user, Listing $listing): bool
    {
        return $user->id === $listing->owner_id;
    }

    public function inspect(User $user): bool
    {
        return $user->role === 'admin';
    }

    public function boost(User $user, Listing $listing): bool
    {
        return $user->id === $listing->owner_id && $listing->status === ListingStatus::Published;
    }

    private function ownerCanCreate(User $user): bool
    {
        $activeStatuses = array_map(
            static fn (ListingStatus $status): string => $status->value,
            ListingStatus::countsTowardFreeQuota(),
        );

        $activeCount = Listing::where('owner_id', $user->id)
            ->whereIn('status', $activeStatuses)
            ->count();

        return $activeCount < self::FREE_TIER_LISTING_LIMIT;
    }

    private function agentCanCreate(User $user): bool
    {
        return $user->agent_certification_status === 'certified';
    }
}
