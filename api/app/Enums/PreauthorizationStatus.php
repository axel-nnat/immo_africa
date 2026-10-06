<?php

declare(strict_types=1);

namespace App\Enums;

enum PreauthorizationStatus: string
{
    case Pending = 'pending';
    case Confirmed = 'confirmed';
    case Declined = 'declined';
    case Captured = 'captured';
    case Voided = 'voided';
    case VoidFailed = 'void_failed';
}
