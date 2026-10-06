<?php

declare(strict_types=1);

namespace App\Events;

use App\Models\Booking;
use Illuminate\Foundation\Events\Dispatchable;

final readonly class PreauthorizationConfirmed
{
    use Dispatchable;

    public function __construct(public Booking $booking) {}
}
