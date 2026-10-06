<?php

namespace App\Enums;

enum LeaseStatus: string
{
    case Active = 'active';
    case NoticeGiven = 'notice_given';
    case Terminated = 'terminated';
    case Disputed = 'disputed';

    public function label(): string
    {
        return match ($this) {
            self::Active => 'Actif',
            self::NoticeGiven => 'Préavis en cours',
            self::Terminated => 'Terminé',
            self::Disputed => 'En litige',
        };
    }
}
