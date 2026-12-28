<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Booking
 */
class BookingResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $viewerId = $request->user()?->id;
        // Même règle que la messagerie : les numéros ne se voient qu'après acceptation.
        $phonesVisible = in_array($this->status, [BookingStatus::Accepted, BookingStatus::Completed], true);

        return [
            'id' => $this->id,
            // Le client la présente à l'arrivée : le propriétaire ne la connaît pas d'avance.
            'reference' => $viewerId === $this->seeker_id ? $this->reference : null,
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
            'listing' => $this->whenLoaded('listing', fn () => ApplicationListingSummary::from($this->listing)),
            'owner' => $this->whenLoaded('listing', fn () => $this->party($this->listing->owner, $phonesVisible)),
            'seeker' => $this->whenLoaded('seeker', fn () => $this->party($this->seeker, $phonesVisible)),
            'reviewed_by_me' => $this->whenLoaded('reviews', fn () => $this->reviews->contains('reviewer_id', $viewerId)),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }

    /** @return array{id: int, display_name: string, identity_verified: bool, phone: string|null} */
    private function party(User $user, bool $phoneVisible): array
    {
        return [
            'id' => $user->id,
            'display_name' => $user->publicName(),
            'identity_verified' => $user->identity_verified,
            'phone' => $phoneVisible ? $user->phone : null,
        ];
    }
}
