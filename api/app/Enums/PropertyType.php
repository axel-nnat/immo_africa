<?php

namespace App\Enums;

/**
 * Types de bien. `listings.property_type` est une string libre en base
 * (migration Étape 0 : cohérence avec usage_class = règle applicative,
 * pas contrainte DB — voir commentaire de Listing.php). La répartition
 * ci-dessous est cette règle applicative, tranchée à l'Étape 2
 * (docs/decisions/0014).
 *
 * `event` chevauche volontairement `residential` (sauf event_hall) :
 * Tome I 8.1 / Tome III 1.8 décrivent la classe Évènement comme incluant
 * de l'« hébergement de passage », physiquement les mêmes types de bien
 * qu'en résidentiel — distingués par usage_class + price_period (day),
 * pas par un type dédié. `business` reste strictement étanche des deux
 * autres : c'est le seul chevauchement interdit par le critère de test
 * explicite du Prompt Maître ("impossible de publier business + type
 * résidentiel, et inversement").
 */
enum PropertyType: string
{
    case Studio = 'studio';
    case Apartment = 'apartment';
    case Villa = 'villa';
    case Room = 'room';
    case Shared = 'shared';
    case Office = 'office';
    case Shop = 'shop';
    case Warehouse = 'warehouse';
    case Land = 'land';
    case EventHall = 'event_hall';

    public function label(): string
    {
        return match ($this) {
            self::Studio => 'Studio',
            self::Apartment => 'Appartement',
            self::Villa => 'Villa',
            self::Room => 'Chambre',
            self::Shared => 'Colocation',
            self::Office => 'Bureau',
            self::Shop => 'Commerce',
            self::Warehouse => 'Entrepôt',
            self::Land => 'Terrain à vocation économique',
            self::EventHall => 'Salle',
        };
    }

    /**
     * @return list<self>
     */
    public static function allowedFor(UsageClass $usageClass): array
    {
        return match ($usageClass) {
            UsageClass::Residential => [self::Studio, self::Apartment, self::Villa, self::Room, self::Shared],
            UsageClass::Business => [self::Office, self::Shop, self::Warehouse, self::Land],
            UsageClass::Event => [self::Studio, self::Apartment, self::Villa, self::Room, self::EventHall],
        };
    }

    /**
     * @return list<string>
     */
    public static function valuesFor(UsageClass $usageClass): array
    {
        return array_map(
            static fn (self $type): string => $type->value,
            self::allowedFor($usageClass),
        );
    }
}
