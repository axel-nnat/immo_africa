<?php

declare(strict_types=1);

namespace App\Services\Chat;

use App\Models\Conversation;
use Illuminate\Support\Facades\DB;

/**
 * Étape 4, Lot 4A — masquage des numéros (Tome II 3.3).
 *
 * Isolé et testé unitairement, même logique que le score de fiabilité
 * (Étape 1) et l'Indice ImmoAfrica (Étape 2) : jamais une règle noyée
 * dans un contrôleur ou une Resource.
 *
 * Idempotent des deux côtés : une fois révélée, une conversation ne
 * "re-révèle" jamais à une date plus tardive (utile si une réservation
 * est reconfirmée, ou si plusieurs bookings existent pour la même paire
 * annonce/demandeur).
 */
class PhoneVisibilityService
{
    public function phoneNumbersVisible(Conversation $conversation): bool
    {
        return $conversation->phone_numbers_revealed_at !== null;
    }

    public function revealForConversation(Conversation $conversation): void
    {
        if ($conversation->phone_numbers_revealed_at !== null) {
            return;
        }

        $conversation->forceFill(['phone_numbers_revealed_at' => now()])->save();
    }

    /**
     * Révèle toutes les conversations existantes portant sur cette
     * annonce où le demandeur donné est participant. Appelée par
     * BookingObserver quand une réservation passe à "accepted" — voir
     * docs/decisions/0025-liaison-booking-conversation-demasquage-telephone.md
     * pour le choix de cette stratégie d'appariement plutôt qu'une clé
     * étrangère directe booking_id sur conversations.
     */
    public function revealForListingAndSeeker(int $listingId, int $seekerId): void
    {
        Conversation::query()
            ->where('listing_id', $listingId)
            ->where(function ($query) use ($seekerId) {
                $query->where('participant_one_id', $seekerId)
                    ->orWhere('participant_two_id', $seekerId);
            })
            ->whereNull('phone_numbers_revealed_at')
            ->update(['phone_numbers_revealed_at' => DB::raw('CURRENT_TIMESTAMP')]);
    }
}
