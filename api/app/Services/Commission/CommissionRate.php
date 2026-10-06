<?php

namespace App\Services\Commission;

use InvalidArgumentException;

/**
 * Taux de commission borné (3 à 5 % par défaut), exprimé en points de base (1 % = 100 pb)
 * pour ne jamais faire de calcul monétaire en virgule flottante. Deux décimales maximum.
 */
final readonly class CommissionRate
{
    private function __construct(public int $basisPoints) {}

    public static function fromPercent(float|int|string $percent, float $min = 3.0, float $max = 5.0): self
    {
        $value = (float) $percent;
        $basisPoints = (int) round($value * 100);

        if (abs($value * 100 - $basisPoints) > 1e-6) {
            throw new InvalidArgumentException('Le taux de commission accepte au plus deux décimales.');
        }

        if ($basisPoints < (int) round($min * 100) || $basisPoints > (int) round($max * 100)) {
            throw new InvalidArgumentException("Le taux de commission doit être compris entre {$min} % et {$max} %.");
        }

        return new self($basisPoints);
    }

    public static function fromConfig(float|int|string|null $percent = null): self
    {
        return self::fromPercent(
            $percent ?? config('commission.default_percent', 4),
            (float) config('commission.min_percent', 3),
            (float) config('commission.max_percent', 5),
        );
    }

    public function percent(): float
    {
        return $this->basisPoints / 100;
    }
}
