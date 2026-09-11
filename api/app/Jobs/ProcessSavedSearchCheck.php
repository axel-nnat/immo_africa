<?php

namespace App\Jobs;

use App\Models\SavedSearch;
use App\Services\Search\SavedSearchMatchingService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

/**
 * Étape 3, Lot 3B (Étape 0, C.2 : rien de lourd ne doit bloquer un cycle
 * de traitement). Un job par alerte, plutôt qu'une boucle synchrone dans
 * la commande planifiée : une alerte qui échoue (ex. Meilisearch
 * indisponible ponctuellement) n'empêche jamais les autres d'être
 * vérifiées, et chaque échec est isolé et journalisé individuellement.
 */
class ProcessSavedSearchCheck implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(
        public readonly SavedSearch $savedSearch,
    ) {}

    public function handle(SavedSearchMatchingService $matchingService): void
    {
        $result = $matchingService->check($this->savedSearch);

        Log::info('Alerte sauvegardée vérifiée', [
            'saved_search_id' => $this->savedSearch->id,
            'total_matches' => $result['total'],
            'notified' => $result['notified'],
        ]);
    }
}
