<?php

namespace App\Http\Resources;

use App\Models\Booking;
use App\Models\Conversation;
use App\Models\Dispute;
use App\Models\DisputeAudit;
use App\Models\Lease;
use App\Models\LeaseTermination;
use App\Models\Listing;
use App\Models\Payment;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Dispute */
class DisputeResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        /** @var Collection<int, DisputeAudit> $audits */
        $audits = $this->audits;

        return [
            'id' => $this->id,
            'disputable_type' => $this->disputable_type,
            'disputable_id' => $this->disputable_id,
            'claimant_id' => $this->claimant_id,
            'respondent_id' => $this->respondent_id,
            'mediator_id' => $this->mediator_id,
            'reason' => $this->reason,
            'status' => $this->status->value,
            'resolution_outcome' => $this->resolution_outcome,
            'retained_amount' => $this->retained_amount,
            'refund_amount' => $this->refundAmount(),
            'resolved_at' => $this->resolved_at?->toIso8601String(),
            'escalated_at' => $this->escalated_at?->toIso8601String(),
            'audits' => $this->whenLoaded('audits', fn () => $audits->map(fn (DisputeAudit $audit) => [
                'id' => $audit->id,
                'actor_id' => $audit->actor_id,
                'from_status' => $audit->from_status,
                'to_status' => $audit->to_status,
                'action' => $audit->action,
                'created_at' => $audit->created_at?->toIso8601String(),
            ])),
            'case_data' => $this->whenLoaded('disputable', fn () => $this->caseData()),
        ];
    }

    private function caseData(): array
    {
        if ($this->disputable instanceof LeaseTermination) {
            $termination = $this->disputable->loadMissing('lease.rentPayments');
            /** @var Lease $lease */
            $lease = $termination->lease;
            $messages = Conversation::query()
                ->where('listing_id', $lease->listing_id)
                ->where(function ($query) use ($lease): void {
                    $query->whereIn('participant_one_id', [$lease->tenant_id, $lease->landlord_id])
                        ->whereIn('participant_two_id', [$lease->tenant_id, $lease->landlord_id]);
                })
                ->with('messages')
                ->get()
                ->flatMap(fn (Conversation $conversation) => $conversation->messages)
                ->values();

            return [
                'lease_id' => $termination->lease_id,
                'messages' => $messages,
                'payments' => $lease->rentPayments,
                'move_out_photos' => $termination->move_out_photos,
            ];
        }

        if ($this->disputable instanceof Booking) {
            $booking = $this->disputable;
            /** @var Listing $listing */
            $listing = $booking->listing;
            $messages = Conversation::query()
                ->where('listing_id', $booking->listing_id)
                ->where(function ($query) use ($booking, $listing): void {
                    $query->whereIn('participant_one_id', [$booking->seeker_id, $listing->owner_id])
                        ->whereIn('participant_two_id', [$booking->seeker_id, $listing->owner_id]);
                })
                ->with('messages')
                ->get()
                ->flatMap(fn (Conversation $conversation) => $conversation->messages)
                ->values();
            $payments = Payment::query()
                ->where('payable_type', $booking->getMorphClass())
                ->where('payable_id', $booking->id)
                ->get();

            /** @var array<int, array<string, mixed>> $photos */
            $photos = $booking->dispute_evidence_photos ?? [];

            return [
                'booking_id' => $booking->id,
                'messages' => $messages,
                'payments' => $payments,
                'move_out_photos' => array_map(fn (array $photo) => [
                    'id' => $photo['id'] ?? null,
                    'original_name' => $photo['original_name'] ?? null,
                    'mime_type' => $photo['mime_type'] ?? null,
                    'size' => $photo['size'] ?? null,
                    'url' => $photo['url'] ?? null,
                ], $photos),
            ];
        }

        return [];
    }

    private function refundAmount(): ?int
    {
        if ($this->retained_amount === null || ! $this->disputable instanceof LeaseTermination) {
            return null;
        }

        /** @var Lease $lease */
        $lease = $this->disputable->lease;

        return max(0, (int) $lease->deposit_amount - (int) $this->retained_amount);
    }
}
