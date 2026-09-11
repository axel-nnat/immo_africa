<?php

namespace App\Console\Commands;

use App\Jobs\ProcessSavedSearchCheck;
use App\Models\SavedSearch;
use Illuminate\Console\Command;

/**
 * Étape 3, Lot 3B — nom repris explicitement du Prompt Maître DOCX
 * ("Un job CheckSavedSearches tourne quotidiennement"). Volontairement
 * une simple boucle de dispatch, pas le traitement lui-même : le travail
 * réel (interroger Meilisearch, notifier) vit dans
 * App\Jobs\ProcessSavedSearchCheck, mis en file un par un
 * (docs/decisions/0022) — cohérent avec Étape 0 C.2.
 *
 * Enregistrement dans le planificateur : étape manuelle, cf. le résumé
 * de session de ce lot (deux variantes selon la structure du squelette
 * Laravel du projet — routes/console.php ou app/Console/Kernel.php).
 */
class CheckSavedSearches extends Command
{
    protected $signature = 'app:check-saved-searches';

    protected $description = "Vérifie chaque alerte sauvegardée active et notifie l'utilisateur en cas de nouvelles annonces correspondantes (Tome III 1.3).";

    public function handle(): int
    {
        $count = 0;

        SavedSearch::query()->active()->each(function (SavedSearch $savedSearch) use (&$count) {
            ProcessSavedSearchCheck::dispatch($savedSearch);
            $count++;
        });

        $this->info("{$count} alerte(s) active(s) mise(s) en file pour vérification.");

        return self::SUCCESS;
    }
}
