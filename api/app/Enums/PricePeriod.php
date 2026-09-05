<?php

namespace App\Enums;

/**
 * Périodicité du prix affiché. Reflète l'enum MySQL `price_period` sur
 * `listings` (migration Étape 0) — seule source de vérité pour la
 * distinction longue durée / courte durée / vente (docs/decisions/0010).
 * `transaction_type`, évoqué dans les prompts sources, n'a jamais existé
 * en base : price_period suffit, aucun champ à ajouter.
 */
enum PricePeriod: string
{
    case Month = 'month';
    case Day = 'day';
    case OneTime = 'one_time';

    public function label(): string
    {
        return match ($this) {
            self::Month => 'par mois',
            self::Day => 'par jour',
            self::OneTime => 'prix de vente',
        };
    }
}
