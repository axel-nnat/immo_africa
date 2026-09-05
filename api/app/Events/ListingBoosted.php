<?php

namespace App\Events;

use App\Models\BoostOrder;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Notification ciblée par quartier (Tome III 1.2) — canal réel branché à
 * l'Étape 4 (interface NotificationChannel). Stub minimal ici, même
 * principe que les mocks OCR/antivirus de l'Étape 1 (docs/decisions/0012).
 */
class ListingBoosted
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public readonly BoostOrder $boostOrder,
    ) {}
}
