<?php

namespace App\Services\Search;

use App\Models\SavedSearch;
use App\Notifications\SavedSearchAlertNotification;
use Illuminate\Support\Facades\Log;

/**
 * Étape 3, Lot 3B (Tome III 1.3). Isolé et testé — même discipline que
 * les autres services métier du projet.
 *
 * "Depuis quand cherche-t-on ?" = last_checked_at si l'alerte a déjà été
 * vérifiée au moins une fois, sinon created_at — jamais l'epoch 0.
 * Sans ce choix, la toute première exécution du job notifierait
 * l'utilisateur de TOUTES les annonces publiées avant même la création
 * de son alerte, ce qui n'a aucun sens pour lui (docs/decisions/0022).
 *
 * last_checked_at avance à CHAQUE vérification, qu'il y ait ou non de
 * nouvelles correspondances — sémantique standard "vérifié jusqu'à cet
 * instant", pas seulement "dernière fois qu'on a trouvé quelque chose".
 */
class SavedSearchMatchingService
{
    private const NOTIFICATION_SAMPLE_SIZE = 5;

    public function __construct(
        private readonly ListingSearchService $searchService,
    ) {}

    /**
     * @return array{total: int, notified: bool}
     */
    public function check(SavedSearch $savedSearch): array
    {
        $since = ($savedSearch->last_checked_at ?? $savedSearch->created_at)->timestamp;

        $result = $this->searchService->matchesSince(
            $savedSearch->criteria,
            $since,
            self::NOTIFICATION_SAMPLE_SIZE,
        );

        $notified = false;

        if ($result['total'] > 0) {
            $savedSearch->user->notify(
                new SavedSearchAlertNotification($savedSearch, $result['total'], $result['sample'])
            );

            // Canal push : stub volontaire (docs/decisions/0022, point 1).
            // L'abstraction multi-canaux commune (SMS/push/WhatsApp) est
            // le périmètre explicite de l'Étape 4 — ne pas l'anticiper ici
            // avec une fausse classe PushChannel qui serait de toute façon
            // jetée à ce moment-là.
            Log::info('Alerte sauvegardée : notification push à envoyer (stub, Étape 4)', [
                'saved_search_id' => $savedSearch->id,
                'user_id' => $savedSearch->user_id,
                'matches' => $result['total'],
            ]);

            $notified = true;
        }

        $savedSearch->forceFill(['last_checked_at' => now()])->save();

        return ['total' => $result['total'], 'notified' => $notified];
    }
}
