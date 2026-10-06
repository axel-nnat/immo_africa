<?php

namespace App\Services\Commission;

use App\Enums\CommissionBeneficiary;
use App\Enums\CommissionStatus;
use App\Models\Commission;
use App\Models\User;
use App\Services\Commission\Contracts\CommissionContextResolver;
use DomainException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/**
 * Registre des commissions : calcul (jamais manuel), idempotence, cycle de vie.
 * AUCUN versement n'est exécuté ici : on tient un livre de comptes (dû / exigible / versé / annulé).
 */
class CommissionService
{
    private readonly CommissionContextResolver $resolver;

    public function __construct(?CommissionContextResolver $resolver = null)
    {
        $this->resolver = $resolver ?? new NullCommissionContextResolver;
    }

    /** Calcule et enregistre la commission d'une transaction. Idempotent : une seule écriture par source. */
    public function accrue(Model $source): ?Commission
    {
        $context = $this->resolver->resolve($source);

        if ($context === null) {
            return null;
        }

        $existing = $this->findFor($source);
        if ($existing !== null) {
            return $existing;
        }

        $computed = CommissionCalculator::fromConfig()->compute($context->base, $context->rate);

        if ($computed->amount <= 0) {
            return null;
        }

        try {
            return Commission::create([
                'agent_id' => $context->agent->getKey(),
                'source_type' => $source->getMorphClass(),
                'source_id' => $source->getKey(),
                'base_amount' => $computed->base,
                'rate_basis_points' => $computed->basisPoints,
                'amount' => $computed->amount,
                'beneficiary' => CommissionBeneficiary::tryFrom((string) config('commission.beneficiary', 'agent')) ?? CommissionBeneficiary::Agent,
                'status' => CommissionStatus::Accrued,
            ]);
        } catch (UniqueConstraintViolationException) {
            // Course entre deux événements simultanés : l'autre a gagné, on renvoie son écriture.
            return $this->findFor($source);
        }
    }

    /** Rend la commission exigible (la transaction est acquise). Idempotent. @throws DomainException */
    public function release(Commission $commission): Commission
    {
        return $this->transition($commission, CommissionStatus::Released, fn (Commission $c) => $c->forceFill(['released_at' => now()]));
    }

    /** @throws DomainException */
    public function cancel(Commission $commission, string $reason): Commission
    {
        return $this->transition($commission, CommissionStatus::Cancelled, fn (Commission $c) => $c->forceFill([
            'cancelled_at' => now(),
            'cancel_reason' => mb_substr($reason, 0, 190),
        ]));
    }

    /** Enregistre le versement à l'agent. Réservé aux commissions « agent » déjà exigibles. @throws DomainException */
    public function markPaidOut(Commission $commission, string $payoutReference): Commission
    {
        if ($commission->beneficiary !== CommissionBeneficiary::Agent) {
            throw new DomainException('Une commission revenant à la plateforme ne se verse à aucun agent.');
        }

        return $this->transition($commission, CommissionStatus::PaidOut, fn (Commission $c) => $c->forceFill([
            'paid_out_at' => now(),
            'payout_reference' => mb_substr($payoutReference, 0, 64),
        ]));
    }

    /**
     * Solde d'un agent, par statut (commissions « agent » uniquement), en FCFA.
     *
     * @return array{accrued: int, released: int, paid_out: int}
     */
    public function balanceFor(User $agent): array
    {
        $sums = Commission::query()
            ->where('agent_id', $agent->getKey())
            ->where('beneficiary', CommissionBeneficiary::Agent->value)
            ->selectRaw('status, SUM(amount) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return [
            'accrued' => (int) ($sums[CommissionStatus::Accrued->value] ?? 0),
            'released' => (int) ($sums[CommissionStatus::Released->value] ?? 0),
            'paid_out' => (int) ($sums[CommissionStatus::PaidOut->value] ?? 0),
        ];
    }

    private function findFor(Model $source): ?Commission
    {
        return Commission::query()
            ->where('source_type', $source->getMorphClass())
            ->where('source_id', $source->getKey())
            ->first();
    }

    private function transition(Commission $commission, CommissionStatus $to, callable $apply): Commission
    {
        return DB::transaction(function () use ($commission, $to, $apply) {
            $locked = Commission::whereKey($commission->getKey())->lockForUpdate()->firstOrFail();

            // Rejouer la même transition ne casse rien.
            if ($locked->status === $to) {
                return $locked;
            }

            if (! $locked->status->canTransitionTo($to)) {
                throw new DomainException("Transition de commission interdite : {$locked->status->value} vers {$to->value}.");
            }

            $apply($locked);
            $locked->status = $to;
            $locked->save();

            return $locked;
        });
    }
}
