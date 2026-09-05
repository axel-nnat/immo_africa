# Décision 0014 — Valeurs de `property_type` par `usage_class`

**Statut :** Proposée puis confirmée par Axel (échange du 27/08/2026) — Actée.

## Contexte

`listings.property_type` est une string libre en base (migration Étape 0) —
sa cohérence avec `usage_class` est explicitement une règle applicative,
laissée à trancher à l'Étape 2 (commentaire du modèle `Listing.php`
d'origine : *"La dépendance usage_class -> property_type proposés est une
règle applicative posée à l'Étape 2, pas une contrainte de ce squelette"*).
Le commentaire de la migration liste des exemples non exhaustifs (`studio,
apartment, villa, room, shared, office, shop, warehouse, land,
event_hall...`).

## Décision

`App\Enums\PropertyType::allowedFor()` :

| `usage_class` | `property_type` autorisés |
|---|---|
| `residential` | studio, apartment, villa, room, shared |
| `business` | office, shop, warehouse, land |
| `event` | studio, apartment, villa, room, event_hall |

## Point notable — le chevauchement `event` / `residential`

`event` chevauche volontairement `residential` (sauf `event_hall`). Le
Tome I (8.1) et le Tome III (1.8) décrivent la classe Évènement comme
incluant de l'« hébergement de passage » — physiquement les mêmes types de
bien qu'en résidentiel (un studio loué à la journée reste un studio),
distingués par `usage_class` + `price_period` (généralement `day`), pas
par un type de bien dédié.

`business` reste strictement étanche des deux autres classes : c'est le
seul chevauchement qu'interdit le critère de test explicite du Prompt
Maître ("impossible de publier une annonce business avec un type
résidentiel, et inversement").

## Conséquence

- `PropertyTypeMatchesUsageClass` (règle de validation, testée
  unitairement) applique cette table dans `StoreListingRequest` et
  `UpdateListingRequest`.
- `ListingFactory::business()` / `::event()` génèrent des données de test
  cohérentes avec cette table.
