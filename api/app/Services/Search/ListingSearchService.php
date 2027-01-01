<?php

namespace App\Services\Search;

use App\Enums\SearchSortOption;
use App\Enums\UsageClass;
use App\Http\Resources\ListingSearchResource;
use App\Models\Listing;
use Laravel\Scout\Builder;

/**
 * Étape 3, Lot 3A (Tome III 1.3). Service isolé et testé — même
 * discipline que IndiceImmoAfricaService (Étape 2) et
 * ReliabilityScoreService (Étape 1) : jamais de logique de recherche
 * noyée dans le contrôleur.
 *
 * usage_class absent -> mode "grouped" (docs/decisions/0019) : trois
 * sous-requêtes Meilisearch (une par classe), jamais un seul appel
 * mélangeant les classes dans un tableau plat.
 * usage_class fourni -> mode "filtered" : une requête, paginée
 * classiquement, avec facettes.
 */
class ListingSearchService
{
    private const DEFAULT_PER_PAGE = 20;

    private const DEFAULT_PER_GROUP = 6;

    private const DEFAULT_RADIUS_KM = 5.0;

    /** @var list<string> */
    private const FACETED_ATTRIBUTES = ['city', 'property_type', 'neighborhood'];

    public function search(array $criteria): array
    {
        return ($criteria['usage_class'] ?? null) !== null
            ? $this->searchFiltered($criteria)
            : $this->searchGrouped($criteria);
    }

    public function matchesSince(array $criteria, int $sinceTimestamp, int $limit = 5): array
    {
        $criteria['published_since_ts'] = $sinceTimestamp;
        $raw = $this->runQuery($criteria, page: 1, perPage: $limit, withFacets: false);

        return [
            'total' => $raw['totalHits'] ?? $raw['estimatedTotalHits'] ?? 0,
            'sample' => ListingSearchResource::collection(collect($raw['hits'] ?? []))->resolve(),
        ];
    }

    private function searchFiltered(array $criteria): array
    {
        $page = max(1, (int) ($criteria['page'] ?? 1));
        $perPage = min(50, max(1, (int) ($criteria['per_page'] ?? self::DEFAULT_PER_PAGE)));

        $raw = $this->runQuery($criteria, $page, $perPage, withFacets: true);

        return [
            'mode' => 'filtered',
            'usage_class' => $criteria['usage_class'],
            'results' => ListingSearchResource::collection(collect($raw['hits'] ?? []))->resolve(),
            'pagination' => [
                'page' => $raw['page'] ?? $page,
                'per_page' => $raw['hitsPerPage'] ?? $perPage,
                'total' => $raw['totalHits'] ?? 0,
                'total_pages' => $raw['totalPages'] ?? 0,
            ],
            'facets' => $raw['facetDistribution'] ?? (object) [],
        ];
    }

    private function searchGrouped(array $criteria): array
    {
        $perGroup = min(20, max(1, (int) ($criteria['per_group'] ?? self::DEFAULT_PER_GROUP)));

        $groups = [];

        foreach (UsageClass::cases() as $usageClass) {
            $raw = $this->runQuery(
                [...$criteria, 'usage_class' => $usageClass->value],
                page: 1,
                perPage: $perGroup,
                withFacets: false,
            );

            $groups[$usageClass->value] = [
                'results' => ListingSearchResource::collection(collect($raw['hits'] ?? []))->resolve(),
                'total' => $raw['totalHits'] ?? 0,
            ];
        }

        return [
            'mode' => 'grouped',
            'grouped_by_usage_class' => $groups,
            'per_group' => $perGroup,
        ];
    }

    private function runQuery(array $criteria, int $page, int $perPage, bool $withFacets): array
    {
        $options = [
            'filter' => $this->buildFilter($criteria),
            'page' => $page,
            'hitsPerPage' => $perPage,
        ];

        $sort = $this->buildSort($criteria);
        if ($sort !== null) {
            $options['sort'] = [$sort];
        }

        if ($withFacets) {
            $options['facets'] = self::FACETED_ATTRIBUTES;
        }

        /** @var Builder $builder */
        $builder = Listing::search(
            $criteria['q'] ?? '',
            function ($index, string $query, array $searchParams) use ($options) {
                return $index->rawSearch($query, array_merge($searchParams, $options));
            },
        )->options($options);

        return $builder->raw();
    }

