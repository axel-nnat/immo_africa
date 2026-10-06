<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\Booking;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Booking
 */
class BookingResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'reference' => $this->reference,
            'listing_id' => $this->listing_id,
            'seeker_id' => $this->seeker_id,
            'status' => $this->status->value,
            'start_at' => $this->start_at->toIso8601String(),
            'end_at' => $this->end_at->toIso8601String(),
            'guests_count' => $this->guests_count,
            'price' => [
                'currency' => 'XAF',
                'units' => $this->units,
                'unit_price' => $this->unit_price_amount,
                'subtotal' => $this->subtotal_amount,
                'seeker_fee_rate_basis_points' => $this->seeker_fee_rate_basis_points,
                'seeker_fee' => $this->seeker_fee_amount,
                'owner_fee_rate_basis_points' => $this->owner_fee_rate_basis_points,
                'owner_fee' => $this->owner_fee_amount,
                'total_payable' => $this->total_amount,
                'owner_net' => $this->owner_net_amount,
                'agent_commission_included' => false,
            ],
            'response_due_at' => $this->response_due_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
