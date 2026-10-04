<?php

declare(strict_types=1);

namespace App\Enums;

enum ListingModerationDecision: string
{
    case Approve = 'approve';
    case Reject = 'reject';
    case RequestCorrection = 'request_correction';

    public function resultingStatus(): ListingStatus
    {
        return match ($this) {
            self::Approve => ListingStatus::Published,
            self::Reject => ListingStatus::Rejected,
            self::RequestCorrection => ListingStatus::Draft,
        };
    }
}
