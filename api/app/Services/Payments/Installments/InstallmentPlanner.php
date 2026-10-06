<?php

namespace App\Services\Payments\Installments;

use DateTimeImmutable;
use InvalidArgumentException;

/**
 * Découpe un montant en 1 à N versements dont la somme est EXACTEMENT le total,
 * chacun multiple de 5 FCFA (contrainte CinetPay). Service pur, sans base de données.
 * Le reliquat éventuel est réparti sur les premiers versements (jamais sur le dernier).
 */
final class InstallmentPlanner
{
    public function __construct(
        private readonly int $maxCount = 3,
        private readonly int $intervalDays = 10,
        private readonly int $amountMultiple = 5,
    ) {}

    public static function fromConfig(): self
    {
        return new self(
            (int) config('payments.installments.max_count', 3),
            (int) config('payments.installments.interval_days', 10),
            (int) config('payments.amount_multiple', 5),
        );
    }

    /** @return list<Installment> */
    public function plan(int $total, int $count, DateTimeImmutable $firstDueOn): array
    {
        if ($count < 1 || $count > $this->maxCount) {
            throw new InvalidArgumentException("Le nombre de versements doit être compris entre 1 et {$this->maxCount}.");
        }

        if ($total <= 0 || $total % $this->amountMultiple !== 0) {
            throw new InvalidArgumentException("Le montant total doit être positif et multiple de {$this->amountMultiple} FCFA.");
        }

        $units = intdiv($total, $this->amountMultiple);

        if ($units < $count) {
            throw new InvalidArgumentException('Le montant est trop faible pour être réparti en autant de versements.');
        }

        $base = intdiv($units, $count);
        $remainder = $units % $count;
        $installments = [];

        for ($i = 0; $i < $count; $i++) {
            $installments[] = new Installment(
                index: $i + 1,
                amount: ($base + ($i < $remainder ? 1 : 0)) * $this->amountMultiple,
                dueOn: $firstDueOn->modify('+'.($i * $this->intervalDays).' days'),
            );
        }

        return $installments;
    }
}
