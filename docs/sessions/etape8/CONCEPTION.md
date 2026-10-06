# Conception complète — Étape 8

Date : 2026-10-04  
Statut : 8A-1, durcissement lot 0 et 8A-2 livrés et validés.

Ce document fixe le périmètre, les contrats, les dépendances et les preuves de
recette de l'Étape 8. Il complète le [MANIFEST](./MANIFEST.md), les décisions
déjà enregistrées et l'[inventaire technique de l'Étape 8](../../../api/inputs_8.txt).
Il ne remplace pas le prompt maître partagé et n'autorise pas à le modifier.

## 1. État vérifié du dépôt

- L'API est sous Laravel 12, Pest 3 et PHP 8.2. Les migrations
  `2026_10_04_010000_add_listing_moderation_fields` et
  `2026_10_04_020000_add_moderation_sla_alert_fields` sont appliquées localement.
- `listings.status` est un ENUM natif casté par `ListingStatus`, avec les
  valeurs `draft`, `pending_moderation`, `published`, `rejected` et `archived`.
  Le repère stocké est `landmark`. La migration 8A-2 ajoute les jalons SLA et
  l'état de traitement vidéo ; son application à chaque base est requise.
- Le sous-lot 8A-1 fournit déjà les routes API admin, la file et le détail, les
  trois décisions, `admin_logs`, le limiteur `moderation-write`, la notification
  du propriétaire et le retour en modération pour édition et ajout de médias.
  Les détails sont dans la [décision 0038](../../decisions/0038-moderation-humaine-des-annonces.md)
  et la [documentation API](../../api/etape8-moderation.md).
- Vérification complète effectuée le 2026-10-04 après le lot 8A-2 : Pest
  **576 passed, 4 skipped, 0 failed (1 733 assertions)**. PHPStan niveau 5 :
  **[OK] No errors**, avec la baseline de 146 entrées inchangée.
- Dans `web/`, Next.js 16.3.1, React 19.2.8, TypeScript 5 et Tailwind 4 sont
  installés. L'App Router contient l'accueil et `/recherche`, mais aucune fiche
  annonce, aucun test front, aucune route d'authentification web et aucune
  interface admin. Aucun runner Vitest ou Playwright n'est déclaré dans le
  manifeste.
- La recherche utilise déjà `ListingSearchResult` et `ListingCard`; cette carte
  n'ouvre pas encore de fiche. Les couleurs de produit présentes sont
  `forest`, `indigo`, `ocre`, `terracotta`, avec les polices Fraunces, Inter et
  IBM Plex Mono. Le CSS global contient aussi des valeurs génériques qui ne
  correspondent pas à ces tokens ; le lot front devra réutiliser et stabiliser
  les tokens existants, pas introduire une palette concurrente.
- Les photos R2 sont transformées en variantes thumbnail 320 px, medium 900 px
  et large 1600 px par `ProcessListingPhoto`. Le bucket expose des URL de
  stockage ; sa configuration CORS n'est pas documentée dans le dépôt et devra
  être vérifiée au déploiement.

## 2. Ordre de livraison et portes de passage

L'ordre est API, PWA, puis interface d'administration, conformément à D8-1.
Chaque sous-lot doit rester livrable et testable séparément.

