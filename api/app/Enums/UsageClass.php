<?php

namespace App\Enums;

/**
 * Classe d'usage d'une annonce (Tome I 8.1, Tome III 1.8). Reflète l'enum
 * MySQL `usage_class` sur `listings` (migration Étape 0). Conditionne
 * TOUJOURS la recherche et les formulaires de publication — jamais un
 * filtre secondaire qu'on peut oublier de cocher.
 */
enum UsageClass: string
{
    case Residential = 'residential'; // Ménage
    case Business = 'business';
    case Event = 'event'; // Évènement

    public function label(): string
    {
        return match ($this) {
            self::Residential => 'Ménage',
            self::Business => 'Business',
            self::Event => 'Évènement',
        };
    }
}
