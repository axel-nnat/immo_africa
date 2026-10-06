<?php

namespace App\Enums;

enum DepositReturnStatus: string
{
    case Pending = 'pending';
    case Returned = 'returned';
    case Disputed = 'disputed'; // médiation réelle = Étape 12, ici juste un état
}
