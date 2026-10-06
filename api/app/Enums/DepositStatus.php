<?php

namespace App\Enums;

/**
 * Tome II §3.5 : la caution reste bloquée pendant toute la durée du bail,
 * sans accès possible pour le propriétaire. Volontairement, aucune valeur
 * ne permet un retour à "pending" une fois "held" — voir EscrowService,
 * qui n'expose d'ailleurs aucune méthode de libération avant le Lot 5C
 * (fin de bail).
 */
enum DepositStatus: string
{
    case Pending = 'pending';
    case Held = 'held';
    case Returned = 'returned';
}
