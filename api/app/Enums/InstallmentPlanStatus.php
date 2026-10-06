<?php

namespace App\Enums;

enum InstallmentPlanStatus: string
{
    case Active = 'active';
    case Completed = 'completed';
    case Cancelled = 'cancelled';
}
