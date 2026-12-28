<?php

namespace App\Enums;

enum PaymentPurpose: string
{
    case Deposit = 'deposit';
    case FirstRent = 'first_rent';
    case MonthlyRent = 'monthly_rent';
    case DossierFee = 'dossier_fee';
    case LeaseDraftingFee = 'lease_drafting_fee';
    case Booking = 'booking';
    case Boost = 'boost';

    /** Libellé clair, sans jargon, affiché à l'utilisateur et envoyé à CinetPay. */
    public function label(): string
    {
        return match ($this) {
            self::Deposit => 'Caution de location',
            self::FirstRent => 'Premier loyer',
            self::MonthlyRent => 'Loyer mensuel',
            self::DossierFee => 'Frais de dossier',
            self::LeaseDraftingFee => 'Redaction du bail',
            self::Booking => 'Reservation',
            self::Boost => 'Mise en avant',
        };
    }
}
