<?php

namespace Database\Seeders;

use App\Enums\ListingStatus;
use App\Enums\PropertyType;
use App\Enums\UsageClass;
use App\Models\Listing;
use Illuminate\Database\Seeder;

/**
 * Étape 3, Lot 3A. Jeu de données volumineux pour le test de latence de
 * /search (critère spécifique Prompt Maître Étape 3 : "budget de latence
 * mesuré et documenté"). N'est PAS lancé par défaut avec les autres
 * seeders — usage : `php artisan db:seed --class=PerformanceSearchSeeder`,
 * appelé explicitement par SearchPerformanceTest.
 *
 * usage_class et property_type sont tirés ENSEMBLE dans la même closure
 * d'état, à partir de PropertyType::allowedFor() — jamais indépendamment
 * l'un de l'autre, pour ne pas générer de combinaisons incohérentes que
 * le contrôleur refuserait en écriture réelle (règle Étape 2,
 * docs/decisions/0014).
 */
class PerformanceSearchSeeder extends Seeder
{
    private const TOTAL_LISTINGS = 3000;

    private const CHUNK_SIZE = 500;

    /** @var list<string> */
    private const CITIES = ['Douala', 'Yaoundé', 'Kribi'];

    /** @var list<string> */
    private const NEIGHBORHOODS = ['Bonamoussadi', 'Akwa', 'Logpom', 'PK13', 'Bonapriso', 'Deido'];

    public function run(): void
    {
        $remaining = self::TOTAL_LISTINGS;

        while ($remaining > 0) {
            $batch = min(self::CHUNK_SIZE, $remaining);

            Listing::factory()
                ->count($batch)
                ->state(function () {
                    $usageClass = fake()->randomElement(UsageClass::cases());

                    return [
                        'usage_class' => $usageClass,
                        'property_type' => fake()->randomElement(PropertyType::allowedFor($usageClass))->value,
                        'status' => ListingStatus::Published,
                        'city' => fake()->randomElement(self::CITIES),
                        'neighborhood' => fake()->randomElement(self::NEIGHBORHOODS),
                        'published_at' => now()->subDays(fake()->numberBetween(0, 365)),
                    ];
                })
                ->create();

            $remaining -= $batch;
        }

        // Indexation en bloc (chunks de config('scout.chunk.searchable'),
        // soit 6 appels Meilisearch pour 3000 lignes) plutôt qu'un
        // ->searchable() implicite par ligne à la création — largement
        // plus rapide, cf. docs/decisions/0021.
        Listing::query()->published()->searchable();
    }
}
