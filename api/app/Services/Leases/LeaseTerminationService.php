<?php

namespace App\Services\Leases;

use App\Enums\DepositReturnStatus;
use App\Enums\LeaseStatus;
use App\Enums\RentPaymentStatus;
use App\Enums\TerminationInitiator;
use App\Exceptions\LeaseActionNotAllowedException;
use App\Models\Lease;
use App\Models\LeaseTermination;
use App\Services\Escrow\EscrowService;
use Illuminate\Support\Facades\DB;

/**
 * Étape 5, Lot 5C — Tome II §3.7 : préavis d'un mois pour le locataire,
 * trois mois pour le propriétaire ; état des lieux de sortie documenté
 * par photos horodatées ; restitution intégrale de la caution sous
 * 7 jours maximum sauf déduction justifiée par des dommages
 * photographiés ; sinon passage en médiation (Étape 12 — ici, seulement
 * un état "disputed", pas de flux de médiation complet).
 */
class LeaseTerminationService
{
    public function __construct(private readonly EscrowService $escrowService)
    {
    }

    public function giveNotice(Lease $lease, TerminationInitiator $initiatedBy): LeaseTermination
    {
        if ($lease->status !== LeaseStatus::Active) {
            throw new LeaseActionNotAllowedException('Un préavis a déjà été donné pour ce bail.');
        }

        $noticeGivenAt = now();
        $noticeDays = $initiatedBy === TerminationInitiator::Tenant
            ? $lease->tenant_notice_days
            : $lease->landlord_notice_days;

        return DB::transaction(function () use ($lease, $initiatedBy, $noticeGivenAt, $noticeDays) {
            $termination = LeaseTermination::create([
                'lease_id' => $lease->id,
                'initiated_by' => $initiatedBy,
                'notice_given_at' => $noticeGivenAt,
                'effective_date' => $noticeGivenAt->copy()->addDays($noticeDays),
                'deposit_deduction_amount' => 0,
                'deposit_return_status' => DepositReturnStatus::Pending,
            ]);

            $lease->update(['status' => LeaseStatus::NoticeGiven]);
            // Plus de loyer dû après le départ. Un mois déjà entamé par un paiement est gardé.
            $lease->rentPayments()
                ->where('status', RentPaymentStatus::Due->value)
                ->whereDate('due_date', '>=', $termination->effective_date->toDateString())
                ->whereDoesntHave('paymentPlan')
                ->delete();

            return $termination;
        });
    }

    /**
     * @param array<int, array{url: string, taken_at?: string}> $photos
     */
    public function recordMoveOutInspection(
        LeaseTermination $termination,
        array $photos,
        int $deductionAmount = 0,
        ?string $deductionReason = null
    ): LeaseTermination {
        if ($termination->deposit_return_status !== DepositReturnStatus::Pending) {
            throw new LeaseActionNotAllowedException('L’état des lieux ne peut plus être modifié : '
                .($termination->deposit_return_status === DepositReturnStatus::Disputed ? 'une médiation est en cours.' : 'la caution est déjà rendue.'));
        }
        if ($deductionAmount > $termination->lease->deposit_amount) {
            throw new LeaseActionNotAllowedException('La retenue ne peut pas dépasser la caution.');
        }

        $termination->update([
            'move_out_photos' => $photos,
            'move_out_inspected_at' => now(),
            'deposit_deduction_amount' => $deductionAmount,
            'deduction_reason' => $deductionReason,
        ]);

        return $termination->fresh();
    }

    /**
     * @param  bool  $arbitrated  vrai quand l'administration tranche après une médiation
     */
    public function finalizeReturn(LeaseTermination $termination, bool $arbitrated = false): LeaseTermination
    {
        if ($termination->move_out_inspected_at === null) {
            throw new LeaseActionNotAllowedException('L’état des lieux de sortie doit être fait avant de rendre la caution.');
        }
        if ($termination->deposit_return_status === DepositReturnStatus::Returned) {
            throw new LeaseActionNotAllowedException('La caution est déjà rendue.');
        }
        if ($termination->deposit_return_status === DepositReturnStatus::Disputed && ! $arbitrated) {
            throw new LeaseActionNotAllowedException('La retenue est contestée : la caution reste bloquée jusqu’à la fin de la médiation.');
        }

        $lease = $termination->lease;
        $amountReturned = max(0, $lease->deposit_amount - $termination->deposit_deduction_amount);

        return DB::transaction(function () use ($termination, $lease, $amountReturned) {
            $this->escrowService->returnDeposit($lease, $amountReturned);

            $termination->update([
                'deposit_return_status' => DepositReturnStatus::Returned,
                'deposit_returned_at' => now(),
            ]);

            $lease->update(['status' => LeaseStatus::Terminated]);

            return $termination->fresh();
        });
    }

    public function markDisputed(LeaseTermination $termination): LeaseTermination
    {
        if ($termination->move_out_inspected_at === null
            || $termination->deposit_return_status !== DepositReturnStatus::Pending) {
            throw new LeaseActionNotAllowedException('Il n’y a pas de retenue à contester.');
        }

        $termination->update(['deposit_return_status' => DepositReturnStatus::Disputed]);
        $termination->lease->update(['status' => LeaseStatus::Disputed]);

        return $termination->fresh();
    }
}