| Ordre | Lot | Dépendance d'entrée | Porte de sortie |
|---|---|---|---|
| 0 | Durcissement ciblé 8A-1 | État actuel | Livré ; les champs internes et transitions médias sont couverts. |
| 1 | 8A-2 — explication du risque et SLA | 8A-1 durci | Livré ; SLA, alertes, suite complète et PHPStan validés. |
| 2 | 8A-3 — localisation et audit SMS | 8A-2 | Contrat de localisation stable ; tableau SMS présenté et validé avant les modifications des notifications existantes. |
| 3 | 8B-0 — fiche annonce | `ListingResource` stabilisée par 8A-3 | Fiche fonctionnelle et liens depuis la recherche ; lint et `tsc --noEmit` verts. |
| 4 | 8B-1 — stockage LRU | Type de fiche stable | Plafond de 50 exact, éviction et reconsultation testées. |
| 5 | 8B-2 — Service Worker et lecture hors-ligne | 8B-0 et 8B-1 | Vue statique autonome sur build de production, sans cache des réponses HTML/RSC ou API arbitraires. |
| 6 | 8B-3 — E2E et recette hors-ligne | 8B-2 | Scénario Playwright de coupure réseau et recette manuelle HTTPS/documentée. |
| 7 | 8C — interface admin et clôture | API de modération complète et stratégie d'authentification web validée | Parcours admin complet, accès protégé, suite de tests front et grille de clôture passée. |

### Durcissement lot 0

La lecture de 8A-1 a identifié deux risques de cohérence qui doivent être
résolus avant de considérer les modifications de médias sûres :

1. `ListingResource` est partagé avec le détail public et expose maintenant
   `risk_score` et les champs de décision. Les champs internes de modération
   ne doivent pas être présents sur la représentation publique. Le contrat
   doit distinguer champs publics, retour propriétaire et ressource
   administrateur ; le score et les métadonnées internes restent réservés à
   l'administration.
2. `ProcessListingPhoto` et `UploadListingVideo` écrivent en asynchrone. Un
   administrateur pourrait approuver une annonce avant la fin d'un upload,
   puis le worker pourrait changer ses médias après l'approbation. Les photos
   portent déjà `status=pending`; la vidéo n'a pas d'état d'upload persistant.
   Le flux doit garder une trace des uploads en cours et refuser l'approbation
   tant qu'un média est `pending`/`processing`. Les workers doivent conserver
   le verrou de ligne et ne jamais remettre à `published` une annonce. Tout
   nouvel ajout après approbation suit le chemin de retour en modération.

Tests de porte : l'API publique ne contient jamais score/motif/message internes ;
tentative d'approbation avec photo ou vidéo en cours renvoie un conflit explicite ;
la fin et l'échec des jobs ne republient pas l'annonce ; les modifications restent
indexées ou retirées conformément au statut courant.

## 3. Conception détaillée par sous-lot

### 8A-1 — Modération humaine et API

**État : livré avec le durcissement du lot 0.**

- Conserver les transitions de la décision 0038 seulement :
  `pending_moderation → published`, `→ rejected` ou `→ draft`.
- Chaque décision reste une transaction avec `lockForUpdate`, vérification
  d'état, mise à jour, ligne `admin_logs` comprenant acteur, cible, états
  avant/après, code et message. Les notifications sont dispatchées après commit.
- L'API reste l'autorité d'accès : Sanctum et `access-admin`, réponses
  `ApiResponse`, 403 pour non-admin authentifié, 409 lorsque le statut courant
  n'est pas modérable. Toutes les routes POST de décision ont le limiteur
  spécifique.
- L'approbation ne change aucun attribut de vérification du propriétaire.
- La révision d'une annonce déjà publiée lors d'une modification importante ou
  d'un ajout média continue de la retirer immédiatement de la recherche.
- La ressource publique ne divulgue pas le score de risque, le code de motif
  interne ou les messages réservés au propriétaire/à l'administration.

**Fichiers concernés au durcissement :** `api/app/Http/Resources/ListingResource.php`,
`api/app/Http/Resources/ListingModerationResource.php`,
`api/app/Models/Listing.php`, `api/app/Services/Listings/ListingModerationService.php`,
`api/app/Jobs/ProcessListingPhoto.php`, `api/app/Jobs/UploadListingVideo.php`,
migration additive de suivi vidéo si nécessaire, contrôleur admin et tests des
ressources, transitions et jobs.

### 8A-2 — Explications du risque, SLA, surveillance

**Configuration recommandée :**

