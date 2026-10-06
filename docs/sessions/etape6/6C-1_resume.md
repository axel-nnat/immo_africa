# Lot 6C-1 — Calcul de commission (pur) + outils de diagnostic

## Livré
- `config/commission.php`
- `app/Services/Commission/{CommissionRate,Commission,CommissionCalculator}.php`
- `app/Console/Commands/DbDumpColumns.php` — `php artisan db:dump-columns <tables...>`
- `tools/collect-6B2-inputs.ps1` — rassemble en un fichier tout ce qu'il faut pour le Lot 6B-2
- Tests : `Unit/Commission/{CommissionCalculatorTest,CommissionRateTest}`, `Feature/Payments/CommissionConfigTest`
- `docs/decisions/0032-commission-agent.md`

## Nature du lot
Calcul PUR (aucune base de données, aucun fichier existant modifié) + une commande de lecture seule.
Risque de régression nul. Aucune migration, aucune dépendance composer.

## Actions manuelles
1. Extraire le zip à la racine du projet Laravel.
2. `vendor\bin\pest tests/Unit/Commission tests/Feature/Payments`
3. Lancer `powershell -ExecutionPolicy Bypass -File tools\collect-6B2-inputs.ps1` depuis le dossier `api`, relire
   `inputs_6B2.txt` (code et noms de colonnes uniquement), puis me le transmettre.
4. Répondre aux 4 questions de la décision 0032.

## Vérifié ici
`php -l` : OK. Calcul exécuté hors Laravel : 18 contrôles sur 18. Un contrôle avait d'abord échoué à cause d'une
valeur ATTENDUE erronée dans mon test (pas du code) : corrigée. Tests Pest non exécutés ici.

## Hypothèses à confirmer
- `Schema::getColumns()` disponible (déjà utilisé par `payments:check-schema`, validé chez toi).
