<?php

declare(strict_types=1);

namespace App\Exceptions;

use App\Enums\BookingStatus;
use Exception;

class InvalidBookingTransitionException extends Exception
{
    public function __construct(
        public readonly int $bookingId,
        public readonly BookingStatus $from,
        public readonly BookingStatus $to,
    ) {
        parent::__construct(sprintf(
            'Transition refusée pour la réservation #%d : %s → %s.',
            $bookingId,
            $from->value,
            $to->value,
        ));
    }
}
