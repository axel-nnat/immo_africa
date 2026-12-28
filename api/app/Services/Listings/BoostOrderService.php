<?php

namespace App\Services\Listings;

use App\Enums\BoostOrderStatus;
use App\Enums\BoostPlan;
use App\Events\ListingBoosted;
use App\Models\BoostOrder;
use App\Models\Listing;
use Illuminate\Support\Facades\DB;

/**
 * Tome III 1.2/1.7. `boost_orders` existe intégralement depuis l'Étape 0
 * (décision 0013) — ce service orchestre son cycle de vie, aucune
 * migration n'était nécessaire pour ce lot.
 *
 * activate() est le point d'extension que le futur webhook de paiement
 * CinetPay (Étape 6) appellera une fois le paiement confirmé. Aucun
 * endpoint HTTP n'expose activate() directement dans ce lot : l'activer
 * sans paiement vérifié serait un boost gratuit (docs/decisions/0018).
 */
class BoostOrderService
{
    public function createOrder(Listing $listing, BoostPlan $plan): BoostOrder
    {
        return BoostOrder::create([
            'listing_id' => $listing->id,
            'owner_id' => $listing->owner_id,
            'duration_days' => $plan->durationDays(),
            'amount' => $plan->amountFcfa(),
            'status' => BoostOrderStatus::Pending->value,
        ]);
    }

    public function activate(BoostOrder $order): BoostOrder
    {
        // Une annonce déjà en avant est prolongée : les jours payés s'ajoutent.
        $current = Listing::query()->whereKey($order->listing_id)->first()?->boosted_until;
        $startsAt = $current !== null && $current->isFuture() ? $current : now();
        $endsAt = $startsAt->clone()->addDays($order->duration_days);

        DB::transaction(function () use ($order, $startsAt, $endsAt) {
            $order->forceFill([
                'status' => BoostOrderStatus::Active,
                'starts_at' => $startsAt,
                'ends_at' => $endsAt,
            ])->save();

            // Enregistré par le modèle, pour que la recherche soit réindexée.
            Listing::query()->whereKey($order->listing_id)->first()
                ?->forceFill(['boosted_until' => $endsAt])->save();
        });

        $order = $order->refresh();

        event(new ListingBoosted($order));

        return $order;
    }

    /**
     * Balayage périodique (job planifié, ExpireBoostOrders) : bascule les
     * boosts actifs expirés vers `expired`, nettoie `listings.boosted_until`
     * seulement si c'est bien CE boost qui l'avait positionné (un boost
     * plus récent sur la même annonce ne doit pas être écrasé par erreur).
     */
    public function expireDue(): int
    {
        $dueOrders = BoostOrder::where('status', BoostOrderStatus::Active->value)
            ->where('ends_at', '<=', now())
            ->get();

        foreach ($dueOrders as $order) {
            DB::transaction(function () use ($order) {
                $order->forceFill(['status' => BoostOrderStatus::Expired])->save();

                // Comparaison sur une chaîne formatée explicitement : un
                // Carbon brut sérialisé dans where() peut différer du
                // format stocké en colonne (précision, timezone) et faire
                // matcher — ou ne jamais matcher — de façon imprévisible.
                Listing::where('id', $order->listing_id)
                    ->where('boosted_until', $order->ends_at->format('Y-m-d H:i:s'))
                    ->first()
                    ?->forceFill(['boosted_until' => null])->save();
            });
        }

        return $dueOrders->count();
    }
}
