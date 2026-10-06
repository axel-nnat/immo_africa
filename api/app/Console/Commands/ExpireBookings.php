<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Enums\BookingStatus;
use App\Enums\PreauthorizationStatus;
use App\Jobs\Bookings\CheckBookingPreauthorization;
use App\Models\Booking;
use App\Models\BookingPreauthorization;
use App\Services\Bookings\BookingResponseService;
use App\Services\Bookings\BookingStateMachine;
use Illuminate\Console\Command;

class ExpireBookings extends Command
{
    protected $signature = 'bookings:expire';

    protected $description = 'Expire les demandes de réservation et auto-refuse les réservations sans réponse.';

    public function handle(BookingResponseService $responses, BookingStateMachine $stateMachine): int
    {
        $authorizationCutoff = now()->subMinutes((int) config('bookings.preauthorization_timeout_minutes', 15));
        $checked = 0;

        BookingPreauthorization::query()
            ->where('status', PreauthorizationStatus::Pending->value)
            ->whereHas('booking', fn ($query) => $query->where('created_at', '>', $authorizationCutoff))
            ->orderBy('id')
            ->chunkById(100, function ($authorizations) use (&$checked): void {
                foreach ($authorizations as $authorization) {
                    CheckBookingPreauthorization::dispatch((int) $authorization->getKey());
                    $checked++;
                }
            });

        Booking::query()
            ->where('status', BookingStatus::Requested->value)
            ->where('created_at', '<=', $authorizationCutoff)
            ->orderBy('id')
            ->chunkById(100, function ($bookings) use ($responses, $stateMachine, &$checked): void {
                foreach ($bookings as $booking) {
                    $preauthorization = BookingPreauthorization::query()
                        ->where('booking_id', $booking->getKey())
                        ->first();

                    if ($preauthorization !== null) {
                        $responses->voidPreauthorization($booking);
                    }

                    if ($booking->fresh()->status === BookingStatus::Requested) {
                        $stateMachine->transition($booking, BookingStatus::PaymentFailed);
                    }
                    $checked++;
                }
            });

        Booking::query()
            ->where('status', BookingStatus::Preauthorized->value)
            ->whereNotNull('response_due_at')
            ->where('response_due_at', '<=', now())
            ->orderBy('id')
            ->chunkById(100, function ($bookings) use ($responses, $stateMachine, &$checked): void {
                foreach ($bookings as $booking) {
                    $responses->voidPreauthorization($booking);
                    if ($booking->fresh()->status === BookingStatus::Preauthorized) {
                        $stateMachine->transition($booking, BookingStatus::AutoDeclined);
                    }
                    $checked++;
                }
            });

        BookingPreauthorization::query()
            ->where('status', PreauthorizationStatus::VoidFailed->value)
            ->orderBy('id')
            ->chunkById(100, function ($authorizations) use ($responses, &$checked): void {
                foreach ($authorizations as $authorization) {
                    $booking = Booking::query()->findOrFail($authorization->booking_id);
                    $responses->voidPreauthorization($booking);
                    $checked++;
                }
            });

        $this->info("Réservations et préautorisations vérifiées : {$checked}.");

        return self::SUCCESS;
    }
}
