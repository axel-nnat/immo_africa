<?php

namespace App\Enums;

/**
 * Reflète l'enum MySQL `status` sur `boost_orders` (migration Étape 0,
 * confirmée intacte à la Décision 0013 — aucune colonne à ajouter).
 */
enum BoostOrderStatus: string
{
    case Pending = 'pending';
    case Active = 'active';
    case Expired = 'expired';
    case Cancelled = 'cancelled';
}
