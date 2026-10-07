# ImmoAfrica — Plan détaillé de clôture de l'Étape 8

Emplacement conseillé : `docs/sessions/etape8/PLAN-CLOTURE-ETAPE8.md`
Rédigé le 6 octobre 2026, à partir de la dernière suite Pest : **596 passés, 4 ignorés, 0 échec (1 818 assertions)**.

Légende : **[Axel]** = à faire par toi · **[Copilot]** = à confier à Copilot avec le prompt du lot · **[Gate]** = porte de sortie : on ne passe pas au lot suivant si un seul point échoue.

---

## 0. Où en est-on (preuves, pas déclarations)

| Lot | Statut | Preuve |
|---|---|---|
| 8A-1 Modération API | Clos | Commits `c19ce3e`, `1751680`, décision 0038 |
| 8A-2 SLA + explications du risque | Clos | Idem, décision 0039, tests aux bornes 89/90/119/120/121 |
| 8A-3 Repère + audit SMS | **Code présent, clôture à confirmer** | Tests `ListingLocationFormatterTest` (10), `SmsSegmentCounterTest` (5), `NotificationAuditTest` (3), `ListingLocationTest` (2) = **+20 tests**, et 576 + 20 = 596 : le compte tombe juste |
| 8B-0 Fiche annonce | À faire | — |
| 8B-1 Cache 50 annonces | À faire (kit de démarrage disponible) | — |
| 8B-2 Service Worker / PWA | À faire | — |
| 8B-3 Tests E2E + recette hors-ligne | À faire | — |
| 8C Interface de modération | À faire | — |
| Clôture | À faire | — |

Ordre imposé : **8A-3 (à clore) → 8B-0 → 8B-1 → 8B-2 → 8B-3 → 8C → clôture.** Estimation : 7 à 10 sessions gratuites.

---

## 1. Gate G0 — Confirmer que 8A-3 est réellement clos (avant tout le reste)

Des tests présents ne prouvent pas que le lot est livré. Vérifie les quatre éléments, dans cet ordre :

```powershell
cd C:\wamp64\www\immoafricatest\immoafrica
git log --oneline -8                                             # commits de 8A-3 présents ?
git status --short                                               # fichiers 8A-3 encore non committés ?
Test-Path docs\sessions\etape8\ImmoAfrica_Etape8_Lot8A-3.zip     # zip miroir produit ?
Get-ChildItem docs\decisions | Select-Object -Last 3 Name        # décision du lot présente ?
cd api
vendor\bin\phpstan analyse --memory-limit=1G --no-progress       # attendu : [OK] No errors
git diff --stat -- phpstan-baseline.neon                         # attendu : aucune sortie (baseline inchangée)
php artisan notifications:audit                                  # le tableau d'audit s'affiche
```

| Résultat | Action |
|---|---|
| Tout est là | G0 franchie |
| Code non committé | **[Copilot]** : « Committe le lot 8A-3 par chemins explicites, sans trailer, puis produis le zip miroir, la décision et la mise à jour du MANIFEST » |
| PHPStan signale des erreurs | Corriger avant de continuer ; la baseline ne doit jamais grossir |
| Zip ou décision absents | **[Copilot]** : les produire (règle commune 12) |

**Deux actions de ménage à faire maintenant :**

1. **Mémoire PHP.** Cette dernière suite a été lancée avec `php -d memory_limit=512M`, alors que les précédentes passaient sans. La suite grossit. Ajoute un script Composer (`"test": "php -d memory_limit=512M vendor/bin/pest"`) pour que Copilot et toi lanciez toujours la même commande.
2. **Worktree sale.** Des changements non committés des Étapes 6 et 7 traînent encore (réservations, paiements, routes, `AppServiceProvider`). Committe-les par thème, après Pest et PHPStan verts, puis committe `docs/sessions/etape8/CONCEPTION.md`. Chaque lot qui touche `routes/api.php` sera plus simple et plus sûr.

---

## 2. Commande de vérification standard (à lancer à la fin de CHAQUE lot)

```powershell
cd C:\wamp64\www\immoafricatest\immoafrica\api
vendor\bin\pint --test
php -d memory_limit=512M vendor\bin\pest
vendor\bin\phpstan analyse --memory-limit=1G --no-progress
cd ..\web
npm run lint
npm run typecheck      # ou: npx tsc --noEmit
npm test               # Vitest
npm run build
npx playwright test    # à partir du lot 8B-3
```