- `config/moderation.php` : `sla_minutes=120`, `warning_minutes=90`,
  `watch_interval_minutes=10`, `timezone=Africa/Douala`. Les valeurs sont
  surchargeables par environnement ; le délai d'avertissement doit rester
  inférieur au SLA.
- SLA : `ok` avant 90 min, `warning` de 90 à 119 min, puis `breached` à partir
  de 120 min. La ressource expose `deadline_at`, `elapsed_minutes`,
  `remaining_minutes` (zéro après échéance) et `state`.
- `RiskScoreService::explain()` retourne `flags[]` de forme stable
  `{code,label_fr,points}` sans modifier les poids ou le calcul. Les codes sont
  `short_description` (15), `few_photos` (25), `no_amenities` (10) et
  `price_outlier` (30). La somme des points est égale au score calculé.
- La commande `moderation:watch-sla` traite les soumissions en ordre ancienneté
  croissante et réserve chaque seuil par un `UPDATE` conditionnel avant de
  notifier. La planification s'exécute toutes les 10 minutes avec
  `withoutOverlapping`; un seuil peut donc être signalé jusqu'à dix minutes
  après son échéance.
- Les marqueurs `sla_warning_sent_at` et `sla_breach_sent_at` sont remis à
  `NULL` à toute nouvelle soumission ou remise en modération. La réservation
  atomique donne une alerte au plus une fois par seuil et soumission ; une
  panne après réservation mais avant mise en file peut supprimer une alerte.
- La notification implémente `CriticalNotification`, passe par SMS et push et
  ne contient dans son texte que l'identifiant de l'annonce et des minutes.
  L'état de traitement vidéo est conservé (`pending`, `processed`, `failed`) ;
  seuls `pending`/`processing` bloquent l'approbation. `failed_count` est rendu
  dans la ressource admin.

**Preuves Pest :** minutes 89, 90, 119, 120 et 121 ; bascule simultanée
warning+breach si la tâche n'a pas tourné à 90 min ; rejeu sans doublon par seuil ;
nouvelle soumission réinitialisant les marqueurs ; exposition des champs selon
le rôle ; approbation bloquée pendant le traitement ; planification à 10 min.

**Fichiers livrés :** migration additive, `api/config/moderation.php`,
`api/app/Services/Listings/RiskScoreService.php`,
`api/app/Services/Listings/ModerationSlaService.php`,
`api/app/Console/Commands/WatchModerationSla.php`,
notification admin dédiée, `api/routes/console.php`,
`ListingModerationResource`, tests unitaires et fonctionnels. L'index
`(status, moderation_submitted_at)` déjà créé en 8A-1 est réutilisé.

### 8A-3 — Localisation et audit des notifications SMS

- Aucun champ d'adresse formelle n'existe actuellement ; ne pas inventer une
  colonne pour contourner ce constat. `display_location` est composé de
  `landmark`, quartier et ville quand le repère existe ; sinon quartier et
  ville. `landmark_is_primary` indique si le repère constitue l'indication
  principale. Les champs bruts, notamment `landmark`, restent inchangés.
- Exposer ces deux champs dans le détail et la recherche là où disponibles ;
  ajouter `landmark` à l'index Meilisearch à poids inférieur aux champs titre,
  description et localisation structurée seulement après avoir vérifié le
  contrat de configuration d'index et écrit le test de recherche.
- Produire d'abord `docs/notifications-audit.md` : notification, déclencheur,
  canaux réels via `via()` direct, criticité selon la règle « action ou état
  financier/contractuel/réservation/modération/confiance à traiter rapidement »,
  justification et gabarit SMS. Faire valider ce tableau avant tout changement
  de notification existante.
- Marquer les classes critiques avec `CriticalNotification` et une aide
  partagée qui ajoute/retire `SmsChannel::class` selon
  `NOTIFY_SMS_DUPLICATE` (défaut `true`) sans perdre les autres canaux. Tester
  le résultat de `via()` directement pour l'interrupteur `true` puis `false`.
