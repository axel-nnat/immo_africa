# Décision 0039 — SLA et alertes de modération

- **Date :** 2026-10-04
- **Statut :** acceptée
- **Contexte :** les annonces en attente de modération doivent être suivies
  sans introduire de dépendance à un fournisseur externe.

## Décision

- Le délai cible de modération est de **120 minutes**, avec un avertissement à
  **90 minutes**. Les états sont `ok` avant 90 minutes, `warning` de 90 à
  moins de 120 minutes, et `breached` dès 120 minutes.
- La commande `moderation:watch-sla` s'exécute toutes les **10 minutes** avec
  `withoutOverlapping`. Les retards de planification peuvent faire arriver
  l'alerte jusqu'à **10 minutes après le seuil** (hors temps d'exécution ou
  indisponibilité du planificateur).
- Chaque seuil est réservé par une mise à jour atomique conditionnelle des
  marqueurs `sla_warning_sent_at` et `sla_breach_sent_at`. Les marqueurs sont
  remis à `NULL` à chaque nouvelle soumission ou retour en modération.
- L'alerte est envoyée aux administrateurs par SMS et push. Elle est déclarée
  critique et ne révèle aucune donnée personnelle du propriétaire ; seules
  l'identification de l'annonce et les minutes sont incluses.
- Les valeurs sont surchargeables par `MODERATION_SLA_MINUTES`,
  `MODERATION_WARNING_MINUTES` et `MODERATION_WATCH_INTERVAL_MINUTES`.
  L'avertissement doit rester inférieur au délai cible ; la cadence doit être
  comprise entre 1 et 59 minutes.

## Conséquences et limites

- Une tâche retardée au-delà de 120 minutes peut envoyer l'avertissement et le
  dépassement au même passage.
- L'alerte est « au plus une fois » par seuil et par soumission. Une panne
  après réservation du marqueur mais avant la mise en file peut empêcher la
  notification ; l'état SLA dans la file admin reste la source de vérité.
- Le calcul se base sur `moderation_submitted_at`. Il ne change pas le score,
  le statut de l'annonce ni la décision humaine.
