<?php

namespace App\Services\Commission;

use InvalidArgumentException;

/**
 * Calcule la commission d'une transaction. Service pur : arithmétique entière uniquement,
 * arrondi au multiple le plus proche de 5 FCFA (moitié vers le haut), sans biais systématique.
 */
final class CommissionCalculator
{
    public function __construct(private readonly int $amountMultiple = 5) {}

    public static function fromConfig(): self
    {
        return new self((int) config('commission.amount_multiple', 5));
    }

    public function compute(int $base, CommissionRate $rate): Commission
    {
        if ($base <= 0) {
            throw new InvalidArgumentException('La base de calcul de la commission doit être strictement positive.');
        }

        // commission exacte = base × pb / 10 000 ; arrondie au multiple le plus proche, en entiers.
        $step = $this->amountMultiple * 10000;
        $amount = intdiv($base * $rate->basisPoints + intdiv($step, 2), $step) * $this->amountMultiple;

        // Garde-fou : la commission ne peut jamais dépasser la base (cas de bases minuscules).
        return new Commission($base, $rate->basisPoints, min($amount, $base));
    }
}
