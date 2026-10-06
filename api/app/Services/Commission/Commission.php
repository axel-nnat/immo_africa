<?php

namespace App\Services\Commission;

final readonly class Commission
{
    public function __construct(
        // Montant de la transaction sur lequel la commission est calculée (FCFA).
        public int $base,
        public int $basisPoints,
        // Montant de la commission (FCFA), multiple de 5.
        public int $amount,
    ) {}

    /** Ce qui reste après prélèvement de la commission. */
    public function remainder(): int
    {
        return $this->base - $this->amount;
    }
}