Vérifie les noms réels des scripts dans `web/package.json`. Note à chaque lot : les chiffres Pest (passés/ignorés), le résultat PHPStan, les chiffres Vitest/Playwright.

---

## 3. Lot 8B-0 — Fiche annonce web

**Entrée :** G0 franchie. `display_location` disponible dans l'API (8A-3).

| Qui | Action |
|---|---|
| [Axel] | Coller le prompt de `8B-0_fiche-annonce.md` dans Copilot |
| [Copilot] | P1 : client d'API typé, page `/annonce/[id]`, composant d'affichage pur. P2 : Vitest. P3 : mesure du JS initial |
| [Axel] | Ouvrir `http://localhost:3000/annonce/{id}` avec une annonce publiée, puis avec une annonce non publiée (doit donner 404). Regarder la page en limitation « Slow 3G » dans les outils de développement |

**[Gate 8B-0]**
- [ ] Annonce publiée affichée ; non publiée en 404.
- [ ] Prix en FCFA, gras, police mono ; repère descriptif en premier ; aucun téléphone.
- [ ] Aucune clé `moderation_*` ni `risk_*` dans les types, le rendu et les données de test.
- [ ] Le composant d'affichage ne fait aucun appel réseau (prérequis du hors-ligne).
- [ ] « First Load JS » de `/annonce/[id]` consigné dans la décision.
- [ ] Lint, typecheck, Vitest, build verts ; Pest et PHPStan inchangés.

**Commits attendus :** `feat: fiche annonce web` · `chore: outillage de test web (vitest)`
**Livrables :** `docs/web/fiche-annonce.md`, décision, MANIFEST, `inputs_8.txt`, `ImmoAfrica_Etape8_Lot8B-0.zip`.
**Piège :** le front n'a ni fiche ni tests aujourd'hui ; si Copilot change de bibliothèque de test, refuse (Vitest, version épinglée).

---

## 4. Lot 8B-1 — Cache hors-ligne des 50 dernières annonces

**Entrée :** G 8B-0 franchie. Choisir UNE voie : kit de démarrage (recommandé) **ou** prompt d'origine, jamais les deux.

| Qui | Action |
|---|---|
| [Axel] | Vérifier les préconditions de `8B-1_DEMARRAGE.md`, dézipper le kit à la racine du dépôt SANS committer, coller le prompt de l'étape 1 |
| [Copilot] | P0 : valider le kit dans le vrai dépôt et aligner les listes blanches sur `ListingDetail` et `PublicInspection`. P2 : `indexedDbStore.ts` (écriture + éviction dans UNE transaction), suite « contrat » sur IndexedDB avec `fake-indexeddb`. P3 : île cliente et mention d'ancienneté |
| [Axel] | Dans le navigateur (outils de développement, onglet Application, IndexedDB) : consulter 3 annonces et vérifier la base `immoafrica-offline` ; aucune donnée privée ne doit apparaître |

**[Gate 8B-1]**
- [ ] 50 annonces exactement conservées ; la 51e évince la plus ancienne ; reconsulter ne crée aucun doublon.
- [ ] Même suite « contrat » verte sur la mémoire ET sur IndexedDB.
- [ ] Un test avec un objet piégé prouve qu'aucun champ privé n'atteint le stockage.
- [ ] Un échec de stockage (quota simulé) ne casse jamais la page.
- [ ] Hausse du JS initial de la fiche ≤ 3 Ko gzip par rapport à 8B-0.
- [ ] Les 57 tests du kit tournent dans le vrai dépôt.

**Commits attendus :** `feat: cache hors-ligne des annonces (logique pure)` · `feat: stockage IndexedDB et île cliente du cache`
**Piège :** si les clés réelles de `ListingDetail` diffèrent des hypothèses du kit, la liste blanche stockerait un instantané vide. Le test d'alignement demandé en P0.2 sert à le détecter.

---

## 5. Lot 8B-2 — Service Worker, manifeste, vue hors-ligne

**Entrée :** G 8B-1 franchie. Rappel : un Service Worker ne fonctionne pas en `next dev` ; tout se valide sur `next build` puis `next start`.

| Qui | Action |
|---|---|
| [Axel] | Coller le prompt de `8B-2_service-worker-pwa.md` |
| [Copilot] | P1 : vue hors-ligne autonome (`public/offline/`). P2 : `public/sw.js`, fonction `shouldHandle`, enregistrement en production. P3 : manifeste, bannière « mode hors-ligne actif » |
| [Axel] | Contrôle manuel : `npm run build` puis `npm run start`, consulter 2 annonces, onglet Application > Service Workers, cocher « Offline », recharger |

