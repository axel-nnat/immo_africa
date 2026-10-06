# Lot 6C-2 — Registre de commissions

## Prérequis
Lots 6A à 6C-1 et 6B-2 installés (468 passed / 4 skipped confirmés le 2026-10-01).

## Nature du lot
Livre de comptes + interface de résolution de l'agent. **Sans effet sur le comportement actuel** : le résolveur par défaut répond « pas d'agent »
(le listener ne crée aucune commission tant que 6C-3 n'a pas branché le vrai lien agent ↔ transaction). Aucun versement n'est exécuté.

## Livré
- `config/commission.php` (REMPLACE celui du 6C-1 : une seule clé ajoutée, `beneficiary`)
- Migration `commissions` ; enums `CommissionStatus`, `CommissionBeneficiary` ; modèle `Commission`
- `app/Services/Commission/` : `CommissionService`, `CommissionContext`, `Contracts/CommissionContextResolver`, `NullCommissionContextResolver`
- Listener `AccrueCommissionOnPlanCompleted`
- Tests : `Unit/Commission/CommissionStatusTest`, `Feature/Payments/{CommissionServiceTest,AccrueCommissionListenerTest}` + `tests/Support/CommissionTestHelpers.php`
- Décision 0034

## Actions manuelles
1. Extraire le zip à la racine du projet Laravel (accepter le remplacement de `config/commission.php`).
2. `php artisan migrate`
3. `vendor\bin\pest tests/Feature/Payments tests/Unit/Commission` puis la suite complète (attendu : environ 490 passed, 4 skipped).
4. (Optionnel) `.env` : `COMMISSION_BENEFICIARY=agent` (défaut) ou `platform`.

## Vérifié ici
`php -l` : OK. Tests Pest non exécutés (pas d'accès au dépôt).

## Hypothèses à confirmer
- `UniqueConstraintViolationException` disponible (Laravel 10+) : utilisé pour la course entre deux événements simultanés.
- Le conteneur injecte la valeur par défaut (null) pour un paramètre d'interface non lié et nullable : couvert par `AccrueCommissionListenerTest` (cas « sans résolveur »).
