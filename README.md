# ImmoAfrica — Monorepo

Plateforme immobilière pour le Cameroun (pilote Douala → Yaoundé → Kribi, extension visée zone
CEMAC) : une couche de confiance (vérification d'identité et de titre foncier au MINDCAF, inspection
terrain à 47 critères, paiement sous séquestre bancaire), d'intelligence (scoring, IA
conversationnelle, prédiction de prix) et d'accompagnement (agents certifiés, partenaires,
médiation).

Ce dépôt suit la feuille de route en 15 étapes du document
`ImmoAfrica_Prompt_Maitre_Developpement.md` (document maître faisant foi — voir
`docs/decisions/0003-outils-qualite-et-installation.md`).

## Structure

```
immoafrica/
├── api/       → Laravel 12 (PHP 8.2) — API REST /api/v1, jetons Sanctum
├── web/       → Next.js 16.5.3 — site web + PWA
├── mobile/    → Expo SDK 57 (React Native + TypeScript)
├── deploy/    → mise en ligne : démo Render ou serveur Ubuntu
└── docs/
    ├── sessions/    → un fichier par session de travail (résumés "à conserver")
    └── decisions/   → décisions d'architecture actées, courtes et datées
```

Trois projets autonomes (chacun son `package.json`/`composer.json`), pas d'outil de workspace —
plus simple à faire vivre en solo, session par session.

Docker ne sert qu'à la mise en ligne (`deploy/`) : l'environnement de développement local tourne en
infrastructure **native** (WAMP pour MySQL et PHP, Memurai pour Redis), Docker Desktop n'étant pas
disponible sur la machine de développement actuelle. Voir
`docs/decisions/0005-environnement-natif-wamp.md` pour le détail et les raisons de ce choix.

## Démarrage rapide

```bash
# Infrastructure locale — voir docs/decisions/0005-environnement-natif-wamp.md
# MySQL et PHP via WAMP64 (WAMP doit déjà tourner), Redis via Memurai (service Windows natif,
# port 6379, sans mot de passe). Meilisearch n'est pas requis avant l'Étape 3.

# API — voir api/README.md pour la séquence complète
cd api && composer install && php artisan migrate && php artisan serve
# ... puis suivre api/README.md

# Web
cd web && npm install && npm run dev

# Mobile
cd mobile && npm install && npx expo start
```


## Mise en ligne

- Démo gratuite (Render et Supabase) : [`deploy/RENDER.md`](deploy/RENDER.md).
- Vrai serveur Ubuntu : [`deploy/SERVEUR.md`](deploy/SERVEUR.md).

## Où en est le projet

**État actuel — Étape 8 en cours de validation, non close.**

- `api/` : Laravel 12 ; à la reprise du 2026-10-07, Pest complet : 596 passés / 4 ignorés,
  PHPStan niveau 5 sans erreur et `composer audit` sans avis. La recette sur base fraîche
  reste à faire.
- `web/` : Next.js 16.5.3 ; tests Vitest, lint, typecheck et build réussis. Le cache IndexedDB
  et le Service Worker sont implémentés ; l'E2E hors-ligne n'a pas pu être exécuté faute de
  Chromium disponible et la recette HTTPS sur mobile reste nécessaire. Son audit npm conserve
  5 avis hauts de dépendances de développement (chaîne ESLint), sans avis en production.
- `mobile/` : Expo SDK 57 ; audit npm à cette reprise : 22 avis (15 hauts, 7 modérés, aucun
  critique). Ne pas appliquer de mise à jour forcée qui change de majeure Expo.
- Mises à jour du 2026-12-28 : Next.js 16.5.3 et dépendances PHP à jour (`composer audit` et audit
  web de production sans avis). Restent des avis modérés dans les outils de développement web et
  mobile, dont le seul correctif proposé est une rétrogradation majeure. L'API est verrouillée
  pour PHP 8.2 (`config.platform`).
- Site web : connexion par SMS, publication, mes annonces, messages, profil et modération. Next relaie
  les requêtes connectées (`/api/session`, `/api/backend/*`) ; `API_BASE_URL` est lue à l'exécution,
  `NEXT_PUBLIC_API_BASE_URL` au build. Le worker `php artisan queue:work` doit tourner : il prépare les photos.
- Dossier de location : dépôt en 4 étapes (`/annonce/{id}/dossier`), suivi (`/mes-demandes`) et réponse du
  propriétaire (`/demandes-recues`). Les pièces vont sur le disque privé `local` : il faut un stockage qui survit aux
  redémarrages, et PHP réglé sur `upload_max_filesize=10M` et `post_max_size=20M` au minimum. Les frais de dossier ne
  sont pas encore encaissés, et l'antivirus est simulé : ne pas accepter de vraies pièces d'identité en l'état.
- Réservation à la journée (`/annonce/{id}/reserver`), bail et loyers (`/mon-bail`, `/locations`), mise en avant
  (`/mes-annonces/{id}/mettre-en-avant`), identités et inspections (`/admin/identites`, `/admin/inspections`). Les
  paiements sont simulés en local et fermés ailleurs tant qu'aucune clé CinetPay n'est posée (décision 0042). La grille
  d'inspection se charge avec `php artisan db:seed --class=InspectionCriteriaSeeder`, et `php artisan schedule:run` doit
  tourner chaque minute (retards de loyer, réservations sans réponse, fin des mises en avant).
- Compte administrateur : `php artisan immoafrica:make-admin +237XXXXXXXXX --name="Prénom"`.
- Photos d'annonces : `MEDIA_STORAGE_DRIVER=local` en développement (lancer une fois
  `php artisan storage:link`), `s3` avec les clés Cloudflare R2 et `AWS_URL` en production.
- `docs/` : consulter [`MANIFEST Étape 8`](docs/sessions/etape8/MANIFEST.md) pour l'état des
  lots, les preuves et les vérifications restantes. L'Étape 8 n'est pas déclarée close avant
  les recettes manuelles et l'E2E.
- Les contrôles et lacunes connus pour les données personnelles, notamment les documents CNI,
  sont consignés dans [`Données et contrôles observés`](docs/security/DONNEES-ET-CONTROLES.md) ;
  les mocks OCR/antivirus et l'absence de politique de rétention interdisent encore un pilote
  avec documents réels.

Voir `docs/sessions/etape-00-session02-20260816.md` pour le détail complet et la liste des points
restants avant de considérer l'Étape 0 close et de repasser la Grille d'évaluation « sans
exception » (Section D du document maître).

## Règles non négociables (rappel — Tome I, chapitre 7)

Jamais de frais caché · jamais un bien publié sans vérification dans la mesure du possible · jamais
une caution ailleurs que sous séquestre bancaire · jamais un utilisateur traité comme une simple
ligne de base de données · toujours les prix en FCFA, jamais en euros · un ton sans jargon technique.
