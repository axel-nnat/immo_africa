# 0023 — Choix techniques du Lot 3C (vue carte Next.js)

**Date :** 12 septembre 2026  
**Étape :** 3, Lot 3C (Recherche, carte & alertes)  
**Statut :** Actée

Le frontend existant est un scaffold Next.js 16.3.1 / React 19.2.8. Le lot conserve ces versions et ajoute Leaflet, React Leaflet et le clustering pour afficher les résultats de recherche sur une carte.

`/recherche` reste un Server Component : les filtres modifient l'URL, puis la page recharge les résultats côté serveur via `API_BASE_URL`. Leaflet est chargé uniquement côté client avec `dynamic(..., { ssr: false })` afin d'éviter l'accès à `window` pendant le rendu serveur.

Le type frontend reflète manuellement `ListingSearchResource`. Les coordonnées servent aux marqueurs et les classes d'usage déterminent leur couleur. Les badges de vérification propriétaire ne sont pas affichés tant que l'API ne fournit pas cette donnée.

La variable `API_BASE_URL` est documentée dans `web/.env.local.example` et doit être ajustée à l'URL Laravel locale avant le démarrage du frontend.
