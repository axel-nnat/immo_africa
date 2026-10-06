<?php

declare(strict_types=1);

namespace App\Data;

final readonly class BookingPrice
{
    public function __construct(
        public int $unitPrice,
        public int $units,
        public int $subtotal,
        public int $seekerFeeRateBasisPoints,
        public int $seekerFee,
        public int $ownerFeeRateBasisPoints,
        public int $ownerFee,
        public int $totalPayable,
        public int $ownerNet,
    ) {}
}
