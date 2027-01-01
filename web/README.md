# ImmoAfrica — site web

Next.js 16.5.3 (App Router, React 19, Tailwind 4), servi avec l'API Laravel (`../api`).
Vue d'ensemble du projet et du site en ligne : [`../README.md`](../README.md).

## Démarrer

```bash
npm install
API_BASE_URL=http://localhost:8000 NEXT_PUBLIC_API_BASE_URL=http://localhost:8000 npm run dev
```

- `API_BASE_URL` : adresse de l'API vue par le serveur Next (lue à l'exécution).
- `NEXT_PUBLIC_API_BASE_URL` : adresse publique du site (lue au build ; remplacée au démarrage
  sur Render).
- `NEXT_PUBLIC_CONTACT_WHATSAPP` : numéro par défaut (l'équipe le change dans Réglages).

## Vérifier

```bash
npx tsc --noEmit -p .   # types
npx eslint src          # lint
npx vitest run          # tests
npx next build          # build de production
```

## Repères dans le code

- `src/lib/launch.ts` : `LAUNCH_MODE` (phase de lancement : contact sans compte, équipe qui publie).
- `src/app/` : pages (`annonce/[id]`, `recherche`, `publier`, `favoris`, `admin/*`…).
- `src/components/tour/` : visite virtuelle 360° (Photo Sphere Viewer, chargé à l'ouverture).
- `src/components/listings/` : fiche d'annonce, galerie 3D, favoris, partage, lieux proches.
- `src/components/admin/` : tableau de bord, demandes, réglages, propriétaires.
- `src/components/layout/Analytics.tsx` : statistiques de visite anonymes.
- `src/lib/siteSettings*.ts` : coordonnées du site, lues depuis l'API (gardées 5 minutes).
- `public/sw.js` : service worker (page hors ligne, cache des photos) — généré par
  `scripts/generate-service-worker.mjs`.

Les textes s'adressent à des visiteurs, pas à des développeurs : phrases simples, en français,
sans jargon technique.