**[Gate 8B-2]**
- [ ] Après 2 annonces consultées puis coupure du réseau : la liste et les 2 fiches restent lisibles.
- [ ] `/admin`, `/api/admin`, les POST, les requêtes avec `Authorization` et l'API Laravel ne sont jamais interceptés (tests sur `shouldHandle`).
- [ ] Aucun `innerHTML` dans `viewer.js` (`Select-String -Path web\public\offline\viewer.js -Pattern innerHTML` ne renvoie rien).
- [ ] `NEXT_PUBLIC_SW_ENABLED=false` : le Service Worker n'est plus enregistré ; la procédure de désinscription est documentée.
- [ ] Les constantes IndexedDB du viewer sont identiques à celles de `constants.ts` (test de cohérence).
- [ ] Manifeste valide, icônes 192/512/maskable présentes.

**Commits attendus :** `feat: service worker et vue hors-ligne` · `feat: manifeste PWA et bannière hors-ligne`
**Piège :** une ancienne version du Service Worker peut rester active chez un utilisateur ; vérifier le nettoyage des caches d'anciennes versions et l'absence de `skipWaiting` automatique.

---

## 6. Lot 8B-3 — Tests de bout en bout et recette hors-ligne

| Qui | Action |
|---|---|
| [Axel] | Coller le prompt de `8B-3_tests-et-recette-hors-ligne.md` |
| [Copilot] | Playwright (Chromium), serveur d'API simulé, 7 scénarios, test Slow 3G, rédaction de `RECETTE-8B.md` |
| **[Axel]** | **Exécuter `RECETTE-8B.md` sur un vrai téléphone Android** (voir 6.1) et la signer |

**[Gate 8B-3]**
- [ ] Les 7 scénarios passent en production, 3 exécutions de suite sans échec aléatoire.
- [ ] Le scénario LRU prouve : 52 consultations, 50 conservées, 2 absentes.
- [ ] Le budget Slow 3G est consigné ; le JS initial de la fiche reste ≤ 200 Ko gzip.
- [ ] `RECETTE-8B.md` remplie et signée par toi.

### 6.1 Recette manuelle 8B sur Android (à exécuter, 20 minutes)

1. Déployer ou exposer le build de production sur ton réseau local (ou un hébergement de test en HTTPS : un Service Worker exige HTTPS, sauf `localhost`).
2. Ouvrir le site dans Chrome Android ; installer l'application (menu > Ajouter à l'écran d'accueil).
3. Consulter 3 annonces en ligne (au moins une avec repère descriptif).
4. Activer le mode avion.
5. Rouvrir l'application depuis l'icône : la bannière « mode hors-ligne actif » s'affiche.
6. Ouvrir la liste hors-ligne : les 3 annonces sont là, la plus récente d'abord.
7. Ouvrir chacune : prix en FCFA, repère, date de consultation et mention « informations susceptibles d'avoir changé ».
8. Ouvrir une annonce jamais consultée : message clair, jamais un écran vide.
9. Vérifier qu'aucun numéro de téléphone n'apparaît nulle part.
10. Désactiver le mode avion : la bannière disparaît, la navigation normale reprend.

---

## 7. Lot 8C — Interface de modération

**Entrée :** G 8B-3 franchie.

| Qui | Action |
|---|---|
| [Axel] | Disposer d'un compte admin de test (numéro réel recevant les SMS en environnement de test). Coller le prompt de `8C_interface-moderation.md` |
| [Copilot] | P1 : relais d'authentification et liste blanche des routes. P2 : pages de connexion, file et détail. P3 : E2E, documentation, `RECETTE-8C.md` |
| **[Axel]** | **Exécuter `RECETTE-8C.md`** (voir 7.1) et la signer |

**[Gate 8C]**
- [ ] Le jeton Sanctum n'est lisible ni par JavaScript ni dans aucune réponse (test).
- [ ] Un compte non admin ne peut pas ouvrir de session admin (test).
- [ ] Le relais refuse au moins 8 chemins piégés (`..`, chemins encodés, méthodes interdites, identifiants non numériques, routes admin hors modération).
- [ ] Les POST sont refusés si l'en-tête `Origin` ne correspond pas à l'hôte.
- [ ] La limitation de débit du relais est testée.
- [ ] `/admin` n'apparaît dans aucun cache du Service Worker (test complété depuis 8B-3).
- [ ] Une décision prise dans l'interface produit la même ligne `admin_logs` que par l'API.
- [ ] Les erreurs 409 (« déjà traitée », « médias en cours de traitement ») s'affichent en langage clair.