- Les SMS critiques restent en français clair et un seul segment selon
  l'alphabet/contrat effectif du fournisseur. Éviter guillemets typographiques,
  ellipses et ponctuation non nécessaire dans les gabarits ; tester les unités
  de codage fournisseur en plus de la longueur visuelle. Aucun SMS d'alerte
  n'est ajouté à chaque soumission : uniquement seuils SLA et décisions.

**Fichiers prévus :** `ListingResource`, `ListingSearchResource`, `Listing`,
les paramètres d'index Scout/Meilisearch au besoin, `config/notifications.php`,
`CriticalNotification`, helper de canaux, patchs explicites après validation,
`docs/notifications-audit.md`, tests de garde et de recherche.

### 8B-0 — Fiche annonce manquante

**Condition vérifiée :** aucune page de détail n'existe sous `web/src/app`.
Ce lot est donc un préalable requis, pas une option.

- Route recommandée : `/annonces/[id]`, fiche server-rendered avec données
  publiques depuis `GET /api/v1/listings/{id}`. `ListingCard` devient un lien
  accessible depuis les résultats et les résultats groupés.
- Étendre le type détail à partir du contrat API stable : titre/description,
  prix entier affiché en FCFA, période, surface, usage, quartier/ville, repère,
  badges de confiance réels, Indice, galerie basée d'abord sur les miniatures,
  et état vide/erreur. Aucune valeur de modération ni contenu de brouillon
  n'est ajoutée au cache public.
- Les champs badge et Indice restent immédiatement visibles et sont inclus
  dans l'instantané offline. Aucune fabrication du badge de titre vérifié.
- Réparer dans la portée les tokens de `globals.css` nécessaires au rendu
  cohérent ; respecter forêt/indigo/terracotta du guide, sans palette-drapeau,
  emojis ou langage technique dans l'interface.
- États de chargement et d'erreur compatibles réseau 3G lente ; images
  responsives, miniatures d'abord, pas de librairie galerie par défaut.

**Fichiers prévus :** `web/src/app/annonces/[id]/page.tsx`, composants client
de galerie/fiche si nécessaires, types et client API, `ListingCard` et tests
front ; correction limitée des tokens globaux.

### 8B-1 — Données offline IndexedDB, LRU exact

- Une interface de dépôt TypeScript pur sépare les règles LRU du navigateur :
  `ListingStore` et opérations `get`, `put/recordViewed`, `listRecent`,
  `delete`, `clear`. Implémentations IndexedDB en production et mémoire pour
  les tests.
- Une constante unique `MAX_CACHED_LISTINGS = 50` gouverne la limite. Une
  consultation réussie ou réouverture d'une fiche actualise `lastAccessedAt`.
  L'écriture du record et l'éviction se font dans une transaction IndexedDB
  atomique : après chaque opération, au plus 50 éléments, les moins récemment
  consultés sortent en premier. Les dates d'enregistrement et de consultation
  sont distinctes pour afficher « enregistré le » sans déduire l'heure de la
  dernière visite.
- Cache autorisé : annonces publiées, champs publics minimaux, badges/Indice
  factuels, URL des trois miniatures et horodatage. Exclure tout token, réponse
  admin, draft, coordonnées privées, risque et décision.
- Quota refusé, IndexedDB indisponible ou stockage privé : fallback mémoire
  pour la session et message clair ; la fiche en ligne reste utilisable et ne
  devient pas une erreur fatale. Le mode mémoire ne promet pas de persistance.
- Tests unitaires à la valeur exacte : 50 puis la 51e, éviction du LRU, nouvel
  accès rafraîchissant le LRU, date d'enregistrement préservée, delete/clear,
  capacité exacte et stockage rejetant/quota.

