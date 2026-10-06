# API — Échéanciers de versements (Étape 6, Lot 6B-2)

Authentification : `auth:sanctum`. Réponses plates (`JsonResource::withoutWrapping()`).

## GET /api/v1/installment-plans/{id}  (payeur uniquement, 60/min)
`id, purpose, purpose_label, total_amount, installments_count, status, completed_at,`
`rules{late_penalty_percent, grace_days, penalty_applied_once}, installments[{id, sequence, amount, penalty_amount, total_due, due_on, status, paid_at}]`.
Les règles de retard sont renvoyées pour être AFFICHÉES avant tout paiement (Tome I 7.3).

## POST /api/v1/installments/{id}/pay  (payeur uniquement, 10/min)
Ouvre ou retrouve le paiement CinetPay du versement. `201` + ressource Paiement (`payment_url`, `amount`, `status`).
Aucun corps de requête : le montant (versement + pénalité) est calculé côté serveur.
`403` si ce n'est pas votre versement ; `409` si le versement est déjà réglé, hors ordre, ou l'échéancier n'est plus actif.

## Événement
`InstallmentPlanCompleted(InstallmentPlan)` — émis une seule fois quand tous les versements sont réglés.

## Commande planifiée
`php artisan payments:apply-late-penalties` — quotidienne, idempotente.
