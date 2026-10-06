<?php

namespace App\Services\Leases;

use App\Enums\RentPaymentStatus;
use App\Models\Lease;
use App\Models\RentPayment;
use Illuminate\Support\Collection;

/**
 * Étape 5, Lot 5C — Tome II §3.6 : "chaque paiement mensuel génère
 * automatiquement une quittance, avec un rappel SMS trois jours avant
 * l'échéance."
 */
class RentScheduleService
{
    public function __construct(private readonly QuittancePdfService $quittancePdfService)
    {
    }

    /**
     * Idempotent : n'ajoute que les mois manquants (même logique que
     * IndiceImmoAfricaService::refreshAndPersist — jamais de doublon).
     */
    public function generateForLease(Lease $lease): Collection
    {
        $existingMonths = $lease->rentPayments()->pluck('month_number')->all();

        for ($month = 1; $month <= $lease->duration_months; $month++) {
            if (in_array($month, $existingMonths, true)) {
                continue;
            }

            RentPayment::create([
                'lease_id' => $lease->id,
                'month_number' => $month,
                'due_date' => $lease->starts_at->copy()->addMonths($month - 1),
                'rent_amount' => $lease->monthly_rent,
                'charges_amount' => $lease->monthly_charges,
                'status' => RentPaymentStatus::Due,
            ]);
        }

        return $lease->rentPayments()->orderBy('month_number')->get();
    }

    public function markAsPaid(RentPayment $payment): RentPayment
    {
        $payment->update([
            'status' => RentPaymentStatus::Paid,
            'paid_at' => now(),
        ]);

        $payment->update([
            'quittance_pdf_path' => $this->quittancePdfService->generate($payment->fresh()),
        ]);

        return $payment->fresh();
    }
}
