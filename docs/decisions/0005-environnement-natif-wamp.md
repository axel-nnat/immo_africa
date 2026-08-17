# 0005 — Environnement de développement natif (WAMP + Memurai), pas de `docker-compose.yml`

**Statut :** actée à l'Étape 0 (session 02, 16/08/2026).

## Constat

Le zip original (`immoafrica-etape0.zip`, généré le 15/08) contenait un `docker-compose.yml`
proposant trois services conteneurisés : MySQL, Redis et Meilisearch. Docker Desktop n'est **pas
disponible** sur la machine de développement actuelle. Ce fichier ne peut donc pas être utilisé tel
quel et n'a **pas été recopié** dans le vrai dépôt.

## Décision

L'infrastructure locale tourne entièrement en natif, sans conteneurs :

- **MySQL** : celui fourni par WAMP64 (pas d'installation séparée). Base `immoafrica`, utilisateur
  `immoafrica` / mot de passe `immoafrica`, host `127.0.0.1:3306`.
- **Redis** : remplacé par **Memurai**, un service Windows natif compatible Redis, port 6379, sans
  mot de passe.
- **Meilisearch** : pas installé à ce stade — reporté à l'Étape 3, aucune fonctionnalité de
  l'Étape 0 ne s'y connecte.

## Conséquence directe sur MySQL/WAMP : moteur de table

WAMP crée les tables en **MyISAM par défaut**, pas InnoDB. C'était la cause racine des erreurs
`1071 Specified key was too long; max key length is 1000 bytes` rencontrées sur `users.email` et
`neighborhood_indices.(city, neighborhood)`. Le réglage `innodb_default_row_format=dynamic` dans
`my.ini` n'avait aucun effet tant que les tables n'étaient pas en InnoDB.

**Correctif retenu** : forcer explicitement `'engine' => 'InnoDB'` sur la connexion `mysql` dans
`config/database.php`, plutôt que de dépendre de la configuration du serveur WAMP. Complété par
`Schema::defaultStringLength(191)` dans `AppServiceProvider::boot()` (nécessaire même sous InnoDB
avec `utf8mb4`, indépendamment du problème MyISAM).

## Pourquoi ce n'est pas juste un contournement temporaire

Documenter ce choix ici évite deux pièges pour une future session ou un futur contributeur :

1. **Ne pas réintroduire `docker-compose.yml`** en pensant simplifier l'installation — il ne
   correspond pas à l'environnement réel de développement de ce projet et induirait en erreur
   quiconque tenterait `docker compose up`.
2. **Ne pas retirer `'engine' => 'InnoDB'`** de `config/database.php` en le prenant pour un réglage
   superflu — c'est le correctif qui a réellement résolu le bug des clés trop longues, et son
   retrait ferait réapparaître l'erreur `1071` dès la prochaine `migrate:fresh` sur cette machine.

## Limite connue, non bloquante

Le chemin du projet contient un espace : `C:\wamp64\www\immoafrica test\immoafrica\`. Cet espace a
déjà causé un bug de parallélisme PHPStan (voir `phpstan.neon`,
`parallel.maximumNumberOfProcesses: 1`). À renommer sans espace un jour ; pas urgent tant qu'on
contourne au cas par cas.
