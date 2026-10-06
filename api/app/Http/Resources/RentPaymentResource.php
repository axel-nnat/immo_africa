<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RentPaymentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'lease_id' => $this->lease_id,
            'month_number' => $this->month_number,
            'due_date' => $this->due_date?->toDateString(),
            'rent_amount' => (int) $this->rent_amount,
            'charges_amount' => $this->charges_amount !== null ? (int) $this->charges_amount : null,
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'paid_at' => $this->paid_at?->toIso8601String(),
            'quittance_download_path' => $this->quittance_pdf_path ? "/api/v1/rent-payments/{$this->id}/quittance" : null,
        ];
    }
}
