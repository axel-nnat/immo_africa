<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Position publique d'un bien : arrondie à 3 décimales (environ 100 m), pour
 * situer le quartier sans révéler l'adresse exacte à un visiteur.
 */
final class ApproximatePosition
{
    private const DECIMALS = 3;

    public static function round(float|int|string|null $coordinate): ?float
    {
        return $coordinate === null ? null : round((float) $coordinate, self::DECIMALS);
    }
}
