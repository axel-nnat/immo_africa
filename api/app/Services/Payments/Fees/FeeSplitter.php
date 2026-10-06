<?php

namespace App\Services\Payments\Fees;

use InvalidArgumentException;

/**
 * Répartition 50/50 des frais (Tome II §7.3 : dossier 2 000 FCFA, rédaction du bail 5 000 FCFA).
 * Chaque part reste un multiple de 5 FCFA. Si le total ne se coupe pas exactement en deux,
 * le locataire paie la part la plus faible et le propriétaire absorbe l'arrondi.
 */
final class FeeSplitter
{
    public function __construct(private readonly int $amountMultiple = 5) {}

    public static function fromConfig(): self
    {
        return new self((int) config('payments.amount_multiple', 5));
    }

    public function split(int $total): FeeSplit
    {
        if ($total <= 0 || $total % $this->amountMultiple !== 0) {
            throw new InvalidArgumentException("Le total des frais doit être positif et multiple de {$this->amountMultiple} FCFA.");
        }

        $tenant = intdiv(intdiv($total, 2), $this->amountMultiple) * $this->amountMultiple;

        return new FeeSplit($tenant, $total - $tenant);
    }
}
