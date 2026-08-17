# 0003 — Outils de qualité, deux documents maîtres, et bootstrap Sanctum

**Statut :** actée à l'Étape 0.

## Deux documents maîtres coexistent dans le projet

`ImmoAfrica_Prompt_Maitre_Developpement.md` et `ImmoAfrica.docx` (« Version Ultra-Détaillée »)
contiennent tous deux les 15 étapes, avec des différences mineures : PHPStan niveau ≥ 5 (.md) vs
≥ 6 (.docx) ; mention explicite de `docker-compose.yml` et Jest/Cypress dans le corps du prompt
Étape 0 côté .docx seulement. Le prompt collé tel quel dans cette conversation pour l'Étape 0
correspond mot pour mot à `ImmoAfrica_Prompt_Maitre_Developpement.md`.

**Convention retenue pour la suite du projet :** `ImmoAfrica_Prompt_Maitre_Developpement.md` fait foi
pour le texte littéral de chaque prompt d'étape (c'est aussi le seul des deux référencé par le guide
produit de la maquette existante) ; `ImmoAfrica.docx` reste une source secondaire utile pour du détail
d'implémentation quand il ne contredit pas le premier. En cas de doute au démarrage d'une étape
future, relire ce fichier avant de coller un prompt.

## PHPStan : niveau 5, pas 6

Conséquence directe du choix ci-dessus. Niveau 5 est plus permissif que 6 (moins de vérifications
sur les types de retour et les propriétés) — plus facile à durcir progressivement (5 → 6 → 8) qu'à
assouplir. `phpstan.neon` est activé dès cette étape (pas reporté à l'Étape 13) : la Section C.1 le
liste comme convention permanente, et l'ajouter après 13 étapes de code accumulé est bien plus
coûteux que de partir avec dès le départ, sur une base de code encore minuscule.

## `php artisan install:api` — le correctif le plus important de cette étape

Depuis Laravel 11, `composer create-project laravel/laravel` ne crée plus `routes/api.php` et
n'installe plus Sanctum par défaut (changement volontaire du framework). Sans lancer
`php artisan install:api` juste après la création du projet :
- `routes/api.php` n'existe pas → les routes de ce dépôt (`/v1/ping`, et tout ce qui suivra à
  l'Étape 1) ne sont jamais chargées ;
- la table `personal_access_tokens` n'existe pas → aucun jeton Sanctum ne peut être émis, ce qui
  bloque directement l'Étape 1 (« API sans état : jetons Sanctum », Section C.2).

`install:api` installe Sanctum via Composer, publie sa migration, crée `routes/api.php`, et modifie
`bootstrap/app.php` pour y déclarer `api: __DIR__.'/../routes/api.php'`. **Il n'ajoute en revanche PAS
automatiquement le trait `HasApiTokens` au modèle `User`** (vérifié — c'est une étape manuelle même
avec `install:api`) : le modèle `User` fourni dans ce dépôt l'inclut déjà pour cette raison.

`bootstrap/app.php` fourni dans ce dépôt représente l'état final voulu (routing api + gestion
d'erreurs + tel que `install:api` l'aurait généré, avec nos personnalisations en plus) : une fois
`install:api` exécuté, il suffit de **remplacer entièrement** le fichier généré par celui fourni ici,
sans rien perdre.
