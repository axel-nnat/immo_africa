<?php

namespace App\Http\Resources;

use App\Enums\PricePeriod;
use App\Enums\UsageClass;
use App\Services\Listings\ListingLocationFormatter;
use App\Support\ApproximatePosition;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Construite directement depuis un hit Meilisearch (tableau associatif,
 * voir Listing::toSearchableArray()), pas depuis un modèle Eloquent —
 * volontaire (docs/decisions/0021) : évite un aller-retour DB
 * supplémentaire pour chaque résultat de recherche, l'index est déjà une
 * réplique suffisante pour l'affichage d'une liste. $this->resource est
 * donc un array, jamais un Listing.
 */
class ListingSearchResource extends JsonResource
{
    private const EXCERPT_LENGTH = 160;

    public function toArray(Request $request): array
    {
        $hit = $this->resource;

        return [
            'id' => $hit['id'],
            'usage_class' => $hit['usage_class'],
            'usage_class_label' => UsageClass::tryFrom($hit['usage_class'] ?? '')?->label(),
            'property_type' => $hit['property_type'],
            'price_period' => $hit['price_period'],
            'price_period_label' => PricePeriod::tryFrom($hit['price_period'] ?? '')?->label(),
            'title' => $hit['title'],
            'excerpt' => $this->excerpt($hit['description'] ?? null),
            'price' => $hit['price'],
            'surface_m2' => $hit['surface_m2'],
            'city' => $hit['city'],
            'neighborhood' => $hit['neighborhood'],
            'landmark' => $hit['landmark'],
            'display_location' => app(ListingLocationFormatter::class)->format(
                $hit['landmark'] ?? null,
                $hit['neighborhood'] ?? null,
                $hit['city'] ?? null,
            ),
            'amenities' => $hit['amenities'] ?? [],
            'indice_immoafrica' => $hit['indice_immoafrica'],
            'is_boosted' => (bool) ($hit['is_boosted'] ?? false),
            'lat' => ApproximatePosition::round($hit['_geo']['lat'] ?? null),
            'lng' => ApproximatePosition::round($hit['_geo']['lng'] ?? null),
            'thumbnail_url' => $this->thumbnailUrl($hit['photo_urls'] ?? []),
        ];
    }

    private function excerpt(?string $description): ?string
    {
        if ($description === null || mb_strlen($description) <= self::EXCERPT_LENGTH) {
            return $description;
        }

        return mb_substr($description, 0, self::EXCERPT_LENGTH).'…';
    }

    /**
     * Les variantes générées par ProcessListingPhoto utilisent les clés
     * *_url. Les anciennes formes restent acceptées pour les données déjà
     * présentes ou les annonces importées.
     */
    private function thumbnailUrl(array $photoUrls): ?string
    {
        if ($photoUrls === []) {
            return null;
        }

        $first = $photoUrls[0];

        if (is_array($first)) {
            return $first['thumbnail_url']
                ?? $first['thumbnail']
                ?? $first['medium_url']
                ?? $first['medium']
                ?? $first['large_url']
                ?? $first['large']
                ?? null;
        }

        return is_string($first) ? $first : null;
    }
}
