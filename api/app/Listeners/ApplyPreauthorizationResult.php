<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Enums\BookingStatus;
use App\Events\PreauthorizationConfirmed;
use App\Events\PreauthorizationFailed;
use App\Services\Bookings\BookingStateMachine;
use Illuminate\Events\Dispatcher;

final class ApplyPreauthorizationResult
{
    public function __construct(private readonly BookingStateMachine $stateMachine) {}

    public function confirmed(PreauthorizationConfirmed $event): void
    {
        if ($event->booking->status === BookingStatus::Requested) {
            $this->stateMachine->transition($event->booking, BookingStatus::Preauthorized);
        }
    }

    public function failed(PreauthorizationFailed $event): void
    {
        if ($event->booking->status === BookingStatus::Requested) {
            $this->stateMachine->transition($event->booking, BookingStatus::PaymentFailed);
        }
    }

    public function subscribe(Dispatcher $events): void
    {
        $events->listen(PreauthorizationConfirmed::class, [self::class, 'confirmed']);
        $events->listen(PreauthorizationFailed::class, [self::class, 'failed']);
    }
}
