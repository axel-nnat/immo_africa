<?php

namespace App\Enums;

/**
 * Grille de boost. Le Tome III (1.7) ne donne que les deux bornes :
 * « 500 FCFA pour trois jours à 3 000 FCFA pour un mois ». Les deux
 * paliers intermédiaires sont une proposition de ce lot, pas une donnée
 * d'origine — signalé explicitement (docs/decisions/0018), à ajuster
 * librement.
 */
enum BoostPlan: string
{
    case ThreeDays = 'three_days';
    case OneWeek = 'one_week';
    case TwoWeeks = 'two_weeks';
    case OneMonth = 'one_month';

    public function durationDays(): int
    {
        return match ($this) {
            self::ThreeDays => 3,
            self::OneWeek => 7,
            self::TwoWeeks => 15,
            self::OneMonth => 30,
        };
    }

    public function amountFcfa(): int
    {
        return match ($this) {
            self::ThreeDays => 500,
            self::OneWeek => 1000,
            self::TwoWeeks => 1800,
            self::OneMonth => 3000,
        };
    }

    public function label(): string
    {
        return sprintf(
            '%d jours / %s FCFA',
            $this->durationDays(),
            number_format($this->amountFcfa(), 0, ',', ' '),
        );
    }
}
