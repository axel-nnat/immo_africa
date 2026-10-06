<?php

namespace App\Services\Commission;

use App\Models\User;

/** Ce qu'il faut savoir pour commissionner une transaction : quel agent, sur quelle base, à quel taux. */
final readonly class CommissionContext
{
    public function __construct(
        public User $agent,
        public int $base,
        public CommissionRate $rate,
    ) {}
}
