# Rapport de vérification — 8R P0

Date : 2026-10-07  
Branche : `main`  
Commit de départ vérifié : `8844b47`

## Résultats des commandes

| Contrôle | Commande | Résultat réel |
|---|---|---|
| Pest complet | `cd api; composer test` | `Tests: 4 skipped, 596 passed (1818 assertions)` ; durée `480.71s` ; code de sortie 0. |
| PHPStan | `cd api; vendor/bin/phpstan analyse --memory-limit=1G --no-progress` | `[OK] No errors` ; code de sortie 0. |
| Baseline | SHA-256 avant/après PHPStan | Identique : `587C993DBD4A1112F1F755E6358ECCE17C3C50D5B5BC0738B63009B65F247F82`. Aucun diff de `api/phpstan-baseline.neon`. |
| Vitest | `cd web; npm test` | `Test Files 11 passed (11)` ; `Tests 86 passed (86)` ; code de sortie 0. |
| ESLint | `cd web; npm run lint` | Code de sortie 0, aucune erreur ni aucun avertissement. |
| TypeScript | `cd web; npm run typecheck` (`tsc --noEmit`) | Code de sortie 0. |
| Build web | `cd web; npm run build` | Code de sortie 0 ; Next.js compile et vérifie les types ; Service Worker Workbox généré (`4 files, 7750 bytes precached`). |
| Playwright E2E, exécution 1 | `cd web; npm run test:e2e` | `1 passed (51.6s)` ; code de sortie 0. |
| Playwright E2E, exécution 2 | `cd web; npm run test:e2e` | `1 passed (42.7s)` ; code de sortie 0. |
| Playwright E2E, exécution 3 | `cd web; npm run test:e2e` | `1 passed (43.4s)` ; code de sortie 0. |
| Composer audit | `cd api; composer audit` | `No security vulnerability advisories found.` |
| Composer manifest | `cd api; composer validate --no-check-publish` | `./composer.json is valid`. |
| Espaces Git | `git diff --check` | Aucun problème. |

Les trois exécutions Playwright ont validé le cache des 50 fiches, l'éviction
LRU, la persistance après rechargement, puis l'accès à la fiche et à la liste
hors-ligne. Pendant deux exécutions, Next.js a aussi écrit
`The destination stream closed early` dans sa sortie de serveur ; les tests
Playwright ont néanmoins terminé avec succès, sans retry ni échec de test.

## Archives restaurées et suivies

Les fichiers déplacés dans le répertoire local ignoré ont été restaurés depuis
la version suivie du commit de départ, sans supprimer leurs copies de
quarantaine :

| Fichier | SHA-256 | Vérification Git |
|---|---|---|
| `ImmoAfrica_Etape8_Lot8A-3.zip` | `5B74C70FCB6B447450B640F1B485A808FE23798CF685030E5ED6EFA43F357988` | Suivi par Git ; blob de travail identique à `HEAD`. |
| `ImmoAfrica_Etape8_Lot8B-0.zip` | `E622E5F4BACCA9F8085AF09061463364E1CA032A5DAE7798D9752C875BA11B3D` | Suivi par Git ; blob de travail identique à `HEAD`. |

Les sept fichiers de référence et scripts sous `api/` qui avaient également
été déplacés ont été restaurés à leurs chemins suivis.

## Commits et publication

- Correctif Playwright isolé : `test: tolerate offline fallback on page reload`.
- Rapport de résultats isolé : `test: record 8R P0 verification`.
- Push : à confirmer après publication de ces commits sur `origin/main`.

## Portée non couverte par ce gate

Ce rapport ne vaut pas recette HTTPS sur téléphone, validation de la
modération avec un compte d'administration réel, ni décision sur la rétention
des CNI et les services OCR/antivirus simulés. Ces conditions ne sont pas
couvertes par les commandes de ce gate P0.
