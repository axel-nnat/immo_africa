<?php

namespace App\Http\Resources;

use App\Enums\ApplicationStatus;
use App\Models\Application;
use App\Services\Applications\ApplicationDocumentRequirements;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Vue candidat : c'est son dossier, il voit tout ce qu'il a fourni.
 * (Ne JAMAIS réutiliser cette resource côté propriétaire — voir
 * ApplicationOwnerResource.)
 *
 * @mixin Application
 */
class ApplicationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'listing_id' => $this->listing_id,
            'listing' => ApplicationListingSummary::from($this->listing),
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'is_diaspora' => (bool) $this->is_diaspora,
            'documents' => $this->documents,
            'guarantor_info' => $this->guarantor_info,
            'desired_start_date' => $this->desired_start_date?->toDateString(),
            'lease_duration_months' => $this->lease_duration_months,
            'security_deposit_months' => $this->security_deposit_months !== null
                ? (float) $this->security_deposit_months
                : null,
            'missing_documents' => $this->status === ApplicationStatus::UnderReview
                ? app(ApplicationDocumentRequirements::class)->validate($this->resource)
                : [],
            'submitted_at' => $this->submitted_at?->toIso8601String(),
            'owner_decided_at' => $this->owner_decided_at?->toIso8601String(),
            'decision_note' => $this->decision_note,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