**Fichiers prévus :** `web/src/lib/offline/listing-store.ts`,
`memory-listing-store.ts`, `indexeddb-listing-store.ts`, enregistrement au
succès d'une fiche, tests Vitest et dépendance de dev Vitest si son état de
maintenance/compatibilité est vérifié avant ajout.

### 8B-2 — Service Worker et vue offline autonome

- Service Worker écrit dans `web/public/sw.js`, manifeste natif Next dans
  `web/src/app/manifest.ts`, enregistrement côté client et page autonome
  `web/public/offline.html` + JavaScript/CSS sans dépendance au runtime React ou
  au serveur Next.
- Le document autonome lit IndexedDB et affiche « Consultées récemment », puis
  une fiche sélectionnée. Elle affiche repère/localisation, badge/Indice,
  prix FCFA et date d'enregistrement. Les actions d'écriture/réservation sont
  explicitement indisponibles offline ; aucune file d'écritures ni Background
  Sync.
- Navigation : essayer le réseau ; si la navigation échoue, retourner la page
  autonome offline. Ne pas mettre en cache les documents App Router, flux RSC,
  mutations ou réponses JSON API générales. Les seules données dynamiques
  viennent d'IndexedDB alimenté par la fiche.
- Cache versionné (`immoafrica-static-vN`, `immoafrica-images-vN`) : activation
  supprime uniquement les anciens caches de cet espace de noms. Mise à jour
  sûre : détecter le worker en attente, informer l'utilisateur, activation sur
  action/rechargement ; éviter qu'un onglet ancien perde ses ressources sans
  préavis.
- Cache d'images limité aux trois miniatures de chaque fiche, URL https
  approuvées et origines configurées ; taille limitée au meilleur effort et
  traitement explicite des réponses opaques/quota. Configurer CORS du bucket
  R2/CDN pour les origines dev/prod nécessaires, méthodes GET/HEAD et attribut
  `crossOrigin="anonymous"` pour obtenir une réponse lisible/cacheable.
- Enregistrement uniquement en contexte sécurisé (HTTPS ou `localhost`) ;
  affiche bannière hors-ligne ; gérer permission/quota/éviction par message
  clair sans écran cassé. `allowedDevOrigins` n'est ajouté que si requis par la
  version réellement installée et validé par essai.
- Essai obligatoire `next build` puis `next start`, navigation en ligne, coupure
  réseau, fiche offline et première installation/update du SW ; le mode `next
  dev` ne constitue pas la preuve.

**Fichiers prévus :** `web/public/sw.js`, `web/public/offline.html`,
`web/public/offline.js`, `web/public/manifest-icon-*`, `web/src/app/manifest.ts`,
composant de bannière et enregistrement, config Next si justifiée, documentation
de recette et tests SW ciblés.

### 8B-3 — Tests e2e et recette terrain

- Pas de runner ni d'E2E existant. Recommandation : Vitest pour le dépôt LRU
  (8B-1), Playwright Test pour le navigateur et l'émulation offline (8B-3).
  Dépendances de développement nouvelles à annoncer et rechercher/vérifier
  avant modification de `package.json`/lockfile ; ne pas ajouter Cypress ou un
  plugin PWA sans besoin prouvé.
- E2E sur `next build && next start` : charger une annonce, confirmer
  l'enregistrement, couper réseau, naviguer vers la page statique offline,
  retrouver la liste et la fiche, lire badges/Indice/prix/date, constater que
  les écritures sont désactivées, revenir online et déclencher la mise à jour.
- Ajouter tests responsive et keyboard/accessibility de base sur le même
  parcours sans étendre le lot à un audit complet d'accessibilité.
- Procédure manuelle documentée : ordinateur HTTPS, DevTools Network Offline,
  throttling 3G, quotas/refus stockage, mise à jour du worker, téléphone réel
  via HTTPS sur réseau local ; `http://*.test` n'est pas assimilé à localhost.

