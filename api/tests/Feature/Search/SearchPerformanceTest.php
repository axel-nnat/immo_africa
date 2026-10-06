<?php

use App\Models\Listing;
use Database\Seeders\PerformanceSearchSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\Support\WaitsForMeilisearchIndexing;

uses(RefreshDatabase::class, WaitsForMeilisearchIndexing::class);

beforeEach(function () {
    $this->flushSearchIndexAndWait();
});

beforeEach(function () {
    config([
        'scout.driver' => 'meilisearch',
        'scout.queue' => false,
    ]);

    try {
        Http::timeout(1)->get(config('scout.meilisearch.host').'/health')->throw();
    } catch (\Throwable) {
        $this->markTestSkipped('Meilisearch indisponible — test de performance ignoré.');
    }
});

/**
 * Étape 3, Lot 3A. Critère spécifique du Prompt Maître : "Le budget de
 * latence de recherche est mesuré et documenté" — mesuré et documenté,
 * pas une SLA de production figée. Le seuil ci-dessous (1000 ms) est
 * volontairement large : un garde-fou anti-régression algorithmique
 * (ex. boucle N+1 accidentelle réintroduite plus tard), pas une promesse
 * de perf sur un poste de dev Windows/WAMP partagé avec d'autres process.
 * Un seuil serré à 300 ms aurait rendu ce test intermittent sans lien
 * avec une vraie régression — cf. docs/decisions/0021 pour le
 * raisonnement complet. La latence réelle mesurée est écrite dans
 * storage/app/search-performance-report.md à chaque exécution, pour un
 * suivi dans le temps.
 */
it('répond dans un budget raisonnable sur plusieurs milliers d\'annonces', function () {
    $this->seed(PerformanceSearchSeeder::class);

    $this->waitUntilPublishedAtLeast(2500, timeoutMs: 15000);

    $start = microtime(true);
    $response = $this->getJson('/api/v1/search?usage_class=residential&city=Douala&sort=price_asc');
    $durationMs = (microtime(true) - $start) * 1000;

    $response->assertOk();

    $report = sprintf(
        "# Rapport de latence /search\n\nDate : %s\nDurée mesurée : %.1f ms\nJeu de données : %d annonces publiées\n",
        now()->toDateTimeString(),
        $durationMs,
        Listing::published()->count(),
    );
    file_put_contents(storage_path('app/search-performance-report.md'), $report);

    expect($durationMs)->toBeLessThan(1000);
})->group('performance');
