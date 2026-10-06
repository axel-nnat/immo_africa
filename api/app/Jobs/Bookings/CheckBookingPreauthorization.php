<?php

declare(strict_types=1);

namespace App\Jobs\Bookings;

use App\Contracts\PreauthorizationGateway;
use App\Enums\BookingStatus;
use App\Enums\PreauthorizationStatus;
use App\Events\PreauthorizationConfirmed;
use App\Events\PreauthorizationFailed;
use App\Models\Booking;
use App\Models\BookingPreauthorization;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class CheckBookingPreauthorization implements ShouldQueue
{
    use Queueable;

    public function __construct(public readonly int $preauthorizationId) {}

    public function handle(PreauthorizationGateway $gateway): void
    {
        $preauthorization = BookingPreauthorization::query()->findOrFail($this->preauthorizationId);
        if ($preauthorization->status !== PreauthorizationStatus::Pending) {
            return;
        }

        $result = $gateway->checkStatus($preauthorization->reference);
        $preauthorization->update([
            'status' => $result->status,
            'last_checked_at' => now(),
        ]);

        $booking = Booking::query()->findOrFail($preauthorization->booking_id);
        if ($booking->status !== BookingStatus::Requested) {
            return;
        }

        if ($result->status === PreauthorizationStatus::Confirmed) {
            PreauthorizationConfirmed::dispatch($booking);
        } elseif ($result->status === PreauthorizationStatus::Declined) {
            PreauthorizationFailed::dispatch($booking);
        }
    }
}
