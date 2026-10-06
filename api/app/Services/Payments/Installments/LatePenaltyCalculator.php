<?php

namespace App\Services\Payments\Installments;

use DateTimeImmutable;

/**
 * Pénalité de retard unique (jamais cumulative, jamais calculée sur une pénalité), en % du versement,
 * due seulement une fois le délai de grâce dépassé. Arrondie AU-DESSUS au multiple de 5 FCFA
 * pour rester payable via CinetPay. Le calcul travaille sur des dates (l'heure du jour est ignorée).
 */
final class LatePenaltyCalculator
{
    public function __construct(
        private readonly float $percent = 2.0,
        private readonly int $graceDays = 3,
        private readonly int $amountMultiple = 5,
    ) {}

    public static function fromConfig(): self
    {
        return new self(
            (float) config('payments.installments.late_penalty_percent', 2),
            (int) config('payments.installments.grace_days', 3),
            (int) config('payments.amount_multiple', 5),
        );
    }

    public function daysLate(DateTimeImmutable $dueOn, DateTimeImmutable $now): int
    {
        $due = $dueOn->setTime(0, 0);
        $today = $now->setTime(0, 0);

        return (int) $due->diff($today)->format('%r%a');
    }

    public function penaltyFor(int $amount, DateTimeImmutable $dueOn, DateTimeImmutable $now): int
    {
        $basisPoints = (int) round($this->percent * 100);

        if ($amount <= 0 || $basisPoints <= 0 || $this->daysLate($dueOn, $now) <= $this->graceDays) {
            return 0;
        }

        // Arrondi supérieur en arithmétique entière (pas de flottants sur des montants).
        $raw = intdiv($amount * $basisPoints + 9999, 10000);

        return intdiv($raw + $this->amountMultiple - 1, $this->amountMultiple) * $this->amountMultiple;
    }
}
