<?php

declare(strict_types=1);

namespace App\Observers;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Services\Chat\PhoneVisibilityService;

/**
 * Révèle les numéros quand la machine à états confirme l'acceptation.
 *
 * Synchrone (pas de file) : la mise à jour d'un timestamp n'est pas un
 * traitement "lourd" au sens de la Section C.2.
 */
class BookingObserver
{
    public function __construct(private readonly PhoneVisibilityService $phoneVisibility) {}

    public function updated(Booking $booking): void
    {
        if (! $booking->wasChanged('status')) {
            return;
        }

        if (($booking->getChanges()['status'] ?? null) !== BookingStatus::Accepted->value) {
            return;
        }

        $this->phoneVisibility->revealForListingAndSeeker($booking->listing_id, $booking->seeker_id);
    }
}
