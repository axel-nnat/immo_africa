<?php

declare(strict_types=1);

namespace App\Services\Bookings;

use App\Data\BookingPrice;
use App\Services\Commission\CommissionCalculator;
use App\Services\Commission\CommissionRate;
use InvalidArgumentException;

final class BookingPricing
{
    public function __construct(private readonly CommissionCalculator $calculator) {}

    public function quote(int $unitPrice, int $units): BookingPrice
    {
        if ($unitPrice <= 0 || $units <= 0) {
            throw new InvalidArgumentException('Le prix et le nombre de jours doivent être strictement positifs.');
        }

        if ($unitPrice > intdiv(PHP_INT_MAX, $units)) {
            throw new InvalidArgumentException('Le montant total dépasse la capacité de calcul.');
        }

        $subtotal = $unitPrice * $units;
        $seekerRate = (int) config('bookings.seeker_fee_basis_points', 300);
        $ownerRate = (int) config('bookings.owner_fee_basis_points', 700);
        $seekerFee = $this->calculator->compute(
            $subtotal,
            CommissionRate::fromPercent($seekerRate / 100, 0, 100),
        )->amount;
        $ownerFee = $this->calculator->compute(
            $subtotal,
            CommissionRate::fromPercent($ownerRate / 100, 0, 100),
        )->amount;

        return new BookingPrice(
            unitPrice: $unitPrice,
            units: $units,
            subtotal: $subtotal,
            seekerFeeRateBasisPoints: $seekerRate,
            seekerFee: $seekerFee,
            ownerFeeRateBasisPoints: $ownerRate,
            ownerFee: $ownerFee,
            totalPayable: $subtotal + $seekerFee,
            ownerNet: $subtotal - $ownerFee,
        );
    }
}
