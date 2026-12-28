<?php

namespace App\Policies;

use App\Enums\ApplicationStatus;
use App\Models\Application;
use App\Models\User;

class ApplicationPolicy
{
    public function view(User $user, Application $application): bool
    {
        if ($user->id === $application->seeker_id) {
            return true;
        }

        if ($user->id === $application->listing?->owner_id) {
            // Le propriétaire ne voit le dossier qu'une fois transmis —
            // jamais un brouillon ou un dossier encore en vérification
            // interne (Tome II §3.4).
            return in_array($application->status, [
                ApplicationStatus::ForwardedToOwner,
                ApplicationStatus::Accepted,
                ApplicationStatus::Rejected,
                ApplicationStatus::LeaseSigned,
            ], true);
        }

        return $user->role === 'admin';
    }

    public function create(User $user): bool
    {
        return $user->role === 'seeker';
    }

    public function update(User $user, Application $application): bool
    {
        return $user->id === $application->seeker_id
            && $application->status === ApplicationStatus::Draft;
    }

    public function submit(User $user, Application $application): bool
    {
        return $user->id === $application->seeker_id
            && $application->status === ApplicationStatus::Draft;
    }

    public function withdraw(User $user, Application $application): bool
    {
        return $user->id === $application->seeker_id
            && $application->status->isWithdrawable();
    }

    public function decide(User $user, Application $application): bool
    {
        return $user->id === $application->listing?->owner_id
            && $application->status === ApplicationStatus::ForwardedToOwner;
    }

    /**
     * Étape 5, Lot 5B. La signature du bail est une action distincte de
     * l'acceptation (Tome II §3.4 vs §3.5) : soit le locataire, soit le
     * propriétaire peut la déclencher une fois la candidature acceptée.
     */
    public function createLease(User $user, Application $application): bool
    {
        return $application->status === ApplicationStatus::Accepted
            && ($user->id === $application->seeker_id || $user->id === $application->listing?->owner_id);
    }
}
