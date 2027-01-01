<?php

namespace App\Http\Resources;

use App\Models\Listing;
use App\Services\Listings\ListingLocationFormatter;
use App\Support\ApproximatePosition;
use App\Support\ListingDetails;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Listing
 */
class ListingResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $resource = [
            'id' => $this->id,
            'owner_id' => $this->owner_id,

            'usage_class' => $this->usage_class->value,
            'usage_class_label' => $this->usage_class->label(),
            'property_type' => $this->property_type,
            'price_period' => $this->price_period->value,
            'status' => $this->status->value,
            'status_label' => $this->status->label(),

            'title' => $this->title,
            'description' => $this->description,

            'price' => $this->price,
            'charges' => $this->charges,
            'deposit_amount' => $this->deposit_amount,
            'surface_m2' => $this->surface_m2,

            'city' => $this->city,
            'neighborhood' => $this->neighborhood,
            'landmark' => $this->landmark,
            'display_location' => app(ListingLocationFormatter::class)->format(
                $this->landmark,
                $this->neighborhood,
                $this->city,
            ),
            'lat' => ApproximatePosition::round($this->lat),
            'lng' => ApproximatePosition::round($this->lng),

            'amenities' => $this->amenities ?? [],
            'photo_urls' => $this->photo_urls ?? [],
            // Visite virtuelle 360° (une photo panoramique par pièce).
            'panoramas' => $this->panoramas ?? [],
            'has_tour' => count($this->panoramas ?? []) > 0,
            'details' => ListingDetails::clean($this->details),
            'available_from' => $this->available_from?->toDateString(),
            // « Prix en baisse » pendant 14 jours, avec l'ancien prix barré.
            'previous_price' => $this->price_lowered_at !== null && $this->price_lowered_at->gt(now()->subDays(14)) ? $this->previous_price : null,
            'rented_at' => $this->rented_at?->toIso8601String(),

            // Caches recalculés par des services dédiés (Lot 2C / 2D) —
            // null tant que ces lots ne sont pas branchés.
            'indice_immoafrica' => $this->indice_immoafrica,
            'boosted_until' => $this->boosted_until,

            'published_at' => $this->published_at,
            'expires_at' => $this->expires_at,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,

            // Jamais le nom complet ni le téléphone : la fiche est publique.
            'owner' => $this->whenLoaded('owner', fn (): array => [
                'display_name' => $this->owner->publicName(),
                'identity_verified' => $this->owner->identity_verified,
            ]),
        ];

        $viewer = $request->user('sanctum');
        $isOwner = $viewer !== null && (int) $viewer->getKey() === (int) $this->owner_id;

        // Position exacte réservée au propriétaire et à la modération.
        if ($isOwner || ($viewer !== null && $viewer->can('access-admin'))) {
            $resource['lat'] = $this->lat;
            $resource['lng'] = $this->lng;
        }

        if ($viewer !== null && $viewer->can('access-admin')) {
            return [
                ...$resource,
                'risk_score' => $this->risk_score,
                'moderation_submitted_at' => $this->moderation_submitted_at?->toIso8601String(),
                'moderation_decided_at' => $this->moderation_decided_at?->toIso8601String(),
                'moderation_reason_code' => $this->moderation_reason_code,
                'moderation_message' => $this->moderation_message,
                'owner_contact' => $this->ownerContact === null ? null : [
                    'id' => $this->ownerContact->id,
                    'name' => $this->ownerContact->name,
                    'phone' => $this->ownerContact->phone,
                ],
            ];
        }

        if ($isOwner) {
            return [
                ...$resource,
                'moderation_reason_code' => $this->moderation_reason_code,
                'moderation_message' => $this->moderation_message,
            ];
        }

        return $resource;
    }
}
