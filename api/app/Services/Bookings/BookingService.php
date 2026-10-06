<?php

declare(strict_types=1);

namespace App\Services\Bookings;

use App\Enums\BookingStatus;
use App\Enums\ListingStatus;
use App\Enums\PricePeriod;
use App\Enums\UsageClass;
use App\Exceptions\BookingUnavailableException;
use App\Jobs\Bookings\AuthorizeBookingPrepayment;
use App\Models\Booking;
use App\Models\BookingStatusHistory;
use App\Models\Listing;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class BookingService
{
    public function __construct(
        private readonly BookingAvailability $availability,
        private readonly BookingPricing $pricing,
    ) {}

    public function request(
        User $seeker,
        int $listingId,
        string $startAt,
        string $endAt,
        ?int $guestsCount,
        string $idempotencyKey,
    ): Booking {
        return DB::transaction(function () use ($seeker, $listingId, $startAt, $endAt, $guestsCount, $idempotencyKey): Booking {
            User::query()->whereKey($seeker->getKey())->lockForUpdate()->firstOrFail();

            $existing = Booking::query()
                ->where('seeker_id', $seeker->getKey())
                ->where('idempotency_key', $idempotencyKey)
                ->first();

            if ($existing !== null) {
                if (! $this->matchesRequest($existing, $listingId, $startAt, $endAt, $guestsCount)) {
                    throw new BookingUnavailableException('Cette clé d’idempotence a déjà été utilisée pour une autre demande.');
                }

                return $existing;
            }

            if (Booking::query()
                ->where('seeker_id', $seeker->getKey())
                ->where('status', BookingStatus::Completed->value)
                ->where('completed_at', '<=', now()->subDays((int) config('bookings.review_deadline_days', 7)))
                ->whereDoesntHave('reviews', fn ($reviews) => $reviews->where('reviewer_id', $seeker->getKey()))
                ->exists()) {
                throw new BookingUnavailableException('Un avis est en attente depuis plus de 7 jours. Publiez-le avant une nouvelle réservation.');
            }

            $listing = Listing::query()->whereKey($listingId)->lockForUpdate()->firstOrFail();

            if ($listing->status !== ListingStatus::Published
                || $listing->usage_class !== UsageClass::Event
                || $listing->price_period !== PricePeriod::Day) {
                throw new BookingUnavailableException('Cette annonce n’est pas ouverte aux réservations courte durée.');
            }

            if ((int) $listing->owner_id === (int) $seeker->getKey()) {
                throw new BookingUnavailableException('Tu ne peux pas réserver ta propre annonce.');
            }

            $timezone = (string) config('bookings.timezone', 'Africa/Douala');
            $start = CarbonImmutable::parse($startAt, $timezone)->setTimezone($timezone)->startOfDay();
            $end = CarbonImmutable::parse($endAt, $timezone)->setTimezone($timezone)->startOfDay();
            $minimumDate = CarbonImmutable::now($timezone)
                ->startOfDay()
                ->addDays((int) config('bookings.minimum_advance_days', 2));

            if ($start->lt($minimumDate) || $end->lte($start)) {
                throw new BookingUnavailableException('Les dates sont invalides ou le séjour commence trop tôt.');
            }

            $units = (int) $start->diffInDays($end);
            if ($units > (int) config('bookings.maximum_stay_days', 30)) {
                throw new BookingUnavailableException('La durée dépasse la limite autorisée.');
            }

            if (! $this->availability->isAvailable($listing, $start, $end)) {
                throw new BookingUnavailableException('Les dates demandées ne sont plus disponibles.');
            }

            $price = $this->pricing->quote((int) $listing->price, $units);
            $responseHours = (int) config('bookings.response_hours', 24);

            $booking = Booking::query()->create([
                'reference' => 'IA-'.Str::upper(Str::random(12)),
                'listing_id' => $listing->getKey(),
                'seeker_id' => $seeker->getKey(),
                'status' => BookingStatus::Requested,
                'start_at' => $start->toDateTimeString(),
                'end_at' => $end->toDateTimeString(),
                'guests_count' => $guestsCount,
                'units' => $units,
                'unit_price_amount' => $price->unitPrice,
                'subtotal_amount' => $price->subtotal,
                'seeker_fee_amount' => $price->seekerFee,
                'owner_fee_amount' => $price->ownerFee,
                'total_amount' => $price->totalPayable,
                'owner_net_amount' => $price->ownerNet,
                'seeker_fee_rate_basis_points' => $price->seekerFeeRateBasisPoints,
                'owner_fee_rate_basis_points' => $price->ownerFeeRateBasisPoints,
                'response_hours' => $responseHours,
                'response_due_at' => null,
                'idempotency_key' => $idempotencyKey,
            ]);

            BookingStatusHistory::query()->create([
                'booking_id' => $booking->getKey(),
                'from_status' => null,
                'to_status' => BookingStatus::Requested->value,
                'actor_id' => $seeker->getKey(),
                'metadata' => ['source' => 'booking_request'],
            ]);

            AuthorizeBookingPrepayment::dispatch((int) $booking->getKey())->afterCommit();

            return $booking->refresh();
        }, attempts: 3);
    }

    private function matchesRequest(
        Booking $booking,
        int $listingId,
        string $startAt,
        string $endAt,
        ?int $guestsCount,
    ): bool {
        $timezone = (string) config('bookings.timezone', 'Africa/Douala');
        $start = CarbonImmutable::parse($startAt, $timezone)->setTimezone($timezone)->startOfDay();
        $end = CarbonImmutable::parse($endAt, $timezone)->setTimezone($timezone)->startOfDay();

        return (int) $booking->listing_id === $listingId
            && $booking->start_at->toDateString() === $start->toDateString()
            && $booking->end_at->toDateString() === $end->toDateString()
            && $booking->guests_count === $guestsCount;
    }
}
