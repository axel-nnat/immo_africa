# Étape 3 — Lot 3C : Vue recherche et carte

Le frontend Next.js local reçoit la vue `/recherche`, les filtres, les résultats groupés ou filtrés, la carte Leaflet avec clustering, les types API et le formatage FCFA.

Dépendances ajoutées : `leaflet`, `react-leaflet`, `react-leaflet-cluster` et `@types/leaflet`.

Configuration locale : copier `web/.env.local.example` vers `web/.env.local`, puis ajuster `API_BASE_URL` si l'API Laravel n'est pas accessible sur `http://localhost:8000`.

Validations attendues depuis `web/` :

```powershell
npm install
npm run lint
npx tsc --noEmit
npm run build
```
