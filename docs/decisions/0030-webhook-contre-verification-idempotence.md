# Décision 0030 — Webhook CinetPay : signature, contre-vérification, idempotence (Lot 6A-2)

Date : 2026-09-30

1. **Webhook léger** : vérification de signature + journalisation + mise en file. Aucun effet métier dans la requête HTTP.
2. **Contre-vérification obligatoire** (doc CinetPay : la notification peut arriver plusieurs fois et ne porte pas
   les vraies valeurs) : statut, montant et devise sont relus auprès de CinetPay avant toute validation.
3. **Jamais de succès automatique en cas d'anomalie** : montant différent, ou paiement reçu après expiration/échec
   → `needs_review` + log de niveau `alert`. Aucun événement `PaymentSucceeded`.
4. **Idempotence** : verrou de ligne (`lockForUpdate`) + statut `succeeded` définitif → un seul `PaymentSucceeded`.
5. **Pas d'endpoint de création côté client** : les montants sont dérivés du bail/de la candidature (Lot 6B).
6. **Relance** : uniquement pour les pannes de passerelle. Un refus explicite n'est jamais relancé automatiquement.
7. **Écriture via `forceFill`** : indépendant de `$fillable` (piège de l'Étape 5). Statut lu via `PaymentStatus::fromValue()`.

## Limites connues
- Une notification tardive portant la référence d'une tentative ANTÉRIEURE (avant relance d'initiation) renverra
  `404 unknown_payment` et sera journalisée. Risque faible (relance seulement après échec de création de session),
  mais à surveiller dans `payment_webhook_logs`.
- L'appel HTTP de relance d'initiation s'exécute pendant un verrou de ligne (timeout 15 s).
- L'accès administrateur à `GET /payments/{id}` est ajouté au Lot 6B.
