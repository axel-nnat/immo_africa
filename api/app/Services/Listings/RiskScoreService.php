<?php

namespace App\Services\Listings;

use App\Models\Listing;

/**
 * Score de risque automatique (Prompt Maître Étape 2, point 4 ;
 * Tome II 1.2). Heuristique volontairement simple, sur 100 :
 *   - description absente ou < 20 caractères : +15
 *   - moins de 3 photos : +25
 *   - aucun équipement renseigné : +10
 *   - prix hors de [0.5x, 2x] la médiane des annonces comparables : +30
 *
 * Cohérence classe/type non revérifiée ici : structurellement impossible
 * depuis le Lot 2A (PropertyTypeMatchesUsageClass), pas un oubli.
 *
 * Comparables : mêmes usage_class + property_type + price_period + ville,
 * quartier d'abord (repli ville si moins de 5 comparables), signal ignoré
 * si aucun des deux niveaux n'atteint ce seuil — mieux vaut ne pas
 * accuser à l'aveugle que déclencher un faux signal sur un marché sans
 * historique (docs/decisions/0017).
 *
 * Important (Tome I 7.4, non négociable) : ce score N'EST PAS une porte
 * qui permettrait de sauter la modération humaine — TOUTE annonce y passe
 * sans exception. Il sert de signal de priorisation pour la file de
 * modération (Étape 8), pas d'aiguillage.
 */
class RiskScoreService
{
    private const MIN_COMPARABLES = 5;

    private const PRICE_RATIO_LOW = 0.5;

    private const PRICE_RATIO_HIGH = 2.0;

    public function calculate(Listing $listing): int
    {
        $score = 0;

        if (blank($listing->description) || mb_strlen((string) $listing->description) < 20) {
            $score += 15;
        }

        if (count($listing->photo_urls ?? []) < 3) {
            $score += 25;
        }

        if (empty($listing->amenities)) {
            $score += 10;
        }

        if ($this->priceIsOutlier($listing)) {
            $score += 30;
        }

        return min($score, 100);
    }

    /**
     * @return list<array{code: string, label_fr: string, points: int}>
     */
    public function explain(Listing $listing): array
    {
        $flags = [];

        if (blank($listing->description) || mb_strlen((string) $listing->description) < 20) {
            $flags[] = ['code' => 'short_description', 'label_fr' => 'Description trop courte ou absente', 'points' => 15];
        }

        if (count($listing->photo_urls ?? []) < 3) {
            $flags[] = ['code' => 'few_photos', 'label_fr' => 'Moins de trois photos', 'points' => 25];
        }

        if (empty($listing->amenities)) {
            $flags[] = ['code' => 'no_amenities', 'label_fr' => 'Aucun équipement renseigné', 'points' => 10];
        }

        if ($this->priceIsOutlier($listing)) {
            $flags[] = ['code' => 'price_outlier', 'label_fr' => 'Prix inhabituel par rapport aux annonces comparables', 'points' => 30];
        }

        return $flags;
    }

    private function priceIsOutlier(Listing $listing): bool
    {
        $median = $this->medianComparablePrice($listing);

        if ($median === null || $median <= 0) {
            return false;
        }

        $ratio = $listing->price / $median;

        return $ratio < self::PRICE_RATIO_LOW || $ratio > self::PRICE_RATIO_HIGH;
    }

    private function medianComparablePrice(Listing $listing): ?float
    {
        $neighborhoodPrices = $this->comparablePrices($listing, matchNeighborhood: true);

        if (count($neighborhoodPrices) >= self::MIN_COMPARABLES) {
            return $this->median($neighborhoodPrices);
        }

        $cityPrices = $this->comparablePrices($listing, matchNeighborhood: false);

        if (count($cityPrices) >= self::MIN_COMPARABLES) {
            return $this->median($cityPrices);
        }

        return null;
    }

    /**
     * @return list<int>
     */
    private function comparablePrices(Listing $listing, bool $matchNeighborhood): array
    {
        $query = Listing::query()
            ->published()
            ->where('id', '!=', $listing->id)
            ->where('usage_class', $listing->usage_class->value)
            ->where('property_type', $listing->property_type)
            ->where('price_period', $listing->price_period->value)
            ->where('city', $listing->city);

        if ($matchNeighborhood) {
            $query->where('neighborhood', $listing->neighborhood);
        }

        return $query->pluck('price')->all();
    }

    /**
     * @param  list<int>  $values
     */
    private function median(array $values): float
    {
        sort($values);
        $count = count($values);
        $middle = intdiv($count, 2);

        if ($count % 2 === 0) {
            return ($values[$middle - 1] + $values[$middle]) / 2;
        }

        return (float) $values[$middle];
    }
}
