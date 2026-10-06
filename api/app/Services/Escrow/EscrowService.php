<?php

namespace App\Services\Escrow;

use App\Enums\DepositStatus;
use App\Enums\RentEscrowStatus;
use App\Models\Lease;

/**
 * Étape 5, Lot 5B (état initial) + Lot 5C (restitution). Tome II §3.5 :
 * "le premier loyer et la caution sont versés via Mobile Money vers un
 * compte séquestre — la caution y reste bloquée pendant toute la durée
 * du bail, sans accès possible pour le propriétaire, et le loyer n'est
 * débloqué qu'après confirmation de la remise des clés sur la
 * plateforme."
 *
 * Modèle d'état seulement : pas d'intégration paiement réelle avant
 * l'Étape 6 (CinetPay). returnDeposit() n'existe qu'à partir du Lot 5C
 * (fin de bail) — c'est ce qui garantissait, pendant tout le Lot 5B, que
 * la caution restait bloquée sans aucune voie de sortie possible.
 */
class EscrowService
{
    public function markDepositReceived(Lease $lease): Lease
    {
        $lease->update([
            'deposit_status' => DepositStatus::Held,
            'deposit_received_at' => now(),
        ]);

        return $lease->fresh();
    }

    public function markFirstRentReceived(Lease $lease): Lease
    {
        $lease->update([
            'first_rent_status' => RentEscrowStatus::Held,
            'first_rent_received_at' => now(),
        ]);

        return $lease->fresh();
    }

    /**
     * Le loyer n'est débloqué au propriétaire qu'à cet instant précis —
     * jamais avant, quel que soit l'état du paiement. Ne touche jamais à
     * la caution.
     */
    public function confirmKeyHandover(Lease $lease): Lease
    {
        $lease->keys_handed_over_at = now();

        if ($lease->first_rent_status === RentEscrowStatus::Held) {
            $lease->first_rent_status = RentEscrowStatus::Released;
            $lease->first_rent_released_at = now();
        }

        $lease->save();

        return $lease->fresh();
    }

    /**
     * Étape 5, Lot 5C — fin de bail (Tome II §3.7). Appelé uniquement par
     * LeaseTerminationService::finalizeReturn(), après état des lieux de
     * sortie enregistré.
     */
    public function returnDeposit(Lease $lease, int $amountReturned): Lease
    {
        $lease->update([
            'deposit_status' => DepositStatus::Returned,
            'deposit_released_at' => now(),
        ]);

        return $lease->fresh();
    }
}
