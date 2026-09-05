# Décision 0018 — Grille de boost et point d'extension paiement

**Statut :** Actée — Lot 2D.

## La grille (proposition, pas une donnée d'origine)

Le Tome III (1.7) ne fixe que les deux bornes : *"500 FCFA pour trois
jours à 3 000 FCFA pour un mois"*. Les paliers intermédiaires sont une
proposition de ce lot, signalée explicitement comme telle (même principe
que la grille de quotas d'abonnement laissée à l'Étape 11) :

| Plan | Durée | Prix |
|---|---|---|
| `three_days` | 3 jours | 500 FCFA |
| `one_week` | 7 jours | 1 000 FCFA |
| `two_weeks` | 15 jours | 1 800 FCFA |
| `one_month` | 30 jours | 3 000 FCFA |

À ajuster librement — aucun test ne dépend de la valeur exacte des deux
paliers intermédiaires, seulement de la structure (`App\Enums\BoostPlan`).

## Pourquoi `activate()` n'est pas exposée par un endpoint

`boost_orders` existe intégralement depuis l'Étape 0 (décision 0013) : la
seule vraie question de ce lot était le cycle de vie applicatif, pas le
schéma. `BoostOrderController::store()` crée la commande en `pending` —
il n'existe aucune route qui la fait passer à `active` directement.

**Raison :** l'intégration CinetPay réelle arrive à l'Étape 6. Exposer une
activation sans vérification de paiement reviendrait à offrir des boosts
gratuits, contraire à l'esprit de "jamais de frais caché" (Tome I 7.2, lu
dans l'autre sens : jamais de service payant rendu gratuitement par un
trou d'autorisation). `BoostOrderService::activate()` existe et est
testée, prête à être appelée par le futur webhook de paiement — point
d'extension explicite, même logique que les mocks OCR/antivirus de
l'Étape 1 ou l'event stub `ListingBoosted` ci-dessous.

## Notification par quartier (confirme la décision 0012)

`ListingBoosted` (event) + `LogListingBoostNotification` (listener, log
seulement) — canal réel (SMS/push ciblé par quartier) branché à l'Étape 4
via l'interface `NotificationChannel`, pas construite ici.

## Expiration

`BoostOrderService::expireDue()` + job `ExpireBoostOrders` (planifié, à
enregistrer dans le scheduler — voir résumé de session, je n'ai pas le
contenu de `app/Console/Kernel.php`). Ne touche `listings.boosted_until`
que si la valeur correspond exactement à `ends_at` de la commande
expirée, pour ne jamais écraser un boost plus récent déjà en place sur la
même annonce.
