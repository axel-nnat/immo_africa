# ImmoAfrica — API (Laravel 11)

## Bootstrap initial (une seule fois)

Ce dépôt ne contient **pas** de `vendor/` ni de `composer.json` généré : ces fichiers viennent de
Laravel lui-même. La séquence ci-dessous crée le projet Laravel, l'équipe (Sanctum, Pest, Larastan),
puis copie les fichiers de ce dépôt par-dessus.

```bash
# 1. Créer le projet Laravel à la racine du monorepo (pas dans ce dossier api/ lui-même,
#    qui deviendra le contenu du projet une fois les fichiers copiés).
composer create-project laravel/laravel:^11.0 api-tmp
cd api-tmp

# 2. ÉTAPE CRITIQUE — sans elle, routes/api.php et Sanctum n'existent pas
#    (voir docs/decisions/0003). Laravel 11 ne les installe plus par défaut.
php artisan install:api
# (peut demander confirmation pour installer des dépendances : acceptez)

# 3. Pest (le document maître demande explicitement des tests Pest, pas PHPUnit)
composer require pestphp/pest pestphp/pest-plugin-laravel --dev --with-all-dependencies
php artisan pest:install

# 4. Larastan (analyse statique — Section C.1)
composer require larastan/larastan --dev

# 5. Copier PAR-DESSUS les fichiers de ce dépôt (bootstrap/app.php, app/, routes/api.php,
#    database/migrations/, tests/Feature/ApiResponseFormatTest.php, .env.example,
#    pint.json, phpstan.neon) — vous pouvez tout écraser sans rien perdre, le
#    bootstrap/app.php fourni inclut déjà ce que install:api aurait généré.
cp -r ../api/. .   # ajustez le chemin selon où vous avez extrait le zip
cd ..
rm -rf api && mv api-tmp api

# 6. Configuration
cd api
cp .env.example .env
php artisan key:generate
# éditez .env : lancez `docker compose up -d` à la racine du monorepo pour
# obtenir MySQL/Redis/Meilisearch sans rien installer nativement.

# 7. Migrations — testez l'index spatial ISOLÉMENT en premier (voir docs/decisions/0004) :
php artisan migrate --path=database/migrations/2026_08_15_000005_add_spatial_index_to_listings_table.php
# si ça passe (ou même si ça échoue — l'app reste fonctionnelle sans, voir la décision 0004) :
php artisan migrate

# 8. Vérifier la chaîne qualité
./vendor/bin/pint
./vendor/bin/phpstan analyse
php artisan test
php artisan serve
curl http://localhost:8000/api/v1/ping
```

## Prérequis

PHP 8.3, Composer, MySQL 8 (ou via `docker compose up -d` à la racine), Redis, Node 20+ (pour `web/`
et `mobile/`, pas pour `api/`).

## Ce que contient ce dossier à ce stade (Étape 0)

- 16 fichiers de migration (`database/migrations/`) : 15 tables métier (dont `users`, complétée par
  une migration séparée, jamais remplacée) + 1 migration isolée pour l'index spatial.
- 15 modèles Eloquent squelettes (`app/Models/`) : `$fillable`, `$casts`, relations. Aucune logique
  métier (score de fiabilité, Indice ImmoAfrica, machine à états...) — celle-ci arrive étape par
  étape, en services dédiés et testés, jamais noyée dans un contrôleur.
- Réponse JSON standard (`app/Http/Responses/ApiResponse.php`) branchée sur toutes les exceptions
  API courantes dans `bootstrap/app.php`.
- Deux limiteurs de débit nommés (`api`, `otp`) dans `AppServiceProvider`.
- Un unique endpoint, `/api/v1/ping`, pour valider toute la chaîne (routage, réponse standard,
  test Pest).

Voir `../docs/decisions/` pour le détail argumenté de chaque choix de schéma, et
`../docs/sessions/etape-00-session01-20260815.md` pour le résumé de cette session.
