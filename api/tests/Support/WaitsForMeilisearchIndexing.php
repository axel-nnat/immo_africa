<?php

namespace Tests\Support;

use App\Models\Listing;
use Illuminate\Support\Sleep;

/**
 * Étape 3, Lot 3A. Meilisearch traite l'indexation de façon asynchrone en
 * interne (une tâche par lot de documents), même quand Scout appelle
 * ->searchable() de façon synchrone côté Laravel (scout.queue=false).
 * Sans cette attente, un test peut interroger /search avant que
 * Meilisearch ait fini d'indexer le document qui vient d'être créé — un
 * faux négatif classique et documenté de l'intégration Scout +
 * Meilisearch, pas un bug de ce projet (docs/decisions/0021).
 *
 * Utilisation : après avoir créé/publié des Listing dans un test, appeler
 * $this->waitUntilSearchable(fn () => <condition qui devient vraie une
 * fois l'indexation terminée>) avant d'interroger /search.
 */
trait WaitsForMeilisearchIndexing
{
    protected function waitUntilSearchable(callable $condition, int $timeoutMs = 3000, int $intervalMs = 100): bool
    {
        $elapsed = 0;

        while ($elapsed < $timeoutMs) {
            if ($condition() === true) {
                return true;
            }

            Sleep::for($intervalMs)->milliseconds();
            $elapsed += $intervalMs;
        }

        return false;
    }

    protected function searchHitCount(array $raw): int
    {
        return (int) ($raw['totalHits'] ?? $raw['estimatedTotalHits'] ?? 0);
    }

    /**
     * Raccourci le plus utilisé dans les tests de ce lot : attendre que
     * l'index contienne au moins $min annonces publiées, avant
     * d'interroger /search. Volontairement une méthode de trait — jamais
     * une fonction globale, pour ne pas risquer de collision de nom entre
     * plusieurs fichiers de test chargés dans le même process Pest.
     */
    protected function waitUntilPublishedAtLeast(int $min, int $timeoutMs = 3000): bool
    {
        return $this->waitUntilSearchable(
            fn () => $this->searchHitCount(Listing::search('')
                ->where('status', 'published')
                ->raw()) >= $min,
            $timeoutMs,
        );
    }

    /**
     * Utilisé quand le nombre de résultats seul ne suffit pas à garantir
     * que les BONNES annonces sont indexées — notamment après un test
     * volumineux (SearchPerformanceTest) qui peut laisser des résidus
     * dans l'index malgré le flush en beforeEach. Attend la présence
     * effective de chaque id demandé, pas juste un total.
     */
    protected function waitUntilListingIdsIndexed(array $ids, int $timeoutMs = 5000): bool
    {
        return $this->waitUntilSearchable(
            function () use ($ids) {
                $raw = Listing::search('')
                    ->options(['filter' => 'id IN ['.implode(',', $ids).']', 'limit' => count($ids)])
                    ->raw();

                $indexedIds = collect($raw['hits'] ?? [])->pluck('id')->all();

                return empty(array_diff($ids, $indexedIds));
            },
            $timeoutMs,
        );
    }

    protected function flushSearchIndexAndWait(int $timeoutMs = 8000): bool
    {
        Listing::removeAllFromSearch();

        return $this->waitUntilSearchable(
            fn () => $this->searchHitCount(Listing::search('')->raw()) === 0,
            $timeoutMs,
        );
    }
}
