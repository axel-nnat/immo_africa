# Décision 0013 — Réutiliser le schéma Étape 0, ne pas dupliquer

**Statut :** Actée — Lot 2A (et prépare 2B/2C/2D).

## Contexte

Le plan initial du Lot 2A/2B/2C proposait des migrations additives et de
nouvelles tables (`listing_photos`, champs de cycle de vie sur
`boost_orders`, `evaluator_id`/`evaluated_at` sur `listing_evaluations`)
sans avoir vérifié le schéma réel de l'Étape 0. La lecture directe des
migrations et des modèles existants (`immoafrica-contexte-complet-20260825.md`)
montre que l'essentiel existe déjà.

## Décisions actées

- **Aucune migration additive sur `listings` pour le Lot 2A.** `title`,
  `description`, `city`, `neighborhood`, `landmark`, `amenities`, `status`
  (5 valeurs), `published_at`, `expires_at`, `risk_score`,
  `indice_immoafrica`, `boosted_until` existent déjà depuis l'Étape 0.
- **Pas de table `listing_photos`.** `photo_urls` (json) sur `listings`
  est réutilisé tel quel. Sa forme précise (variantes thumbnail/medium/
  large, statut de traitement) sera définie au Lot 2B, pas avant.
- **Pas de migration lifecycle sur `boost_orders`.** `duration_days`,
  `amount`, `status`, `starts_at`, `ends_at` couvrent déjà tout ce dont le
  Lot 2D a besoin. Le label lisible ("3 jours / 500 FCFA") se calcule à la
  volée côté Resource, jamais stocké — évite une donnée dérivée qui peut
  diverger de `duration_days`/`amount`.
- **Pas de migration sur `listing_evaluations` pour le Lot 2C non plus.**
  `inspector_id` et `inspected_at` existent déjà. `category_scores`,
  `weighted_scores`, `final_index` (sur `listing_evaluations`) et
  `indice_immoafrica` (sur `listings`) forment une cascade de caches,
  recalculés par `IndiceImmoAfricaService::refreshAndPersist()` — même
  patron que `ReliabilityScoreService` (Étape 1). Seule la table
  `listing_evaluation_scores` (47 lignes/évaluation, source de vérité
  écrite par l'inspecteur) reste à créer, au Lot 2C.
- **"Inspecteur = sous-ensemble d'Admin"** : déjà tranché à l'Étape 0
  (commentaire de `create_listing_evaluations_table`), pas une proposition
  de l'Étape 2. Retiré des décisions 0012 en tant que "nouvelle" décision.

## Ajustement `ListingPolicy::ownerCanCreate()` (Lot 2A)

Le commentaire d'origine de `ListingPolicy` (Étape 1) invitait explicitement
à revoir cette règle "à l'Étape 2 si besoin" : le quota des 2 annonces
gratuites comptait TOUTES les annonces du propriétaire, sans filtrer par
statut (le schéma complet n'était pas encore connu à l'Étape 1).

**Décision :** le quota ne compte plus que les statuts de
`ListingStatus::countsTowardFreeQuota()` (`draft`, `pending_moderation`,
`published`) — une annonce `rejected` ou `archived` ne doit pas consommer
indéfiniment un emplacement gratuit.

**Rétrocompatibilité :** `ListingFactory` produit des annonces `published`
par défaut, comptées dans les deux versions de la règle — le test Étape 1
("Un Propriétaire ne peut pas créer une 3ᵉ annonce gratuite") reste vert
sans modification. Un nouveau test (`ListingCreationTest`) couvre
spécifiquement le cas `rejected`/`archived` exclu du décompte.