    /**
     * status="published" est toujours en tête du filtre — défense en
     * profondeur, cf. Listing::shouldBeSearchable() (docs/decisions/0021).
     * Chaque critère fourni est combiné par AND. Les valeurs utilisateur
     * sont échappées avant insertion dans l'expression Meilisearch.
     */
    private function buildFilter(array $criteria): string
    {
        $parts = ['status = "published"'];
        // Annonces supprimées : l'index les garde avec __soft_deleted = 1 (scout.soft_delete),
        // et notre recherche personnalisée remplace le filtre que Scout ajouterait lui-même.
        if (config('scout.soft_delete', false)) {
            $parts[] = '__soft_deleted = 0';
        }

        foreach (['usage_class', 'property_type', 'price_period', 'city', 'neighborhood'] as $field) {
            if (! empty($criteria[$field])) {
                $parts[] = sprintf('%s = %s', $field, $this->quote($criteria[$field]));
            }
        }

        if (isset($criteria['price_min'])) {
            $parts[] = sprintf('price >= %s', $this->number($criteria['price_min']));
        }
        if (isset($criteria['price_max'])) {
            $parts[] = sprintf('price <= %s', $this->number($criteria['price_max']));
        }
        if (isset($criteria['surface_min'])) {
            $parts[] = sprintf('surface_m2 >= %s', $this->number($criteria['surface_min']));
        }
        if (isset($criteria['surface_max'])) {
            $parts[] = sprintf('surface_m2 <= %s', $this->number($criteria['surface_max']));
        }

        if (isset($criteria['bedrooms_min'])) {
            $parts[] = sprintf('bedrooms >= %s', $this->number($criteria['bedrooms_min']));
        }
        if (filter_var($criteria['furnished'] ?? false, FILTER_VALIDATE_BOOLEAN)) {
            $parts[] = 'furnished = true';
        }
        if (filter_var($criteria['has_tour'] ?? false, FILTER_VALIDATE_BOOLEAN)) {
            $parts[] = 'has_tour = true';
        }

        // Intersection : le bien doit posséder CHAQUE équipement demandé,
        // pas au moins un — choix documenté (docs/decisions/0021).
        foreach ($criteria['amenities'] ?? [] as $amenity) {
            $parts[] = sprintf('amenities = %s', $this->quote($amenity));
        }

        if (isset($criteria['lat'], $criteria['lng'])) {
            $radiusMeters = (float) ($criteria['radius_km'] ?? self::DEFAULT_RADIUS_KM) * 1000;
            $parts[] = sprintf(
                '_geoRadius(%s, %s, %s)',
                $this->number($criteria['lat']),
                $this->number($criteria['lng']),
                $this->number($radiusMeters),
            );
        }

        if (isset($criteria['published_since_ts'])) {
            $parts[] = sprintf('published_at_ts > %s', $this->number($criteria['published_since_ts']));
        }

        return implode(' AND ', $parts);
    }

    private function buildSort(array $criteria): ?string
    {
        $sort = SearchSortOption::tryFrom($criteria['sort'] ?? SearchSortOption::Relevance->value)
            ?? SearchSortOption::Relevance;

        if ($sort->requiresGeoPoint() && isset($criteria['lat'], $criteria['lng'])) {
            return sprintf(
                '_geoPoint(%s, %s):asc',
                $this->number($criteria['lat']),
                $this->number($criteria['lng']),
            );
        }

        return $sort->meiliExpression();
    }

    private function quote(string $value): string
    {
        return '"'.str_replace('"', '\\"', $value).'"';
    }

    private function number(int|float|string $value): string
    {
        return rtrim(rtrim(sprintf('%.6f', (float) $value), '0'), '.') ?: '0';
    }
}
