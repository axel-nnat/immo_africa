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
├── web/       → Next.js 16.3.1 — site web + PWA
├── mobile/    → Expo SDK 57 (React Native + TypeScript)
└── docs/
    ├── sessions/    → un fichier par session de travail (résumés "à conserver")
    └── decisions/   → décisions d'architecture actées, courtes et datées
```

Trois projets autonomes (chacun son `package.json`/`composer.json`), pas d'outil de workspace —
plus simple à faire vivre en solo, session par session.

Pas de `docker-compose.yml` dans ce dépôt : l'environnement de développement local tourne en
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

## Le rituel de continuité entre sessions (mode gratuit)

Une nouvelle discussion Claude, même dans le même Projet, ne « voit » pas le code déjà recopié dans
votre dépôt local. Ce dépôt est organisé pour limiter la casse à chaque coupure de session :

1. **`docs/sessions/`** garde une trace lisible, sur votre disque, de chaque session passée —
   indépendamment de l'historique de conversation Claude. Chaque fichier contient exactement le
   bloc `### Résumé de session à conserver` produit en fin de session.
2. **`docs/decisions/`** évite de re-justifier à chaque nouvelle session les choix déjà tranchés
   (nommage, structure d'une table, niveau PHPStan, versions de framework...) — une nouvelle session
   peut les relire avant de proposer quoi que ce soit qui les contredirait.
3. **Au début d'une nouvelle session**, collez le contenu du dernier fichier de `docs/sessions/`
   dans le prompt de reprise (Section F du document maître). Voir
   `docs/sessions/etape-00-session02-20260816.md` pour l'exemple le plus récent.

## Où en est le projet

**Étape 0 (Cadrage & fondations) — en cours de finalisation.**

- `api/` : fonctionnel et vérifié de bout en bout (migrations, Pint, PHPStan niveau 5, Pest,
  `/api/v1/ping`).
- `web/` : scaffoldé et vérifié (`eslint` et `tsc --noEmit` passent, `strict: true` confirmé).
- `mobile/` : scaffoldé et vérifié (`eslint` en configuration flat passe).
- `docs/` : en cours de mise à jour avec les décisions de versions (Laravel 12, Next.js 16.3.1) et
  d'environnement (WAMP natif).

Voir `docs/sessions/etape-00-session02-20260816.md` pour le détail complet et la liste des points
restants avant de considérer l'Étape 0 close et de repasser la Grille d'évaluation « sans
exception » (Section D du document maître).

## Règles non négociables (rappel — Tome I, chapitre 7)

Jamais de frais caché · jamais un bien publié sans vérification dans la mesure du possible · jamais
une caution ailleurs que sous séquestre bancaire · jamais un utilisateur traité comme une simple
ligne de base de données · toujours les prix en FCFA, jamais en euros · un ton sans jargon technique.
