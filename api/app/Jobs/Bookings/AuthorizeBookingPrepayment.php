<?php

declare(strict_types=1);

namespace App\Jobs\Bookings;

use App\Contracts\PreauthorizationGateway;
use App\Enums\PreauthorizationStatus;
use App\Events\PreauthorizationConfirmed;
use App\Events\PreauthorizationFailed;
use App\Models\Booking;
use App\Models\BookingPreauthorization;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class AuthorizeBookingPrepayment implements ShouldQueue
{
    use Queueable;

    public function __construct(public readonly int $bookingId) {}

    public function handle(PreauthorizationGateway $gateway): void
    {
        $booking = Booking::query()->findOrFail($this->bookingId);
        $result = $gateway->authorize($booking);
        $preauthorization = BookingPreauthorization::query()->updateOrCreate(
            ['booking_id' => $booking->getKey()],
            [
                'gateway' => 'simulated',
                'reference' => $result->reference,
                'status' => $result->status,
                'amount' => $booking->total_amount,
                'last_checked_at' => now(),
            ],
        );

        if ($result->status === PreauthorizationStatus::Confirmed) {
            PreauthorizationConfirmed::dispatch($booking->refresh());
        } elseif ($result->status === PreauthorizationStatus::Declined) {
            PreauthorizationFailed::dispatch($booking->refresh());
        }
    }
}