**Livrables :** `web/playwright.config.ts`, tests E2E, scripts npm minimaux,
recette `docs/recettes/etape8-hors-ligne.md`, éléments de version de navigateur
et résultat de build de production.

### 8C — Interface admin et clôture

- Page `/admin/moderation` : tableau dense risque/SLA/usage/ville/propriétaire/
  niveau de vérification/photos, détail complet avec flags, chronologie et
  médias ; actions approuver, rejeter (motif fermé + message), demander
  correction. Boutons désactivés pendant action ; après réponse la file est
  rechargée et le détail fermé/actualisé. Confirmation pour rejet, pas de
  fermeture silencieuse en cas d'erreur API.
- Couleurs : forest pour approbation, indigo pour score et flags, terracotta
  pour SLA dépassé et décision de rejet ; états/textes accompagnent toujours
  la couleur. Français clair, FCFA gras, pas d'émoji.
- L'API demeure autorité finale : UI masquée aux non-admin mais toutes les
  routes restent protégées serveur. Les données admin/jetons ne sont jamais
  rendus dans HTML public ni stockés dans IndexedDB/service worker.
- **Auth web absente aujourd'hui :** recommandation de conception sûre :
  flux OTP existant via Next Route Handlers server-side (BFF), confirmation du
  rôle `admin` depuis la réponse API avant de créer une session cookie
  `HttpOnly`, `Secure` en HTTPS, `SameSite=Lax`, expiration bornée et
  suppression/révocation au logout. Le jeton Sanctum ne doit jamais être
  exposé au JavaScript client, `localStorage`, cache offline ou HTML. Les
  Route Handlers ne proxifient que les routes d'admin explicitement autorisées,
  contrôlent origine/CSRF sur POST et transmettent le jeton au backend. Ajouter
  la révocation du jeton courant côté Laravel si aucune route de logout n'existe.
- Cette intégration d'authentification est le seul point d'architecture 8C à
  faire valider avant code ; ne pas contourner en injectant une clé admin
  partagée, un jeton permanent en variable publique ou un contrôle de rôle
  uniquement client.
- Tests : composants du tableau/détail/formulaires, 403 et session non-admin,
  validation formulaire, 409 concurrent, erreur serveur/réseau, succès de
  chacune des trois actions, tests BFF sans fuite du token, parcours Playwright
  admin de bout en bout.

**Fichiers prévus :** `web/src/app/admin/moderation/page.tsx`, composants
admin, client API/BFF `web/src/app/api/.../route.ts`, pages/actions OTP si
nécessaires, session cookie serveur, route Laravel de logout/révocation si
absente, tests unitaires/intégration/E2E et documentation API mise à jour.

## 4. Décisions existantes, compléments et arbitrages

| Sujet | Décision applicable |
|---|---|
| Ordre des sous-lots | API puis PWA puis interface admin (D8-1). |
| États de modération | Valeurs anglaises réelles `ListingStatus`; trois transitions définies par décision 0038. |
| SLA | 120 minutes ; avertissement à 90 minutes (T−30) ; seuil dépassé à 120. |
| Planificateur | Toutes les 10 minutes, car D8-4 du prompt maître est la règle la plus spécifique ; le brouillon de reprise à 5 minutes est écarté. |
| Idempotence | Deux marqueurs timestamp sur `listings`, remis à zéro par nouveau cycle de revue ; recommandation de conception héritée du dernier échange. |
| RiskScoreService | Ajouter explication des quatre facteurs actuels ; aucun poids n'est modifié. |
| Audit SMS | Inventaire et validation du tableau avant tout patch de notifications existantes ; interruption par défaut active. |
| Localisation | Pas d'adresse formelle aujourd'hui ; repère + quartier + ville et champs bruts conservés. |
| Hors-ligne | 50 dernières fiches publiques en IndexedDB, lecture seule, service worker statique et miniatures seulement. |
| Outils web | Aucun runner constaté. Vitest et Playwright sont recommandations, à vérifier avant d'ajouter des dépendances. |
| Paiement | Aucun paiement réel ; décision 0036 inchangée. |
| Détection fraude automatique | Hors périmètre (Étape 10) ; les flags exposent seulement les signaux heuristiques existants. |

