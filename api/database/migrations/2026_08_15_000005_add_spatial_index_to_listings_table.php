<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Migration ISOLÉE volontairement (voir docs/decisions/0004) : la pièce la
 * plus exotique du schéma. Ajoute une colonne géométrique générée
 * `coordinates` (calculée depuis lat/lng) et son index spatial.
 *
 * MySQL 8 exige une colonne NOT NULL pour un index spatial (vérifié dans la
 * doc officielle) — c'est pourquoi listings.lat/lng sont NOT NULL depuis la
 * migration précédente.
 *
 * ⚠️ À TESTER EN PREMIER, ISOLÉMENT :
 *   php artisan migrate --path=database/migrations/2026_08_15_000005_add_spatial_index_to_listings_table.php
 *
 * En cas d'échec (versions MySQL/MariaDB plus anciennes, hébergement géré
 * restrictif...), l'application reste fonctionnelle sans cette migration :
 * la recherche par rayon géographique (Tome III 1.3) sera de toute façon
 * portée par Meilisearch (champ _geo) à l'Étape 3, pas par une requête
 * spatiale MySQL — cet index sert de consolidation, pas de mécanisme
 * principal. Vous pouvez alors simplement ne pas la lancer et continuer.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Colonne de consolidation propre à MySQL : la recherche par rayon passe par Meilisearch.
        if (! in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            return;
        }

        DB::statement(<<<'SQL'
        ALTER TABLE listings
        ADD COLUMN coordinates POINT
        GENERATED ALWAYS AS (ST_SRID(POINT(lng, lat), 4326)) STORED NOT NULL
        SRID 4326
    SQL);

        DB::statement('ALTER TABLE listings ADD SPATIAL INDEX listings_coordinates_spatial (coordinates)');
    }

    public function down(): void
    {
        if (! in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            return;
        }

        DB::statement('ALTER TABLE listings DROP INDEX listings_coordinates_spatial');
        DB::statement('ALTER TABLE listings DROP COLUMN coordinates');
    }
};
