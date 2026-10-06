<?php

namespace App\Services\Payments\Installments;

use App\Enums\InstallmentPlanStatus;
use App\Enums\InstallmentStatus;
use App\Enums\PaymentPurpose;
use App\Enums\PaymentStatus;
use App\Events\InstallmentPlanCompleted;
use App\Models\InstallmentPlan;
use App\Models\Payment;
use App\Models\PaymentInstallment;
use App\Models\User;
use App\Services\Payments\PaymentService;
use DateTimeImmutable;
use DomainException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Crée les échéanciers, ouvre les paiements de chaque versement et enregistre leur règlement.
 * Aucune connaissance de EscrowService ni des baux : le branchement se fait par l'événement
 * InstallmentPlanCompleted (Lot 6B-3). Les règles de découpage viennent de config/payments.php.
 */
class InstallmentPlanService
{
    public function create(
        User $payer,
        Model $payable,
        PaymentPurpose $purpose,
        int $total,
        int $count,
        ?DateTimeImmutable $startsOn = null,
    ): InstallmentPlan {
        // Décision 0035 (P1) : seuls les loyers se fractionnent ; la caution, les frais et les réservations se paient en une fois.
        if ($count > 1 && ! $this->isFractionable($purpose)) {
            throw new DomainException('Ce paiement ne peut pas être fractionné : il se règle en une seule fois.');
        }

        // Valide montant et nombre de versements AVANT toute écriture (lève InvalidArgumentException).
        $schedule = InstallmentPlanner::fromConfig()->plan($total, $count, $startsOn ?? now()->toImmutable()->setTime(0, 0));

        return DB::transaction(function () use ($payer, $payable, $purpose, $total, $count, $schedule) {
            $existing = InstallmentPlan::query()
                ->where('payable_type', $payable->getMorphClass())
                ->where('payable_id', $payable->getKey())
                ->where('purpose', $purpose->value)
                ->where('status', '!=', InstallmentPlanStatus::Cancelled->value)
                ->lockForUpdate()
                ->first();

            if ($existing !== null) {
                throw new DomainException('Un échéancier existe déjà pour ce paiement.');
            }

            $plan = InstallmentPlan::create([
                'payable_type' => $payable->getMorphClass(),
                'payable_id' => $payable->getKey(),
                'payer_id' => $payer->getKey(),
                'purpose' => $purpose,
                'total_amount' => $total,
                'installments_count' => $count,
                'status' => InstallmentPlanStatus::Active,
            ]);

            foreach ($schedule as $installment) {
                $plan->installments()->create([
                    'sequence' => $installment->index,
                    'amount' => $installment->amount,
                    'due_on' => $installment->dueOn->format('Y-m-d'),
                    'status' => InstallmentStatus::Pending,
                ]);
            }

            return $plan->load('installments');
        });
    }

    public function isFractionable(PaymentPurpose $purpose): bool
    {
        return in_array($purpose->value, (array) config('payments.installments.fractionable_purposes', ['first_rent', 'monthly_rent']), true);
    }

    /**
     * Ouvre (ou retrouve) le paiement CinetPay d'un versement. Le montant est TOUJOURS calculé ici
     * (versement + pénalité), jamais fourni par le client. Les versements se règlent dans l'ordre.
     *
     * @throws DomainException
     */
    public function startPayment(PaymentInstallment $installment, User $payer, PaymentService $payments): Payment
    {
        return DB::transaction(function () use ($installment, $payer, $payments) {
            $locked = PaymentInstallment::whereKey($installment->getKey())->lockForUpdate()->firstOrFail();
            $plan = $locked->plan;

            if ((int) $plan->payer_id !== (int) $payer->getKey()) {
                throw new DomainException('Ce versement ne vous concerne pas.');
            }

            if ($plan->status !== InstallmentPlanStatus::Active || $locked->status !== InstallmentStatus::Pending) {
                throw new DomainException('Ce versement n\'est plus à payer.');
            }

            $earlierUnpaid = $plan->installments()
                ->where('sequence', '<', $locked->sequence)
                ->where('status', '!=', InstallmentStatus::Paid->value)
                ->exists();

            if ($earlierUnpaid) {
                throw new DomainException('Les versements précédents doivent être réglés d\'abord.');
            }

            // Jamais deux sessions de paiement ouvertes pour le même versement (risque de double débit).
            $inFlight = $this->inFlightPayment($locked);
            if ($inFlight !== null) {
                return $inFlight;
            }

            return $payments->initiate(
                $payer,
                $plan->purpose,
                $locked->totalDue(),
                $locked,
                sprintf('%s - versement %d sur %d', $plan->purpose->label(), $locked->sequence, $plan->installments_count),
            );
        });
    }

    /** Paiement déjà ouvert pour ce versement : en attente, ou échoué mais programmé pour relance. */
    public function inFlightPayment(PaymentInstallment $installment): ?Payment
    {
        return Payment::query()
            ->where('payable_type', $installment->getMorphClass())
            ->where('payable_id', $installment->getKey())
            ->where(function ($query) {
                $query->where('status', PaymentStatus::Pending->value)
                    ->orWhere(function ($retry) {
                        $retry->where('status', PaymentStatus::Failed->value)->whereNotNull('next_retry_at');
                    });
            })
            ->latest('id')
            ->first();
    }

    /**
     * Enregistre le règlement d'un versement après PaymentSucceeded. Idempotent. En cas d'anomalie
     * (montant différent, versement déjà réglé) : aucune écriture et alerte, jamais de validation silencieuse.
     * Renvoie l'échéancier s'il vient d'être complété.
     */
    public function settle(Payment $payment): ?InstallmentPlan
    {
        if ($payment->payable_type !== (new PaymentInstallment)->getMorphClass()) {
            return null;
        }

        $completed = null;

        DB::transaction(function () use ($payment, &$completed) {
            $installment = PaymentInstallment::whereKey($payment->payable_id)->lockForUpdate()->first();

            if ($installment === null) {
                Log::alert('installments.orphan_payment', ['payment_id' => $payment->getKey()]);

                return;
            }

            if ($installment->status === InstallmentStatus::Paid) {
                // Argent reçu deux fois pour le même versement : un remboursement sera nécessaire.
                Log::alert('installments.duplicate_payment', ['payment_id' => $payment->getKey(), 'installment_id' => $installment->getKey()]);

                return;
            }

            if ((int) $payment->amount !== $installment->totalDue()) {
                Log::alert('installments.amount_mismatch', [
                    'payment_id' => $payment->getKey(),
                    'installment_id' => $installment->getKey(),
                    'paid' => (int) $payment->amount,
                    'due' => $installment->totalDue(),
                ]);

                return;
            }

            $installment->update([
                'status' => InstallmentStatus::Paid,
                'paid_at' => $payment->paid_at ?? now(),
            ]);

            $plan = InstallmentPlan::whereKey($installment->installment_plan_id)->lockForUpdate()->first();
            $remaining = $plan->installments()->where('status', '!=', InstallmentStatus::Paid->value)->exists();

            if (! $remaining && $plan->status === InstallmentPlanStatus::Active) {
                $plan->update(['status' => InstallmentPlanStatus::Completed, 'completed_at' => now()]);
                $completed = $plan;
            }
        });

        if ($completed !== null) {
            event(new InstallmentPlanCompleted($completed->refresh()));
        }

        return $completed;
    }
}
