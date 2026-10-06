<?php

namespace App\Console\Commands;

use App\Enums\InstallmentPlanStatus;
use App\Enums\InstallmentStatus;
use App\Models\PaymentInstallment;
use App\Services\Payments\Installments\InstallmentPlanService;
use App\Services\Payments\Installments\LatePenaltyCalculator;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Applique UNE SEULE FOIS la pénalité de retard sur les versements impayés au-delà du délai de grâce.
 * Idempotente (relancer ne double jamais la pénalité). Ignore un versement dont un paiement est en cours,
 * pour ne pas modifier le montant dû pendant que le locataire est en train de payer.
 * À planifier chaque jour (routes/console.php).
 */
class ApplyLatePenalties extends Command
{
    protected $signature = 'payments:apply-late-penalties';

    protected $description = 'Applique la pénalité de retard (une seule fois) aux versements impayés hors délai de grâce';

    public function handle(InstallmentPlanService $plans): int
    {
        $calculator = LatePenaltyCalculator::fromConfig();
        $now = now()->toImmutable();
        $applied = 0;

        PaymentInstallment::query()
            ->where('status', InstallmentStatus::Pending->value)
            ->whereNull('penalty_applied_at')
            ->whereDate('due_on', '<', $now->toDateString())
            ->whereHas('plan', fn ($query) => $query->where('status', InstallmentPlanStatus::Active->value))
            ->orderBy('id')
            ->chunkById(100, function ($chunk) use ($plans, $calculator, $now, &$applied) {
                foreach ($chunk as $candidate) {
                    DB::transaction(function () use ($candidate, $plans, $calculator, $now, &$applied) {
                        $installment = PaymentInstallment::whereKey($candidate->getKey())->lockForUpdate()->first();

                        if (
                            $installment === null
                            || $installment->status !== InstallmentStatus::Pending
                            || $installment->penalty_applied_at !== null
                            || $plans->inFlightPayment($installment) !== null
                        ) {
                            return;
                        }

                        $penalty = $calculator->penaltyFor((int) $installment->amount, $installment->due_on->toImmutable(), $now);

                        if ($penalty > 0) {
                            $installment->update(['penalty_amount' => $penalty, 'penalty_applied_at' => $now]);
                            $applied++;
                        }
                    });
                }
            });

        $this->info("Pénalités appliquées : {$applied}");

        return self::SUCCESS;
    }
}
