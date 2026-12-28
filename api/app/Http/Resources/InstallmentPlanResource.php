<?php

namespace App\Http\Resources;

use App\Models\InstallmentPlan;
use App\Models\PaymentInstallment;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin InstallmentPlan
 */
class InstallmentPlanResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'purpose' => $this->purpose->value,
            'purpose_label' => $this->purpose->label(),
            'total_amount' => $this->total_amount,
            'installments_count' => $this->installments_count,
            'status' => $this->status->value,
            'completed_at' => $this->completed_at,
            // Transparence (Tome I 7.3) : les règles de retard sont visibles AVANT tout paiement.
            'rules' => self::rules(),
            'installments' => $this->installments->map(fn (PaymentInstallment $i) => [
                'id' => $i->id,
                'sequence' => $i->sequence,
                'amount' => $i->amount,
                'penalty_amount' => $i->penalty_amount,
                'total_due' => $i->totalDue(),
                'due_on' => $i->due_on->format('Y-m-d'),
                'status' => $i->status->value,
                'paid_at' => $i->paid_at,
            ])->values()->all(),
        ];
    }

    /** @return array<string, mixed> */
    public static function rules(): array
    {
        return [
            'late_penalty_percent' => (float) config('payments.installments.late_penalty_percent'),
            'grace_days' => (int) config('payments.installments.grace_days'),
            'penalty_applied_once' => true,
        ];
    }
}
