# Lot 6B-1 — Règles pures : fractionné, pénalité, répartition des frais

## Livré
- `config/payments.php`
- `app/Services/Payments/Installments/{Installment,InstallmentPlanner,LatePenaltyCalculator}.php`
- `app/Services/Payments/Fees/{FeeSplit,FeeSplitter}.php`
- Tests : `Unit/Payments/{InstallmentPlannerTest,LatePenaltyCalculatorTest,FeeSplitterTest}`, `Feature/Payments/PaymentRulesConfigTest`
- `docs/decisions/0031-fractionne-penalite-frais.md`

## Nature du lot
Services PURS (aucune base de données, aucune dépendance à `leases` ni à `payments`) : ils ne touchent donc
aucun fichier existant. Risque de régression nul.

## Actions manuelles
1. Extraire le zip à la racine du projet Laravel. Aucun `migrate`. Aucune dépendance composer.
2. `vendor\bin\pest tests/Unit/Payments tests/Feature/Payments`
3. Valider (ou corriger) les 4 chiffres de `config/payments.php` : ce sont des propositions.

## Vérifié ici
`php -l` : OK. Logique exécutée hors Laravel : 17 contrôles sur 17 (découpage, reliquat, bornes du délai de grâce,
arrondi supérieur, pénalité unique, frais 50/50). Tests Pest non exécutés ici.

## Pour le Lot 6B-2 (branchement) — fichiers à me fournir
`EscrowService.php`, `LeaseController.php`, `RentPaymentController.php`, `Lease.php`, `RentPayment.php`,
le bloc de routes des baux, `PaymentPolicy.php` (version actuelle) et la sortie de `php artisan schedule:list`.
