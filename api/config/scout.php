<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Default Search Engine
    |--------------------------------------------------------------------------
    |
    | Étape 3, Lot 3A (Tome III 1.3). Meilisearch est le moteur retenu par
    | le Tome III (Chapitre 4) : rapide, tolérant aux fautes de frappe,
    | auto-hébergé.
    */
    'driver' => env('SCOUT_DRIVER', 'meilisearch'),

    /*
    |--------------------------------------------------------------------------
    | Index Prefix
    |--------------------------------------------------------------------------
    */
    'prefix' => env('SCOUT_PREFIX', ''),

    /*
    |--------------------------------------------------------------------------
    | Queue Data Syncing
    |--------------------------------------------------------------------------
    |
    | Étape 0, C.2 : « rien de tout cela ne doit bloquer un cycle
    | requête/réponse HTTP » — l'indexation passe systématiquement par la
    | file Redis, jamais en synchrone dans une requête HTTP utilisateur.
    | Les tests désactivent ce comportement ponctuellement
    | (config(['scout.queue' => false])) pour rester déterministes —
    | voir tests/Support/WaitsForMeilisearchIndexing.php.
    */
    'queue' => env('SCOUT_QUEUE', true),

    /*
    |--------------------------------------------------------------------------
    | After Commit
    |--------------------------------------------------------------------------
    |
    | Évite d'indexer une annonce dont la transaction DB n'a pas encore
    | été validée.
    */
    'after_commit' => true,

    /*
    |--------------------------------------------------------------------------
    | Chunk Sizes
    |--------------------------------------------------------------------------
    */
    'chunk' => [
        'searchable' => 500,
        'unsearchable' => 500,
    ],

    /*
    |--------------------------------------------------------------------------
    | Soft Deletes
    |--------------------------------------------------------------------------
    |
    | Listing utilise SoftDeletes (Étape 2). Une annonce supprimée (soft
    | delete) doit disparaître de l'index même si elle était publiée.
    */
    'soft_delete' => true,

    /*
    |--------------------------------------------------------------------------
    | Identify User
    |--------------------------------------------------------------------------
    */
    'identify' => env('SCOUT_IDENTIFY', false),

    /*
    |--------------------------------------------------------------------------
    | Meilisearch Configuration
    |--------------------------------------------------------------------------
    |
    | index-settings est appliqué via `php artisan scout:sync-index-settings`
    | (à lancer manuellement après intégration de ce lot, et à chaque fois
    | que ces réglages changent — Scout ne les pousse jamais tout seul).
    |
    | _geo doit figurer à la fois dans filterableAttributes ET
    | sortableAttributes pour activer _geoRadius() (filtre) et
    | _geoPoint() (tri) — exigence Meilisearch, pas une préférence de ce
    | projet.
    |
    | is_boosted en toute dernière position de rankingRules : un bien
    | boosté (Tome III 1.2/1.7) ne doit jamais l'emporter sur la
    | pertinence textuelle ou un tri explicite (prix, date, distance) —
    | seulement départager des résultats par ailleurs à égalité.
    | Décision détaillée dans docs/decisions/0021.
    */
    'meilisearch' => [
        'host' => env('MEILISEARCH_HOST', 'http://localhost:7700'),
        'key' => env('MEILISEARCH_KEY'),
        'index-settings' => [
            'listings' => [
                'filterableAttributes' => [
                    'usage_class',
                    'property_type',
                    'price_period',
                    'city',
                    'neighborhood',
                    'amenities',
                    'status',
                    'price',
                    'surface_m2',
                    'published_at_ts',
                    'is_boosted',
                    '__soft_deleted',
                    '_geo',
                ],
                'sortableAttributes' => [
                    'price',
                    'surface_m2',
                    'indice_immoafrica',
                    'published_at_ts',
                    'is_boosted',
                    '_geo',
                ],
                'searchableAttributes' => [
                    'title',
                    'description',
                    'city',
                    'neighborhood',
                    'landmark',
                ],
                'rankingRules' => [
                    'words',
                    'typo',
                    'proximity',
                    'attribute',
                    'sort',
                    'exactness',
                    'is_boosted:desc',
                ],
            ],
        ],
    ],

];
