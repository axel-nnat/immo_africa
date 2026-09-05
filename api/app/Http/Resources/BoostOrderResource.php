<?php

namespace App\Http\Resources;

use App\Models\BoostOrder;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin BoostOrder
 */
class BoostOrderResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'listing_id' => $this->listing_id,
            'status' => $this->status->value,
            'duration_days' => $this->duration_days,
            'amount' => $this->amount,
            'starts_at' => $this->starts_at,
            'ends_at' => $this->ends_at,
        ];
    }
}
