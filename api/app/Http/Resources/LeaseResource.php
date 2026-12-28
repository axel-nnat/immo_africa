<?php

namespace App\Http\Resources;

use App\Models\Lease;
use App\Models\User;
use App\Services\Payments\PaymentAvailability;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Lease
 */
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
            'has_move_in_report' => $this->keys_handed_over_at !== null,
            'move_in_notes' => $this->move_in_notes,
            'late_rules' => InstallmentPlanResource::rules(),
            'max_installments' => (int) config('payments.installments.max_count'),
            'payments_open' => PaymentAvailability::open(),
            'listing' => $this->whenLoaded('listing', fn () => ApplicationListingSummary::from($this->listing)),
            'tenant' => $this->whenLoaded('tenant', fn () => $this->party($this->tenant)),
            'landlord' => $this->whenLoaded('landlord', fn () => $this->party($this->landlord)),
            'rent_payments' => RentPaymentResource::collection($this->whenLoaded('rentPayments')),
            'deposit_plan' => $this->whenLoaded('paymentPlan', fn () => $this->paymentPlan
                ? new InstallmentPlanResource($this->paymentPlan) : null),
            'termination' => $this->whenLoaded('termination', fn () => $this->termination
                ? new LeaseTerminationResource($this->termination) : null),
            'pdf_download_path' => "/api/v1/leases/{$this->id}/pdf",
        ];
    }

    /**
     * Un bail signé rend les numéros visibles entre les deux parties.
     *
     * @return array{id: int, display_name: string, phone: string|null}
     */
    private function party(User $user): array
    {
        return ['id' => $user->id, 'display_name' => $user->publicName(), 'phone' => $user->phone];
    }
}