Les décisions portant un numéro supérieur à 0038 seront enregistrées au moment
de la livraison de leur lot, après validation et preuve de test ; cette
conception ne crée pas de décision 0039 anticipée.

## 5. Plan de fichiers récapitulatif

| Lot | Nouveaux fichiers principaux | Fichiers existants principalement concernés |
|---|---|---|
| 8A-1 durcissement | Migration de suivi upload vidéo si nécessaire ; tests ciblés | `ListingResource`, `ListingModerationService`, `ListingModerationController`, `ProcessListingPhoto`, `UploadListingVideo` |
| 8A-2 | config SLA, service SLA, commande, notification admin, tests | `RiskScoreService`, ressources et contrôleur admin, `routes/console.php`, tests de planification |
| 8A-3 | `CriticalNotification`, helper, audit SMS | `ListingResource`, `ListingSearchResource`, notifications identifiées après inventaire, config notifications, tests Meilisearch |
| 8B-0 | route page annonce et composants de fiche/galerie, tests | types/API web, `ListingCard`, tokens globaux, éventuel ajout `video_url` au contrat public |
| 8B-1 | abstraction de dépôt, adaptateurs IDB/mémoire, tests Vitest | fiche annonce et types de données offline |
| 8B-2 | SW, `offline.html/js`, manifeste, bannière, tests navigateur | config Next seulement si justifiée, fiche annonce, instructions de déploiement CORS/HTTPS |
| 8B-3 | config et scénarios Playwright, recette manuelle | scripts npm et procédure d'environnement production |
| 8C | page/table/détail/admin BFF, tests et logout si absent | contrat API modération, OTP/AuthController, Gate `access-admin`, styles/tokens |

Chaque lot doit inclure son zip miroir, tests ciblés, `php -l` pour chaque fichier
PHP, Pint/PHPStan ciblés pour l'API, ESLint + `tsc --noEmit` pour le front,
manifest/doc actualisé et les opérations manuelles de migration, planification,
variables ou CORS. Ne pas exécuter une suite complète à chaque micro-lot ; la
relancer à la clôture d'un sous-lot majeur puis à la clôture de l'Étape 8.

## 6. Critères de clôture Étape 8

- Toutes les annonces suivent la modération humaine ; les transitions/refus,
  `admin_logs`, notifications, 403/409 et indexation sont vérifiés.
- Le risque ne déclenche jamais une décision irréversible automatique et ses
  quatre poids sont inchangés. Les alertes SLA sont exactes aux bornes,
  planifiées et idempotentes.
- Le propriétaire est informé des décisions ; chaque notification critique a
  un SMS avec audit validé et interrupteur éprouvé.
- Aucune donnée de modération interne ne fuit au public/offline ; le badge
  MINDCAF n'est jamais octroyé par modération.
- `display_location` est exact avec et sans repère/adresse ; les champs bruts
  sont conservés.
- La fiche de détail est disponible depuis les résultats ; 50 fiches max sont
  consultables hors-ligne avec LRU exact, date d'enregistrement, repère, badges,
  indice et prix FCFA. Aucune écriture hors-ligne.
- Le Service Worker, le quota et les mises à jour sont testés sur build de
  production ; CORS, HTTPS et téléphone réel figurent dans la recette.
- L'interface admin exécute les trois décisions de bout en bout et s'appuie
  exclusivement sur la protection serveur.
- Tests Pest, tests web, lint, type-check et migrations sont verts ; les quatre
  skips Gemini restent documentés si la clé est absente. Le bilan PHPStan global
  doit être comparé à sa baseline déclarée et les erreurs nouvelles dues à
  l'Étape 8 corrigées.
