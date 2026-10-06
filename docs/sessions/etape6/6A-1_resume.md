# Lot 6A-1 — Fondations du paiement CinetPay

## Livré
- `config/cinetpay.php`
- `app/Enums/PaymentStatus.php`, `PaymentPurpose.php`
- `app/Services/Payments/` : `Contracts/{PaymentGateway,SignatureVerifier}`, `Data/{PaymentIntent,GatewayInitResult,GatewayStatusResult}`,
  `Exceptions/PaymentGatewayException`, `CinetPayClient`, `CinetPaySignatureVerifier`
- `app/Models/PaymentWebhookLog.php`
- `app/Console/Commands/PaymentsCheckSchema.php`
- 2 migrations : extension de `payments` (additive), création de `payment_webhook_logs`
- Tests : `Unit/Payments/{CinetPaySignatureVerifierTest,PaymentStatusTest}`, `Feature/Payments/{CinetPayClientTest,PaymentsSchemaTest}`

## Actions manuelles (dans cet ordre)
1. Extraire le zip à la racine du projet Laravel (là où se trouve `artisan`).
2. Ajouter au `.env` : `CINETPAY_API_KEY`, `CINETPAY_SITE_ID`, `CINETPAY_SECRET_KEY`, `CINETPAY_NOTIFY_URL`
   (ex. `https://ton-domaine/api/webhooks/cinetpay`), `CINETPAY_RETURN_URL`. Ne jamais commiter ces valeurs.
3. `php artisan migrate:status` puis `php artisan migrate`.
4. `php artisan payments:check-schema` : colle-moi la sortie complète si elle signale un problème.
5. `vendor\bin\pest tests/Unit/Payments tests/Feature/Payments`.
6. Aucune nouvelle dépendance composer (Http facade de Laravel).

## Vérifié ici
`php -l` sur tous les fichiers PHP : OK. Vérificateur de signature et enum exécutés hors Laravel : 9/9.
Les tests Pest n'ont PAS pu être exécutés (pas d'accès à ton dépôt) : à lancer chez toi.

## Hypothèses à confirmer
- Modèle `App\Models\Payment` existant, timestamps Laravel standard.
- Ordre des champs de signature et codes CinetPay (`625`, `662`) à valider en bac à sable.
