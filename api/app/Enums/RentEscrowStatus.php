<?php

namespace App\Enums;

/** Tome II §3.5 : le loyer n'est débloqué qu'après confirmation de la remise des clés. */
enum RentEscrowStatus: string
{
    case Pending = 'pending';
    case Held = 'held';
    case Released = 'released';
}
