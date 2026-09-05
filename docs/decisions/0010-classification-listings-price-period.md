# Décision 0010 — `price_period` comme seule source de classification

**Statut :** Actée — Lot 2A.

## Contexte

Les deux prompts sources (MD canonique et DOCX Ultra-Détaillée) mentionnent
un champ `transaction_type` distinct pour capturer la distinction location
longue durée / courte durée / vente. La migration réelle de l'Étape 0
(`create_listings_table`, confirmée par lecture directe du fichier
`immoafrica-contexte-complet-20260825.md`) ne contient **pas** ce champ.
`price_period` (enum MySQL : `month` | `day` | `one_time`) capture déjà
exactement cette distinction.

## Décision

- `price_period` est la seule source de vérité pour cette classification.
- Aucun champ `transaction_type` n'est créé, aucune migration additive
  nécessaire.
- `PricePeriod::Day` sert de marqueur "courte durée" partout où le
  référentiel évoque ce concept — l'Étape 7 (réservation courte durée,
  classe Évènement) s'y branchera directement.

## Conséquence

`app/Enums/PricePeriod.php` reflète l'enum DB tel quel. Le modèle `Listing`
le caste en enum PHP (Lot 2A).
