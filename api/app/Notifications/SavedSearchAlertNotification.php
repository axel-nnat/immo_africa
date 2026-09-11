<?php

namespace App\Notifications;

use App\Models\SavedSearch;
use App\Notifications\Channels\SmsChannel;
use Illuminate\Notifications\Notification;

/**
 * Étape 3, Lot 3B (Tome III 1.3). Envoyée via $user->notify(...) — au
 * moment de l'envoi, l'utilisateur existe forcément déjà (une alerte
 * appartient à un compte connecté), donc pas besoin de
 * Notification::route() comme pour l'OTP. Requiert
 * User::routeNotificationForSms() (ajouté à ce lot).
 *
 * Canal push volontairement absent de via() : stub, Étape 4
 * (docs/decisions/0022, point 1) — le log correspondant est émis par
 * SavedSearchMatchingService, pas ici.
 */
class SavedSearchAlertNotification extends Notification
{
    /**
     * @param  array  $sample  Échantillon de résultats (ListingSearchResource résolues)
     */
    public function __construct(
        private readonly SavedSearch $savedSearch,
        private readonly int $totalMatches,
        private readonly array $sample,
    ) {}

    /**
     * @return array<int, class-string>
     */
    public function via(mixed $notifiable): array
    {
        return [SmsChannel::class];
    }

    public function toSms(mixed $notifiable): string
    {
        $count = $this->totalMatches;
        $label = $count > 1 ? "{$count} nouvelles annonces correspondent" : 'Une nouvelle annonce correspond';

        return sprintf(
            "ImmoAfrica : %s à votre alerte « %s ». Consultez l'application pour les voir.",
            $label,
            $this->savedSearch->name,
        );
    }
}
