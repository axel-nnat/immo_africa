<?php

declare(strict_types=1);

namespace App\Services\Bookings;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Listing;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

final class BookingAvailability
{
    public function isAvailable(Listing $listing, CarbonImmutable $start, CarbonImmutable $end): bool
    {
        return ! $this->overlappingQuery($listing, $start, $end)->exists();
    }

    /**
     * @return Collection<int, Booking>
     */
    public function overlappingBookings(Listing $listing, CarbonImmutable $start, CarbonImmutable $end): Collection
    {
        return $this->overlappingQuery($listing, $start, $end)
            ->orderBy('start_at')
            ->get(['id', 'start_at', 'end_at']);
    }

    /**
     * @return Builder<Booking>
     */
    private function overlappingQuery(Listing $listing, CarbonImmutable $start, CarbonImmutable $end): Builder
    {
        return Booking::query()
            ->where('listing_id', $listing->getKey())
            ->whereIn('status', array_map(
                static fn (BookingStatus $status): string => $status->value,
                BookingStatus::dateBlocking(),
            ))
            ->where('start_at', '<', $end)
            ->where('end_at', '>', $start);
    }
}
