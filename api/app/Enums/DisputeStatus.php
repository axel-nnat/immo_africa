<?php

namespace App\Enums;

enum DisputeStatus: string
{
    case Open = 'open';
    case InProgress = 'in_progress';
    case Resolved = 'resolved';
    case Escalated = 'escalated';

    public function isActive(): bool
    {
        return in_array($this, [self::Open, self::InProgress, self::Escalated], true);
    }
}
