# Étape 4 — Référence des endpoints (Messagerie, bot FAQ, notifications)

Tous les endpoints sont sous `/api/v1`, groupe `auth:sanctum`, format de
réponse JSON standard défini à l'Étape 0.

## Messagerie (Lot 4A)

| Méthode | Route | Rate limit | Description |
|---|---|---|---|
| GET | `/conversations` | — | Liste les conversations de l'utilisateur connecté, triées par activité récente |
| POST | `/conversations` | `throttle:conversations` (10/min) | Démarre ou retrouve une conversation existante (idempotent) pour une paire annonce + destinataire |
| GET | `/conversations/{id}` | — | Détail d'une conversation ; `other_participant.phone` masqué tant que `phone_numbers_visible` est `false` |
| GET | `/conversations/{id}/messages` | — | Messages paginés, plus récent en premier |
| POST | `/conversations/{id}/messages` | `throttle:messages` (20/min) | Envoie un message (`text`, `photo`, `listing_share`, `visit_request`) ; déclenche la diffusion Reverb, le bot FAQ et la notification à l'autre participant |

Canal de diffusion Reverb : `conversation.{id}` (privé), événement `message.sent`.

## Jetons d'appareil pour le Push (Lot 4C)

| Méthode | Route | Description |
|---|---|---|
| POST | `/users/me/device-tokens` | Enregistre ou ré-attribue un jeton (`token`, `platform`: ios/android/web) |
| DELETE | `/users/me/device-tokens/{token}` | Retire un jeton (no-op silencieux s'il n'appartient pas à l'appelant) |

## Ce qui n'a pas d'endpoint dédié

- Le bot FAQ (Lot 4B) et les notifications (Lot 4C) sont entièrement
  déclenchés en interne (`MessageObserver`, jobs de file) — aucune route
  API ne les expose directement.
- Le format des réponses "critère → prix/disponibilité/adresse" du bot
  n'est pas versionné séparément : c'est un message normal (`type: text`,
  `metadata.source: faq_bot`) dans le même flux que `GET
  /conversations/{id}/messages`.

## Variables d'environnement introduites

| Clé | Rôle | Lot |
|---|---|---|
| `AI_PROVIDER` | Fournisseur IA de production (`claude` par défaut) | 4B |
| `ANTHROPIC_API_KEY`, `ANTHROPIC_MODEL` | Fournisseur de production | 4B |
| `GEMINI_API_KEY`, `GEMINI_MODEL` | Suite d'intégration `@group ai-integration` uniquement, jamais en production | 4B |
| `FAQ_BOT_USER_ID` | Id du compte utilisateur dédié au bot (à créer manuellement) | 4B |
| `PUSH_DRIVER` | `log` (défaut, zéro config) ou `fcm` | 4C |
| `FCM_PROJECT_ID`, `FCM_CREDENTIALS_PATH` | Requis seulement si `PUSH_DRIVER=fcm` | 4C |

## Décisions d'architecture associées

`docs/decisions/0024` (chiffrement transit+repos) · `0025` (démasquage
téléphone par booking) · `0026` (fournisseurs IA) · `0027` (canaux de
notification unifiés).
