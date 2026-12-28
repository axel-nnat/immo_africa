<?php

namespace App\Services\Leases;

use App\Enums\ApplicationStatus;
use App\Enums\DepositStatus;
use App\Enums\LeaseStatus;
use App\Enums\ListingStatus;
use App\Enums\RentEscrowStatus;
use App\Exceptions\LeaseActionNotAllowedException;
use App\Exceptions\LeaseCreationNotAllowedException;
use App\Models\Application;
use App\Models\Lease;
use App\Models\Listing;
use App\Services\Applications\ApplicationStateMachine;
use Illuminate\Support\Facades\DB;

/**
 * Étape 5, Lot 5B (création) + Lot 5C (échéancier). Le passage de
 * "accepted" à "lease_signed" côté candidature ne se déclenche pas tout
 * seul : signer un bail est une action distincte de l'acceptation d'une
 * candidature (Tome II §3.4 vs §3.5). Ce service crée le Lease, génère
 * son PDF et son échéancier de loyers, ET fait avancer la machine à
 * états de l'Application, en une seule opération transactionnelle.
 */
class LeaseCreationService
{
    public function __construct(
        private readonly ApplicationStateMachine $applicationStateMachine,
        private readonly LeasePdfService $pdfService,
        private readonly RentScheduleService $rentScheduleService,
    ) {
    }

    public function createFromAcceptedApplication(Application $application): Lease
    {
        if ($application->status !== ApplicationStatus::Accepted) {
            throw new LeaseCreationNotAllowedException($application);
        }

        return DB::transaction(function () use ($application) {
            // Verrou : deux dossiers acceptés ne peuvent pas devenir deux baux du même bien.
            $listing = Listing::query()->lockForUpdate()->findOrFail($application->listing_id);
            if (Lease::query()->where('listing_id', $listing->id)->where('status', '!=', LeaseStatus::Terminated->value)->exists()) {
                throw new LeaseActionNotAllowedException('Ce bien vient d’être loué à une autre personne.');
            }

            $startsAt = $application->desired_start_date ?? now()->addDay();
            $durationMonths = $application->lease_duration_months ?: 12;
            $endsAt = $startsAt->copy()->addMonths($durationMonths);

            // Tome II tableau 3.4 : 1 à 2 mois pour un résident. "à
            // déterminer" pour la diaspora (security_deposit_months null)
            // retombe sur 1 mois par défaut, ajustable manuellement ensuite
            // — mieux qu'un montant nul dans un contrat signé.
            $depositAmount = $application->security_deposit_months !== null
                ? (int) round((float) $application->security_deposit_months * $listing->price)
                : $listing->price;

            $lease = Lease::create([
                'application_id' => $application->id,
                'listing_id' => $listing->id,
                'tenant_id' => $application->seeker_id,
                'landlord_id' => $listing->owner_id,
                'monthly_rent' => $listing->price,
                'monthly_charges' => $listing->charges ?? null,
                'deposit_amount' => $depositAmount,
                'starts_at' => $startsAt,
                'duration_months' => $durationMonths,
                'ends_at' => $endsAt,
                'pdf_path' => null,
                'signed_at' => now(),
                'deposit_status' => DepositStatus::Pending,
                'first_rent_status' => RentEscrowStatus::Pending,
                'status' => LeaseStatus::Active,
                'tenant_notice_days' => 30,   // Tome II §3.7 : un mois pour le locataire
                'landlord_notice_days' => 90, // Tome II §3.7 : trois mois pour le propriétaire
            ]);

            $lease->update(['pdf_path' => $this->pdfService->generate($lease)]);

            // Tome II §3.6 : l'échéancier mensuel existe dès la signature,
            // même si aucun mois n'est encore payé (Lot 5C).
            $this->rentScheduleService->generateForLease($lease);

            $this->applicationStateMachine->transition($application, ApplicationStatus::LeaseSigned);
            $application->update([
                'lease_pdf_path' => $lease->pdf_path,
                'lease_signed_at' => $lease->signed_at,
            ]);

            // Le bien n'est plus à louer : l'annonce quitte les résultats.
            $listing->update(['status' => ListingStatus::Archived]);

            return $lease->fresh();
        });
    }
}