**Commits attendus :** `feat: relais d'authentification admin` · `feat: interface de modération des annonces` · `test: e2e de l'interface de modération`

### 7.1 Recette manuelle 8C (admin)

1. Se connecter avec un vrai compte admin : demande de code, réception du SMS, saisie, accès à la file.
2. Tenter la connexion avec un compte non admin : refus, aucun cookie posé.
3. Vérifier dans les outils de développement : le cookie `immoafrica_admin` est marqué `HttpOnly`, `Secure` (en HTTPS), `SameSite=Strict`, et n'est lisible par aucun script (`document.cookie`).
4. Créer 3 annonces en attente d'âges différents (voir 8.2) : la file les trie de la plus ancienne à la plus récente avec les bonnes pastilles de délai.
5. Approuver l'une : le propriétaire reçoit le SMS, l'annonce devient visible dans la recherche.
6. Rejeter une autre avec un motif réel et un message.
7. Demander une correction sur la troisième.
8. Vérifier dans `admin_logs` : 3 lignes, avec avant/après et motif.
9. Laisser la session expirer (ou supprimer le cookie) : redirection vers la connexion, sans perte du message de décision en cours.

---

## 8. Recette manuelle du backend (lots 8A) — à faire une fois, avant la clôture

La Grille D exige une recette manuelle par étape. Les lots 8A n'en ont pas encore. Vérifie les noms de colonnes dans la migration `2026_10_04_020000_add_moderation_sla_alert_fields` avant de lancer les commandes.

### 8.1 Cycle de modération
1. Publier une annonce en brouillon, puis la soumettre : statut `pending_moderation`, `moderation_submitted_at` renseigné.
2. Dans la recherche publique : l'annonce n'apparaît pas.
3. Approuver via l'API : elle apparaît dans la recherche, le propriétaire reçoit le SMS.
4. Modifier le prix de l'annonce publiée : elle repasse en `pending_moderation` et disparaît de la recherche.

### 8.2 SLA
```powershell
cd api
php artisan tinker
# Dans tinker : vieillir une annonce en attente (adapte l'identifiant)
App\Models\Listing::where('id', 123)->update(['moderation_submitted_at' => now()->subMinutes(95)]);
exit
php artisan moderation:watch-sla    # attendu : UN avertissement aux administrateurs
php artisan moderation:watch-sla    # attendu : aucun doublon
# Puis 125 minutes :
#   update(['moderation_submitted_at' => now()->subMinutes(125)]) puis relancer la commande :
#   attendu : UNE alerte de dépassement, sans doublon à la relance
php artisan schedule:list           # la commande apparaît, cadence configurée
```

### 8.3 Notifications et repère
```powershell
php artisan notifications:audit                 # tableau des canaux, critique, segment SMS
# Dans .env : NOTIFY_SMS_DUPLICATE=false puis php artisan config:clear
# Vérifier : plus de SMS pour les notifications critiques, SAUF l'OTP ; push et WhatsApp inchangés
# Remettre NOTIFY_SMS_DUPLICATE=true
```
Consulter une annonce avec repère, puis sans : `display_location` suit la règle « repère d'abord, sans doublon de quartier ».

---

## 9. Clôture — Étape 8 (dernière session)

**Entrée :** lots 8A-3, 8B-0, 8B-1, 8B-2, 8B-3, 8C livrés et committés ; recettes 8A, 8B, 8C faites.

| # | Action | Qui |
|---|---|---|
| 1 | Lancer la commande de vérification standard (section 2) et noter tous les chiffres | [Axel] |
| 2 | Coller le prompt de `9_cloture-etape8.md` | [Axel] → [Copilot] |
| 3 | Repasser la Grille D lot par lot (tableau 9.1) | [Copilot], contrôle [Axel] |
| 4 | Vérifier que `RECETTE-8B.md` et `RECETTE-8C.md` sont signées | [Axel] |
| 5 | Produire `RAPPORT-CLOTURE.md`, le tableau des décisions et la dette assumée | [Copilot] |
| 6 | Régénérer `inputs_8.txt`, mettre à jour MANIFEST, README, `docs/web`, `docs/api` | [Copilot] |
| 7 | Produire `ImmoAfrica_Etape8_Cloture.zip` et l'étiquette Git `etape-8` | [Copilot] |
| 8 | Lire le verdict « Étape 8 close : oui/non » et trancher les points ouverts | [Axel] |

