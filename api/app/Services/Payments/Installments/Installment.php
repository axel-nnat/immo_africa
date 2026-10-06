<?php

namespace App\Services\Payments\Installments;

use DateTimeImmutable;

final readonly class Installment
{
    public function __construct(
        // Rang du versement, à partir de 1.
        public int $index,
        public int $amount,
        public DateTimeImmutable $dueOn,
    ) {}
}
