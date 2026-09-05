<?php

namespace App\Listeners;

use App\Events\ListingBoosted;
use Illuminate\Support\Facades\Log;

/**
 * Stub (docs/decisions/0012) : journalise l'événement plutôt que d'envoyer
 * une vraie notification — le canal réel (SMS/push par quartier) n'existe
 * pas avant l'Étape 4 (interface NotificationChannel).
 *
 * Aucun EventServiceProvider ni attribut nécessaire : Laravel découvre
 * automatiquement ce listener via le type-hint ListingBoosted sur handle().
 */
class LogListingBoostNotification
{
    public function handle(ListingBoosted $event): void
    {
        Log::info('Boost activé — notification quartier à envoyer (canal réel : Étape 4).', [
            'boost_order_id' => $event->boostOrder->id,
            'listing_id' => $event->boostOrder->listing_id,
        ]);
    }
}
