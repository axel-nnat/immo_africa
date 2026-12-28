<?php

namespace App\Http\Resources;

use App\Models\Application;
use App\Services\Applications\ApplicationDocumentRequirements;
use App\Services\Reliability\ReliabilityScoreService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Vue propriétaire — Tome II §3.4 : "les documents originaux ne sont jamais
 * divulgués : seul un score de fiabilité accompagne la candidature."
 * Ni `documents` ni `guarantor_info` ne doivent JAMAIS apparaître ici.
 *
 * @mixin Application
 */
class ApplicationOwnerResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $requirements = app(ApplicationDocumentRequirements::class);

        return [
            'id' => $this->id,
            'listing_id' => $this->listing_id,
            'listing' => ApplicationListingSummary::from($this->listing),
            'seeker' => [
                'id' => $this->seeker_id,
                'display_name' => $this->seeker->publicName(),
                'identity_verified' => $this->seeker->identity_verified,
            ],
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'seeker_reliability_score' => app(ReliabilityScoreService::class)->calculate($this->seeker),
            'is_diaspora' => (bool) $this->is_diaspora,
            'documents_complete' => $requirements->isComplete($this->resource),
            'guarantor_provided' => ! empty($this->guarantor_info['full_name'] ?? null),
            'desired_start_date' => $this->desired_start_date?->toDateString(),
            'lease_duration_months' => $this->lease_duration_months,
            'security_deposit_months' => $this->security_deposit_months !== null
                ? (float) $this->security_deposit_months
                : null,
            'submitted_at' => $this->submitted_at?->toIso8601String(),
            'owner_decided_at' => $this->owner_decided_at?->toIso8601String(),
            'decision_note' => $this->decision_note,
        ];
    }
}
