<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Services\Bookings\BookingStateMachine;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;

class CompleteBookings extends Command
{
    protected $signature = 'bookings:complete';

    protected $description = 'Termine les réservations acceptées dont le séjour est achevé.';

    public function handle(BookingStateMachine $stateMachine): int
    {
        $timezone = (string) config('bookings.timezone', 'Africa/Douala');
        [$hour, $minute] = array_map(
            'intval',
            explode(':', (string) config('bookings.completion_local_time', '12:00')),
        );
        $cutoff = CarbonImmutable::now($timezone)->setTime($hour, $minute);
        $completed = 0;

        Booking::query()
            ->where('status', BookingStatus::Accepted->value)
            ->where('end_at', '<=', $cutoff->toDateTimeString())
            ->orderBy('id')
            ->chunkById(100, function ($bookings) use ($stateMachine, &$completed): void {
                foreach ($bookings as $booking) {
                    if ($booking->status === BookingStatus::Accepted) {
                        $stateMachine->transition($booking, BookingStatus::Completed);
                        $completed++;
                    }
                }
            });

        $this->info("Réservations terminées : {$completed}.");

        return self::SUCCESS;
    }
}
