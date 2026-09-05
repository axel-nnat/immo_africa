<?php

namespace App\Enums;

/**
 * Les 6 catégories d'inspection et leurs poids (Tome II 2.2). Les slugs
 * reprennent exactement ceux déjà fixés dans le commentaire de la
 * migration create_listing_evaluations_table (Étape 0) — ne pas les
 * traduire en anglais, ils sont déjà la source de vérité du projet.
 */
enum InspectionCategory: string
{
    case EmplacementQuartier = 'emplacement_quartier';
    case SecuriteSurveillance = 'securite_surveillance';
    case EtatBatiment = 'etat_batiment';
    case EquipementsServices = 'equipements_services';
    case EnvironnementCadreVie = 'environnement_cadre_vie';
    case AccessibiliteTransport = 'accessibilite_transport';

    public function label(): string
    {
        return match ($this) {
            self::EmplacementQuartier => 'Emplacement et quartier',
            self::SecuriteSurveillance => 'Sécurité et surveillance',
            self::EtatBatiment => 'État du bâtiment',
            self::EquipementsServices => 'Équipements et services',
            self::EnvironnementCadreVie => 'Environnement et cadre de vie',
            self::AccessibiliteTransport => 'Accessibilité et transport',
        };
    }

    /** Poids en % (Tome II 2.2). La somme des 6 doit toujours faire 100. */
    public function weight(): float
    {
        return match ($this) {
            self::EmplacementQuartier => 20.0,
            self::SecuriteSurveillance => 18.0,
            self::EtatBatiment => 20.0,
            self::EquipementsServices => 22.0,
            self::EnvironnementCadreVie => 10.0,
            self::AccessibiliteTransport => 10.0,
        };
    }

    public static function totalWeight(): float
    {
        return array_sum(array_map(
            static fn (self $category): float => $category->weight(),
            self::cases(),
        ));
    }
}
