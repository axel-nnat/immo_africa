# Mettre la démo ImmoAfrica en ligne sur Render (gratuit)

Le site, l'API et la recherche tournent chez Render. La base et les photos sont chez Supabase.
Ne partage jamais les mots de passe et les clés de ce guide, même dans le chat.

## 1. Mettre le code sur GitHub

1. Sur GitHub, crée un dépôt **privé** et vide nommé `immoafrica-demo`.
2. Dézippe le projet, ouvre un terminal dans son dossier (celui qui contient `api`, `web` et `deploy`) et lance, avec ton nom d'utilisateur GitHub :

```
git init -b main
git add .
git commit -m "Démo ImmoAfrica"
git remote add origin https://github.com/TON-NOM/immoafrica-demo.git
git push -u origin main
```

## 2. Récupérer trois valeurs dans Supabase

Projet `immoafrica`, région Frankfurt.

1. **Adresse de la base** : bouton **Connect**, puis **Session pooler**. Copie l'adresse qui commence par `postgresql://postgres.` et finit par `:5432/postgres`. Remplace `[YOUR-PASSWORD]` par le mot de passe de la base.
2. **Clés des photos** : **Storage**, puis la page de configuration **S3**. Vérifie que l'accès S3 est activé et crée une clé d'accès. Copie l'**Access key ID** et la **Secret access key** : la seconde ne s'affiche qu'une fois.

L'espace de stockage des photos est créé automatiquement.

## 3. Créer le service dans Render

**New**, puis **Web Service**, puis choisis le dépôt `immoafrica-demo`. N'utilise pas « Blueprint ».

| Champ | Valeur |
|---|---|
| Language | Docker |
| Branch | main |
| Region | Frankfurt |
| Root Directory | laisser vide |
| Instance Type | **Free** |
| Dockerfile Path (Advanced) | `./deploy/render/Dockerfile` |
| Docker Build Context Directory (Advanced) | `.` |
| Health Check Path (Advanced) | `/manifest.webmanifest` |

Variables d'environnement :

| Nom | Valeur |
|---|---|
| `DB_URL` | l'adresse de la base, avec le mot de passe |
| `AWS_ACCESS_KEY_ID` | Access key ID de Supabase |
| `AWS_SECRET_ACCESS_KEY` | Secret access key de Supabase |
| `APP_SECRET` | une longue suite de caractères au hasard. Garde-la et ne la change plus : elle protège les numéros de CNI |
| `ADMIN_PHONE` | ton numéro, sous la forme `+237XXXXXXXXX` |

Lance la création. La première construction prend plusieurs minutes. Quand les journaux affichent `ImmoAfrica est prêt`, ouvre l'adresse en `.onrender.com`.

## 4. Se connecter

Les SMS sont simulés. Demande un code sur le site, puis ouvre l'onglet **Logs** de Render et cherche `SMS MOCK` : le code à 6 chiffres est sur cette ligne, valable 5 minutes.

Le numéro `ADMIN_PHONE` est administrateur et peut approuver les annonces. Utilise un autre numéro pour publier.

## Limites

- Le site s'endort après 15 minutes sans visite. La visite suivante attend son réveil.
- Supabase met le projet en pause après environ une semaine sans activité. Clique sur « Resume project » pour le relancer.
- **N'envoie que de faux documents.** Les pièces d'identité et les dossiers de location sont effacés à chaque redémarrage, et le contrôle antivirus est simulé.
- **Paiement des loyers, de la caution et des mises en avant : fermé.** Les écrans s'affichent, mais le bouton de paiement indique que le service n'est pas encore ouvert. Pour les essayer sans argent réel, ajoute la variable `PAYMENTS_SIMULATED_ON_STAGING` avec la valeur `true` dans Render : chaque paiement porte alors la mention « simulé ». Les réservations à la journée sont déjà simulées.
- Les photos sont limitées à 8 Mo. Évite les vidéos : elles sont refusées au-delà de 10 Mo.

## En cas de problème

| Message dans les journaux | Solution |
|---|---|
| `ERREUR DE CONFIGURATION` | La suite du message dit quelle variable corriger |
| `password authentication failed` | Le mot de passe dans `DB_URL` est faux |
| `could not translate host name` ou `Network is unreachable` | Reprends l'adresse **Session pooler**, pas « Direct connection » |
| `AccessDenied` ou `SignatureDoesNotMatch` à l'ajout d'une photo | Recrée la clé S3 dans Supabase |

## Relais Cloudflare (accès depuis le Cameroun)

Certains opérateurs camerounais bloquent les adresses de Render : `….onrender.com` ne s'ouvre pas, ni en Wi-Fi ni en données mobiles, et les aperçus WhatsApp restent vides. Le relais `deploy/cloudflare/worker.js` répond depuis Cloudflare, qui n'est pas bloqué, et transmet tout au site Render. C'est gratuit.

1. Crée un compte gratuit sur https://dash.cloudflare.com, puis, dans **Workers et Pages**, choisis ton sous-domaine `….workers.dev`.
2. Dans un terminal, dans le dossier `deploy/cloudflare` :
   ```
   npx wrangler login
   npx wrangler deploy
   ```
   L'adresse du relais s'affiche, par exemple `https://www.ton-sous-domaine.workers.dev` (le site actuel : `https://www.immoafricacm.workers.dev`).
3. Dans Render, onglet **Environment** :
   - `PUBLIC_SITE_URL` = l'adresse du relais ;
   - `PROXY_KEY` = une longue suite de caractères au hasard (bouton **Generate**).
4. Donne la même clé au relais : `npx wrangler secret put PROXY_KEY`, puis colle-la.
5. **Save, rebuild, and deploy** dans Render. Partage désormais l'adresse du relais, pas celle en `onrender.com`.

## Administration depuis le site

Une fois connecté (lien « Espace équipe » en bas de chaque page), tout se gère
sans revenir sur Render :

- **Tableau de bord** (`/admin`) : visiteurs par jour, pages vues, clics
  WhatsApp et appels, liens les plus cliqués, provenance et appareils.
  Statistiques anonymes (ni cookie, ni adresse IP), gardées 13 mois.
- **Réglages** (`/admin/reglages`) : numéro WhatsApp et d'appel, email,
  réseaux sociaux, membres de l'équipe, mot de passe.

`CONTACT_WHATSAPP` / `ADMIN_PHONE` ne servent plus que de valeur par défaut.
`ADMIN_PASSWORD` n'est réappliqué que si sa valeur change dans Render : c'est
le moyen de secours en cas d'oubli du mot de passe.
