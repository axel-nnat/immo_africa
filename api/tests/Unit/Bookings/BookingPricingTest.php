<?php

declare(strict_types=1);

use App\Services\Bookings\BookingPricing;
use App\Services\Commission\CommissionCalculator;

beforeEach(function () {
    $this->pricing = new BookingPricing(new CommissionCalculator);
});

it('calculates the reservation subtotal and separate seeker and owner fees', function () {
    $quote = $this->pricing->quote(10000, 2);

    expect($quote->unitPrice)->toBe(10000)
        ->and($quote->units)->toBe(2)
        ->and($quote->subtotal)->toBe(20000)
        ->and($quote->seekerFeeRateBasisPoints)->toBe(300)
        ->and($quote->seekerFee)->toBe(600)
        ->and($quote->ownerFeeRateBasisPoints)->toBe(700)
        ->and($quote->ownerFee)->toBe(1400)
        ->and($quote->totalPayable)->toBe(20600)
        ->and($quote->ownerNet)->toBe(18600);
});

it('uses the configured five-franc rounding rule for each fee', function () {
    $quote = $this->pricing->quote(250, 1);

    expect($quote->seekerFee)->toBe(10)
        ->and($quote->ownerFee)->toBe(20);
});

it('rejects non-positive prices and durations', function (int $price, int $units) {
    $this->pricing->quote($price, $units);
})->with([
    'zero price' => [0, 1],
    'negative price' => [-1, 1],
    'zero duration' => [1, 0],
    'negative duration' => [1, -1],
])->throws(InvalidArgumentException::class);

it('rejects a subtotal that overflows integer arithmetic', function () {
    $this->pricing->quote(PHP_INT_MAX, 2);
})->throws(InvalidArgumentException::class);
