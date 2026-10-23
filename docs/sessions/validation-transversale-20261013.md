# Validation transversale — 2026-10-13

## Contrôles exécutés

| Domaine | Résultat |
|---|---|
| API — Pest | 596 réussis, 4 ignorés, 1 818 assertions ; 471,74 s. Les tests Gemini réels sont ignorés faute de `GEMINI_API_KEY`. |
| API — PHPStan | Niveau 5, aucune erreur. Le cache PHPStan a été vidé avant le dernier passage réussi. |
| API — Pint | 44 fichiers PHP remis au format ; `vendor/bin/pint --test` réussi. |
| API — dépendances | `composer validate`, `composer audit` et `composer check-platform-reqs` réussis. |
| Migrations | Toutes les migrations ont réussi sur un nouveau schéma MySQL jetable ; le schéma créé pour ce contrôle a ensuite été supprimé. |
| Recherche | Meilisearch répond sur `/health` ; les tests d'intégration de recherche passent. Le contrôle de performance a mesuré 74,8 ms pour une requête sur 3 000 annonces. Cette mesure unique n'est pas un p95. |
| Web | ESLint, TypeScript, 86 tests Vitest, build Next.js et E2E Playwright réussis. L'E2E hors-ligne a réussi une fois lors de cette reprise. |
| Mobile | Expo mis à jour de `57.0.27` à `57.0.28` (patch) ; Expo Doctor : 21/21 contrôles réussis ; `tsc --noEmit` réussi. |
| CI | `.github/workflows/quality.yml` ajoute des jobs API/MySQL/Meilisearch, Web/Playwright et Mobile. Le YAML est vérifié avec Prettier et l'image Meilisearch est alignée sur la version locale ; l'exécution GitHub attend la publication de la branche. |

## Avis de dépendances et limites

- Audit npm Web : 5 avis hauts, uniquement dans les dépendances de développement ;
  aucun avis sur les dépendances d'exécution.
- Audit npm Mobile : 15 avis hauts et 7 modérés, aucun critique. La simulation
  de correction indique que supprimer tous les avis avec `--force`
  rétrograderait Expo jusqu'à la version majeure 44. Aucune mise à jour forcée
  n'a été appliquée.
- Les quatre tests Gemini restent ignorés sans clé configurée localement. Aucun
  secret ni compte externe n'a été demandé ou ajouté au dépôt.
- Les recettes Android/HTTPS, modération avec un compte admin réel, WebSocket
  et push sur appareil restent manuelles. L'étape paiement demeure suspendue ;
  aucun paiement réel n'a été tenté.
- La conservation et la purge des CNI restent soumises à une décision
  métier/juridique. La mesure de recherche ne remplace pas un test p95 sous
  charge représentative, qui nécessite un volume et un environnement cibles.
