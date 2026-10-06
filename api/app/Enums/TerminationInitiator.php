<?php

namespace App\Enums;

/** Tome II §3.7 : préavis d'un mois pour le locataire, trois mois pour le propriétaire. */
enum TerminationInitiator: string
{
    case Tenant = 'tenant';
    case Landlord = 'landlord';
}
