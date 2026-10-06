<?php

namespace App\Enums;

enum RentPaymentStatus: string
{
    case Due = 'due';
    case Paid = 'paid';
    case Late = 'late';

    public function label(): string
    {
        return match ($this) {
            self::Due => 'À échoir',
            self::Paid => 'Payé',
            self::Late => 'En retard',
        };
    }
}
