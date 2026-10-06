# API — Paiements (Étape 6, Lot 6A)

## POST /api/webhooks/cinetpay  (public, appelé par CinetPay)
- En-tête `x-token` : jeton HMAC-SHA256 recalculé côté serveur avec `CINETPAY_SECRET_KEY`.
- Limiteur dédié : 120 requêtes/minute par IP (`cinetpay-webhook`).
- Réponses : `200 accepted` | `200 ignored_duplicate` | `403 rejected_signature` | `404 unknown_payment`.
- Le webhook ne modifie JAMAIS le statut : il journalise (`payment_webhook_logs`) puis met en file
  `ProcessCinetPayNotification`, qui contre-vérifie auprès de CinetPay (statut ET montant ET devise).
- GET sur la même URL : test d'URL prévu par CinetPay, renvoie `200 {"status":"ok"}`.

## GET /api/v1/payments/{id}  (auth:sanctum, payeur uniquement)
Réponse plate : `id, purpose, amount, currency, status, payment_url (seulement si pending), payment_method,
paid_at, attempts, message`. Aucun code d'erreur technique ni charge brute de la passerelle n'est exposé.

## Statuts
`pending → succeeded | failed | expired | needs_review` ; `failed → pending` (relance d'initiation) ;
`expired → needs_review` ; `needs_review → succeeded | failed` (résolution manuelle). `succeeded` est définitif.

## Événements (branchés au Lot 6B)
`PaymentSucceeded(Payment)` — émis une seule fois. `PaymentFailed(Payment, reason)` — `refused` | `expired_unpaid`.

## Planification
`RetryPendingPayments` toutes les 5 min : re-vérifie les paiements sans notification, expire après 60 min,
relance les initiations échouées (panne/5xx) selon le barème `config('cinetpay.retry')`.
