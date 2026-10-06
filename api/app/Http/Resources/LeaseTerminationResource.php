<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class LeaseTerminationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'lease_id' => $this->lease_id,
            'initiated_by' => $this->initiated_by->value,
            'notice_given_at' => $this->notice_given_at?->toIso8601String(),
            'effective_date' => $this->effective_date?->toDateString(),
            'move_out_photos' => $this->move_out_photos,
            'move_out_inspected_at' => $this->move_out_inspected_at?->toIso8601String(),
            'deposit_deduction_amount' => (int) $this->deposit_deduction_amount,
            'deduction_reason' => $this->deduction_reason,
            'deposit_return_status' => $this->deposit_return_status->value,
            'deposit_returned_at' => $this->deposit_returned_at?->toIso8601String(),
            'returned_within_deadline' => $this->wasReturnedWithinDeadline(),
        ];
    }
}
