<?php

namespace App\Enums;

enum CommissionStatus: string
{
    // Calculée, mais pas encore exigible (la transaction n'est pas définitivement acquise).
    case Accrued = 'accrued';
    // Exigible : la transaction est acquise (ex. remise des clés confirmée).
    case Released = 'released';
    // Versée à l'agent (lecture A uniquement).
    case PaidOut = 'paid_out';
    case Cancelled = 'cancelled';

    /** @return list<CommissionStatus> */
    public function allowedNext(): array
    {
        return match ($this) {
            self::Accrued => [self::Released, self::Cancelled],
            self::Released => [self::PaidOut, self::Cancelled],
            self::PaidOut, self::Cancelled => [],
        };
    }

    public function canTransitionTo(self $next): bool
    {
        return in_array($next, $this->allowedNext(), true);
    }
}
