<?php

namespace App\Http\Resources;

use App\Models\Listing;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Listing
 */
class ListingResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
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
            'lat' => $this->lat,
            'lng' => $this->lng,

            'amenities' => $this->amenities ?? [],
            'photo_urls' => $this->photo_urls ?? [],

            // Caches recalculés par des services dédiés (Lot 2C / 2D) —
            // null tant que ces lots ne sont pas branchés.
            'indice_immoafrica' => $this->indice_immoafrica,
            'risk_score' => $this->risk_score,
            'boosted_until' => $this->boosted_until,

            'published_at' => $this->published_at,
            'expires_at' => $this->expires_at,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
