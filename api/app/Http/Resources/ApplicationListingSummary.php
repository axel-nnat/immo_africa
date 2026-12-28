<?php

namespace App\Http\Resources;

use App\Models\Listing;

/**
 * Rappel de l'annonce affiché à côté d'un dossier : uniquement des données
 * déjà publiques sur la fiche.
 */
final class ApplicationListingSummary
{
    /**
     * @return array<string, mixed>|null null si l'annonce a été supprimée depuis.
     */
    public static function from(?Listing $listing): ?array
    {
        if ($listing === null) {
            return null;
        }

        return [
            'id' => $listing->id,
            'owner_id' => $listing->owner_id,
            'status' => $listing->status->value,
            'title' => $listing->title,
            'neighborhood' => $listing->neighborhood,
            'city' => $listing->city,
            'price' => $listing->price,
            'charges' => $listing->charges,
            'photo_url' => collect($listing->photo_urls)->pluck('medium_url')->filter()->first(),
        ];
    }
}
