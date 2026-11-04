# ImmoAfrica API

API REST Laravel 12 pour ImmoAfrica, versionnée sous `/api/v1`.

## Prérequis locaux

- PHP 8.2 ou supérieur ;
- Composer ;
- MySQL 8 via WAMP ;
- Redis/Memurai ;
- Meilisearch pour les tests de recherche réels ;
- Node.js uniquement pour les outils des autres applications du monorepo.

Les paiements, SMS, OCR, antivirus et préautorisations restent simulés par défaut en local et en
test. Les drivers mock sont refusés en production. Les paiements réels restent suspendus par la
décision [`0036`](../docs/decisions/0036-suspension-etape6-dependances-externes.md).

## Installation locale

```powershell
cd C:\wamp64\www\immoafricatest\immoafrica\api
composer install
Copy-Item .env.example .env
php artisan key:generate
php artisan migrate
```

Configurer ensuite MySQL, Redis, Meilisearch, les disques de fichiers et les variables métier dans
`.env`. Ne jamais mettre de secret dans Git.

## Développement

```powershell
php artisan serve
php artisan queue:work --tries=3
php artisan schedule:work
```

L'endpoint de contrôle est `GET /api/v1/ping`.

## Validation

La commande Composer standard exécute Pint, PHPStan, Pest et Composer Audit :

```powershell
composer run validate-backend
```

Le script appelle Pest directement avec `memory_limit=1G` au lieu de passer par
`artisan test`. Les tests de traitement des photos utilisent GD via Intervention Image ;
le runner Artisan réinitialisait le plafond PHP à 128 MiB dans cet environnement Windows,
ce qui provoquait un épuisement mémoire alors que la suite était saine. La limite explicite
permet de valider la suite complète sans désactiver ni réduire les tests.

Commandes individuelles utiles :

```powershell
vendor\bin\pint --test
vendor\bin\phpstan analyse --memory-limit=1G --no-progress
php artisan test --compact
composer audit --no-interaction
php artisan route:list --path=api/v1
php artisan schedule:list
php artisan migrate:status
php artisan payments:check-schema
```

La suite locale ne nécessite pas Meilisearch. Les tests qui l'utilisent affichent un skip explicite
si le service n'est pas joignable. La suite Gemini nécessite `GEMINI_API_KEY`.

## Paiements et scheduler

Le `PaymentsServiceProvider` enregistre les routes de paiement, la policy, le limiteur de lecture
et les traitements planifiés :

- `RetryPendingPayments` toutes les cinq minutes ;
- `payments:apply-late-penalties` quotidiennement à 06:00, de manière idempotente.

Les montants sont calculés côté serveur. Une signature de webhook invalide est rejetée. La recette
avec CinetPay sandbox, le séquestre bancaire et les flux sortants ne sont pas activés.

## Données personnelles

Les documents CNI sont stockés sur le disque privé et leurs chemins ne sont pas exposés par les
ressources publiques. La rétention et la purge complète des documents restent à finaliser avant
l'utilisation de documents réels. Voir [`AUDIT-BACKEND.md`](../docs/security/AUDIT-BACKEND.md).

## Documentation de reprise

- [`docs/sessions/backend-final/00-baseline.md`](../docs/sessions/backend-final/00-baseline.md)
- [`docs/sessions/backend-final/02-matrice-couverture.md`](../docs/sessions/backend-final/02-matrice-couverture.md)
- [`docs/recette/RECETTE-BOUT-EN-BOUT.md`](../docs/recette/RECETTE-BOUT-EN-BOUT.md)
- [`docs/security/DONNEES-ET-CONTROLES.md`](../docs/security/DONNEES-ET-CONTROLES.md)