### 9.1 Grille D « sans exception » — preuve attendue par critère

| Critère | Preuve attendue pour l'Étape 8 |
|---|---|
| Conformité fonctionnelle | Relecture de Tome II 2.5 et 3.2, Tome III 1.2 et 1.6, 6.2 ; chaque exigence cochée avec le test ou le fichier correspondant |
| Qualité du code | Pint, ESLint, Prettier, `tsc` sans erreur ; PHPStan `[OK]` ; baseline inchangée ou réduite |
| Tests automatisés | Chaque règle chiffrée testée à ses bornes : SLA 89/90/119/120/121 ; cache 49/50/51 ; ancienneté 7 jours exact ; segment SMS 160/161 et 70/71 |
| Sécurité | Champs internes jamais exposés ; jeton admin en cookie `HttpOnly` ; liste blanche du relais ; `/admin` hors cache ; webhook et OTP inchangés |
| Performance 3G | JS initial de la fiche ≤ 200 Ko gzip ; test Slow 3G ; images différées ; vue hors-ligne ≤ 15 Ko |
| Ton et expérience | FCFA partout, aucun jargon, aucun émoji, mention d'ancienneté des instantanés, messages d'erreur humains |
| Non-régression | Suite Pest complète verte (≥ 596 passés + ceux de l'Étape 8 web/API) |
| Documentation | `docs/api/etape8-moderation.md`, `etape8-notifications.md`, `docs/web/*`, décisions 0038 à 00NN, MANIFEST |
| Recette manuelle | `RECETTE-8B.md` et `RECETTE-8C.md` signées ; recette backend (section 8) cochée |

### 9.2 Gabarit du verdict (à mettre en tête de `RAPPORT-CLOTURE.md`)

```
Étape 8 close : OUI / NON
Pest : ___ passés, ___ ignorés, ___ échecs        PHPStan : [OK] / ___ erreurs (baseline : inchangée / réduite)
Vitest : ___ passés      Playwright : ___ passés (3 exécutions)      next build : OK / KO
JS initial /annonce/[id] : ___ Ko gzip (seuil 200)
Recettes signées : 8A [ ]  8B [ ]  8C [ ]
Points ouverts : ...
Dette assumée : typage des relations/ressources (Étape 13) ; 4 tests Gemini ignorés (clé absente)
```

---

## 10. Arbitrages à trancher (ne pas les laisser en suspens)

| # | Sujet | Ma recommandation |
|---|---|---|
| 1 | Kit de démarrage ou prompt d'origine pour 8B-1 | Kit, sans mélange |
| 2 | Service Worker écrit à la main, vue hors-ligne autonome | Garder, sauf démonstration contraire dans la décision de 8B-2 |
| 3 | Un SLA à exactement 120 min est « dépassé » | Garder (lecture de « sous deux heures ») |
| 4 | Cadence de surveillance 10 min ou 5 min | 10 min au pilote ; passer à 5 min par `.env` si le retard de notification gêne |
| 5 | Durée du cookie admin | 8 h absolues, alignées sur l'expiration du jeton |
| 6 | 4 tests Gemini ignorés | Acceptable s'ils sont documentés ; les rejouer avec la clé avant la Bêta |
| 7 | Typage des relations et ressources (140 erreurs masquées par la baseline) | Étape 13 |
| 8 | **Étape 6 suspendue** | Bloque l'Étape 9 (commission agent) : décider avant de planifier la suite |

---

## 11. Résilience aux coupures de session gratuite

- Chaque sous-étape P1/P2/P3 se termine sur un état vert et une ligne dans le « Journal de lot » du MANIFEST.
- Si la session s'arrête : ouvre une nouvelle discussion dans le Projet, colle le message de reprise de `00_LISEZMOI.md` (section 4) et le dernier « Résumé de session à conserver ».
- Règle d'or : ne jamais interrompre un lot dans un état rouge ; si une sous-étape ne tient pas dans la session, la découper plutôt que la laisser à moitié.

## 12. Après la clôture : passage à l'Étape 9

Prérequis de l'Étape 9 (Espace Agent certifié) : Étape 1 (vérification), Étape 4 (notifications), **Étape 6 (commission agent, suspendue)**. Décider du sort de l'Étape 6 avant de lancer l'Étape 9, sinon la commission automatique n'aura aucun socle de paiement.
