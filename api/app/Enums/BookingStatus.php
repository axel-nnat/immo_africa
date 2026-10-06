<?php

declare(strict_types=1);

namespace App\Enums;

enum BookingStatus: string
{
    case Requested = 'requested';
    case Preauthorized = 'preauthorized';
    case PaymentFailed = 'payment_failed';
    case Accepted = 'accepted';
    case Declined = 'declined';
    case AutoDeclined = 'auto_declined';
    case Cancelled = 'cancelled';
    case Completed = 'completed';

    /** @return list<self> */
    public static function dateBlocking(): array
    {
        return [self::Requested, self::Preauthorized, self::Accepted];
    }

    public function isFinal(): bool
    {
        return in_array($this, [
            self::PaymentFailed,
            self::Declined,
            self::AutoDeclined,
            self::Cancelled,
            self::Completed,
        ], true);
    }
}
