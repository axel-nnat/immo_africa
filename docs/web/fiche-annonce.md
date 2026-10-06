# Fiche annonce web — Étape 8B-0

La page `/annonce/{id}` consomme les routes publiques existantes :

- `GET /api/v1/listings/{id}` fournit l'annonce publiée et `display_location`.
- `GET /api/v1/listings/{id}/inspection` fournit l'Indice ImmoAfrica, les six
  notes de catégorie et les points de vigilance. Un 404 signifie qu'il n'y a
  pas encore d'inspection ; un 404 de la fiche annonce déclenche la page 404.

`src/lib/api/listings.ts` est l'unique adaptateur entre la réponse API et les
types publics `ListingDetail` / `PublicInspection`. Les données de modération,
le score de risque interne, les identifiants d'inspecteur et les données de
contact ne font pas partie de ces types. Les appels serveur ont un délai
maximal de huit secondes et distinguent `not_found` de `unavailable`.

`ListingDetailView` est un composant serveur pur qui ne reçoit que ses props.
Il ne fait aucun appel réseau. Il montre le repère avant le quartier et la
ville, le prix, les charges et le dépôt avant les autres informations, les
équipements, les photos medium différées et l'inspection si elle existe. Aucun
badge de titre vérifié ou profil propriétaire n'est inventé lorsque l'API ne
fournit pas ces faits.

## Tests et vérification

Les versions des outils ajoutés sont épinglées : Vitest 4.1.11,
`@testing-library/react` 16.3.3 et jsdom 27.0.1. Les scripts sont
`npm run test`, `npm run lint` et `npm run typecheck`.

Vérification du build de production avec Next.js 16.3.1/Turbopack :

- `/annonce/[id]` : **462 225 octets** de First Load JS non compressé.
- Le jeu de chunks est identique à celui de la page d'accueil ; la fiche
  statique n'ajoute aucun chunk client propre à la route.

Les vérifications de build et de test sont locales. La route reste dépendante
de `API_BASE_URL` et d'une API disponible au rendu serveur.
