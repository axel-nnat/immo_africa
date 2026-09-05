<?php

namespace App\Enums;

/**
 * Options de tri exposées par GET /search (Étape 3, Lot 3A). "Relevance"
 * est le tri par défaut : aucun paramètre 'sort' n'est envoyé à
 * Meilisearch, les rankingRules de l'index s'appliquent telles quelles
 * (config/scout.php).
 */
enum SearchSortOption: string
{
    case Relevance = 'relevance';
    case PriceAsc = 'price_asc';
    case PriceDesc = 'price_desc';
    case DateDesc = 'date_desc';
    case DistanceAsc = 'distance_asc';

    /**
     * Expression de tri Meilisearch, ou null quand aucun tri explicite
     * n'est à envoyer (Relevance, ou DistanceAsc qui se construit
     * dynamiquement avec lat/lng dans ListingSearchService).
     */
    public function meiliExpression(): ?string
    {
        return match ($this) {
            self::Relevance => null,
            self::PriceAsc => 'price:asc',
            self::PriceDesc => 'price:desc',
            self::DateDesc => 'published_at_ts:desc',
            self::DistanceAsc => null,
        };
    }

    public function requiresGeoPoint(): bool
    {
        return $this === self::DistanceAsc;
    }
}
