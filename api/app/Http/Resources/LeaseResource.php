<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class LeaseResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'application_id' => $this->application_id,
            'listing_id' => $this->listing_id,
            'tenant_id' => $this->tenant_id,
            'landlord_id' => $this->landlord_id,
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'monthly_rent' => (int) $this->monthly_rent,
            'monthly_charges' => $this->monthly_charges !== null ? (int) $this->monthly_charges : null,
            'deposit_amount' => (int) $this->deposit_amount,
            'starts_at' => $this->starts_at?->toDateString(),
            'ends_at' => $this->ends_at?->toDateString(),
            'duration_months' => $this->duration_months,
            'tenant_notice_days' => $this->tenant_notice_days,
            'landlord_notice_days' => $this->landlord_notice_days,
            'deposit_status' => $this->deposit_status->value,
            'first_rent_status' => $this->first_rent_status->value,
            'keys_handed_over_at' => $this->keys_handed_over_at?->toIso8601String(),
            'signed_at' => $this->signed_at?->toIso8601String(),
            'pdf_download_path' => "/api/v1/leases/{$this->id}/pdf",
        ];
    }
}
