# Décision 0041 — Fiche annonce web

- **Date :** 2026-10-05
- **Statut :** adoptée pour le lot 8B-0

## Rendu et contrat

- La fiche est une route serveur `/annonce/{id}` qui s'appuie sur les
  endpoints publics existants. Une annonce non publiée, non visible sans
  authentification, reste un 404 ; l'API demeure l'autorité de visibilité.
- Le seul adaptateur API de la fiche traduit les formes brutes en types
  `ListingDetail` et `PublicInspection`. Aucun champ `moderation_*` ni
  `risk_*` n'est exposé dans ces modèles front.
- La vue de détail est prop-only, sans `fetch` ni état client, pour être
  réutilisable dans la vue hors-ligne des lots suivants. Les liens statiques et
  les images medium à dimensions fixées ne créent pas de chunk client propre à
  cette route.
- Le repère descriptif est affiché avant le quartier et la ville. Aucun badge
  de vérification ni profil propriétaire n'est affiché sans donnée source
  explicite dans l'API ; aucun téléphone n'est rendu.

## Vérification et coût de chargement

- La page de production mesure 462 225 octets de First Load JS non compressé,
  identiques à la page d'accueil ; aucun chunk n'est propre à la fiche.
- Outillage de test : Vitest 4.1.11, Testing Library React 16.3.3 et jsdom
  27.0.1, épinglés exactement. Le Node local est 24.15.0 ; les versions
  vérifiées sont compatibles avec cette version et React 19.
- Le build et les tests ne modifient pas l'API ni le schéma de données.
