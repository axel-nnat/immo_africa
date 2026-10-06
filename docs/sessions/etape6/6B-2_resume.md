# Lot 6B-2 — Échéancier de versements (stockage, règlement, pénalités)

## Prérequis
Lots 6A-1, 6A-2, 6B-1, 6C-1 installés et verts (436 passed / 4 skipped confirmés le 2026-09-30).

## Nature du lot
Aucune dépendance à `EscrowService`, `Lease`, `RentPayment` : AUCUN fichier existant n'est modifié par le zip.
Deux actions manuelles minimales (ci-dessous) sont nécessaires, et chacune a une conséquence silencieuse si oubliée.

## Livré
- 2 migrations : `installment_plans`, `payment_installments`
- Enums `InstallmentPlanStatus`, `InstallmentStatus` ; modèles `InstallmentPlan`, `PaymentInstallment`
- `InstallmentPlanService` (création, ouverture du paiement, règlement), événement `InstallmentPlanCompleted`
- Listener `SettleInstallmentOnPaymentSucceeded`
- Commande `payments:apply-late-penalties`
- `InstallmentPlanController` + policies `InstallmentPlanPolicy`, `PaymentInstallmentPolicy` + `routes/installments.php`
- Tests : `InstallmentPlanServiceTest`, `InstallmentSettlementTest`, `ApplyLatePenaltiesTest`, `InstallmentPlanApiTest` + helper `tests/Support/InstallmentTestHelpers.php`
- Docs : décision 0033, `docs/api/etape6-echeanciers.md`

## Actions manuelles (dans cet ordre)
1. Extraire le zip à la racine du projet Laravel.
2. **`bootstrap/app.php`** — dans la closure `then:` déjà existante, ajouter sous la ligne `payments.php` :
   `require base_path('routes/installments.php');`
   (oubli = 404 sur les 2 routes : classe de bug n°10).
3. `php artisan migrate:status` puis `php artisan migrate`.
4. **`routes/console.php`** — ajouter (et vérifier avec `php artisan schedule:list`) :
   ```php
   use Illuminate\Support\Facades\Schedule;
   Schedule::job(new \App\Jobs\Payments\RetryPendingPayments)->everyFiveMinutes()->withoutOverlapping();
   Schedule::command('payments:apply-late-penalties')->dailyAt('06:00')->withoutOverlapping();
   ```
   La première ligne répare aussi un oubli du Lot 6A-2 : sans elle, les paiements sans notification ne sont jamais re-vérifiés.
5. `php artisan event:list` : l'événement `PaymentSucceeded` doit afficher `SettleInstallmentOnPaymentSucceeded`.
6. `vendor\bin\pest tests/Feature/Payments` puis la suite complète.

## Vérifié ici
`php -l` sur tous les fichiers PHP : OK. Les tests Pest n'ont PAS été exécutés (pas d'accès au dépôt).

## Hypothèses à confirmer
- Découverte automatique des listeners active (par défaut sous Laravel 12) : le test « listener réellement enregistré » la vérifie.
- `User::factory()` et `tests/Support/PaymentTestHelpers.php` (livré au Lot 6A-2) présents.

## Prochain lot — 6B-3 (branchement du séquestre)
Il me faut toujours `inputs_6B2.txt` (script `tools/collect-6B2-inputs.ps1` du Lot 6C-1). Contenu prévu : `InstallmentPlanCompleted` →
`EscrowService`, création des échéanciers à la création du bail (choix du nombre de versements par le locataire), simulations admin
limitées à local/testing, accès administrateur dans `PaymentPolicy` et `InstallmentPlanPolicy`, frais de dossier/bail en vrais paiements.
