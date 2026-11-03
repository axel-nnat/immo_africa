# Baseline de finalisation backend

Date : 2026-11-03  
Branche : `chore/backend-finalization`  
Snapshot initial : `0d12a7d chore: snapshot avant finalisation backend`

## Résultats avant les corrections de cette phase

| Contrôle | Résultat |
|---|---|
| Pest complet | 596 passés, 4 ignorés, 1 818 assertions |
| PHPStan | 0 erreur avec `--memory-limit=1G` |
| Pint | réussi |
| Routes API v1 | 58 routes |
| Scheduler | 6 tâches visibles ; les traitements de paiement n'étaient pas tous enregistrés |
| `composer audit` | 1 avis moyen sur `symfony/mime` 7.4.19 |
| Worktree | modifications locales sur le traitement photo, le lock Composer et la baseline PHPStan |

## Tests ignorés

Les tests conditionnels suivants nécessitent un service ou une clé externe et restent explicitement
ignorés lorsque cette dépendance est absente :

- recherche Scout/Meilisearch ;
- performance de recherche ;
- vérification des recherches sauvegardées avec Meilisearch ;
- intégration Gemini sans `GEMINI_API_KEY`.

Chaque test affiche la dépendance manquante et la commande ou le service à démarrer.

## Corrections appliquées après le snapshot

- `symfony/mime` mis à jour vers 7.4.22 ;
- `PaymentsServiceProvider` enregistré ;
- chargement manuel redondant des routes CinetPay supprimé ;
- `RetryPendingPayments` conservé dans le scheduler ;
- `payments:apply-late-penalties` planifiée quotidiennement à 06:00 ;
- bindings CinetPay centralisés dans `PaymentsServiceProvider` ;
- limiteur `payments-read` centralisé dans `PaymentsServiceProvider` ;
- garde-fou ajouté contre les drivers mock en production.

## Validation après le lot

| Contrôle | Résultat |
|---|---|
| `composer run-script validate-backend` | réussi |
| Pest complet | 600 passés, 4 ignorés, 1 828 assertions |
| PHPStan | 0 erreur |
| Pint | réussi |
| `composer audit` | aucun avis |
