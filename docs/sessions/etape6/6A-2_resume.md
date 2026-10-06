# Lot 6A-2 — Webhook, contre-vérification, idempotence, relance

## Prérequis
Lot 6A-1 installé, migré, `payments:check-schema` au vert, tests 6A-1 verts.

## Livré
- `app/Services/Payments/{PaymentService,WebhookResult}.php`
- `app/Events/{PaymentSucceeded,PaymentFailed}.php`
- `app/Http/Controllers/Payments/{CinetPayWebhookController,PaymentController}.php`, `app/Http/Resources/PaymentResource.php`
- `app/Policies/PaymentPolicy.php`
- `app/Jobs/Payments/{ProcessCinetPayNotification,RetryPendingPayments}.php`
- `app/Providers/PaymentsServiceProvider.php`, `routes/payments.php`
- Tests : `tests/Support/PaymentTestHelpers.php`, `Feature/Payments/{CinetPayWebhookTest,PaymentServiceTest,RetryPendingPaymentsTest,PaymentShowTest}`
- Docs : `docs/api/etape6-paiements.md`, `docs/decisions/0030-...`

## Actions manuelles (dans cet ordre)
1. Extraire le zip à la racine du projet Laravel.
2. **Enregistrer le provider** dans `bootstrap/providers.php` :
   `App\Providers\PaymentsServiceProvider::class,` (à ajouter à la liste existante).
3. `php artisan route:list --path=payments` puis `--path=webhooks` : 3 routes attendues.
4. `vendor\bin\pest tests/Feature/Payments tests/Unit/Payments`.
5. Suite complète : `vendor\bin\pest` (base de référence avant l'étape : 241 passed / 4 skipped, plus les tests des Lots 5B/5C).
6. Recette bac à sable CinetPay : le `CINETPAY_NOTIFY_URL` doit être une URL HTTPS publique (en local :
   tunnel de type cloudflared/ngrok). Paie un petit montant de test et vérifie `payment_webhook_logs`.
   **Point critique** : si les notifications réelles sont rejetées en `rejected_signature`, colle-moi une ligne de
   `payment_webhook_logs.payload` (sans secret) : l'ordre des champs dans `config/cinetpay.php` se corrige sans toucher au code.
7. Un worker de file (`php artisan queue:work`) et le scheduler (`schedule:run`) doivent tourner.

## Vérifié ici
`php -l` sur tous les fichiers PHP : OK. Les tests Pest n'ont pas pu être exécutés (pas d'accès à ton dépôt).

## Hypothèses à confirmer
- `App\Models\Payment` et `App\Models\User` existent (factory `User::factory()` disponible).
- Si `payments` a des colonnes NOT NULL non gérées, `payments:check-schema` les liste : ajuste `makePayment()`
  (tests) et `PaymentService::initiate()`.
- Format JSON : réponses minimales (`message`, resource plate). À aligner sur ton format standard de l'Étape 0 si différent
  (2 fichiers : `PaymentController`, `CinetPayWebhookController`).

## Prochain lot
6B : branchement d'`EscrowService` sur `PaymentSucceeded`, endpoints de simulation limités à local/testing,
fractionné + pénalité, frais dossier/bail. J'aurai besoin de : `EscrowService.php`, `LeaseController.php`,
`RentPaymentController.php`, `app/Models/Lease.php`, `app/Models/RentPayment.php`, le bloc routes des baux.
