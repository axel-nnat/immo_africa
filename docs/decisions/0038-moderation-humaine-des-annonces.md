# Décision 0038 — Modération humaine des annonces (Étape 8)

Date : 2026-10-04 — Statut : décidée pendant l'exécution du lot 8A-1.

## Statuts et transitions

- Le schéma hérité de `listings.status` est un ENUM MySQL natif casté par
  `ListingStatus`. Ses valeurs internes (`draft`, `pending_moderation`,
  `published`, `rejected`, `archived`) sont conservées ; aucune conversion vers
  des valeurs françaises n'est faite.
- Les seules décisions d'administration sont :
  - `pending_moderation` → `published` (approuver) ;
  - `pending_moderation` → `rejected` (rejeter avec un code fermé et un motif) ;
  - `pending_moderation` → `draft` (demander une correction avec un message).
- Toute décision sur une annonce qui n'est plus `pending_moderation` renvoie
  HTTP 409. Le contrôle est refait sous verrou de ligne dans une transaction.
- Toute modification de contenu ou de média d'une annonce publiée la retire
  immédiatement de l'index public et la remet en `pending_moderation`.

## Journalisation et effets secondaires

- Les colonnes de décision et l'horodatage de soumission sont ajoutés par une
  migration additive. Les annonces déjà en attente reçoivent une date initiale
  dérivée de `updated_at`, puis de `created_at`.
- Chaque décision écrit `admin_logs` avec l'administrateur, la cible, les
  statuts avant/après, le code de motif et le message dans `metadata`.
- L'indexation et la notification du propriétaire ne partent qu'après le
  commit. Un défaut d'envoi de notification est journalisé et ne peut pas
  annuler une décision enregistrée.
- L'approbation ne modifie aucun champ de vérification du propriétaire et ne
  peut donc pas accorder le badge « Titre vérifié MINDCAF ».
- L'Étape 8A-1 ne déclenche aucun paiement réel ; la décision 0036 demeure
  applicable.

## API livrée par 8A-1

- `GET /api/v1/admin/moderation/listings` : file paginée, 1 à 50 entrées par
  page, 20 par défaut.
- `GET /api/v1/admin/moderation/listings/{listing}` : détail d'une annonce en
  attente.
- `POST /api/v1/admin/moderation/listings/{listing}/approve`
- `POST /api/v1/admin/moderation/listings/{listing}/reject`
- `POST /api/v1/admin/moderation/listings/{listing}/request-correction`
- Les écritures utilisent le limiteur `moderation-write`. Un utilisateur
  authentifié non administrateur reçoit le format d'erreur `ApiResponse` avec
  HTTP 403.

Le SLA, les alertes de file et les explications des facteurs de risque sont
spécifiés par la [décision 0039](./0039-sla-de-moderation.md), livrée au lot
8A-2. L'inventaire SMS et le contrat `display_location` restent au lot 8A-3.
