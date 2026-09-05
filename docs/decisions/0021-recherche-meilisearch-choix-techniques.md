# 0021 — Choix techniques du Lot 3A (Meilisearch, tri, groupement, tests)

**Date :** 2 septembre 2026
**Étape :** 3, Lot 3A (Recherche, carte & alertes)
**Statut :** Actée

## Contexte

Les Tomes et le Prompt Maître fixent le comportement attendu de `/search`
(plein texte tolérant aux fautes, filtres structurés, rayon géo,
pagination, tri, facettes) mais ne descendent pas au niveau de
l'implémentation Meilisearch/Scout. Cette décision documente les choix
faits à ce niveau, pour qu'une session future (ou un tiers relisant le
projet) comprenne le "pourquoi" sans avoir à relire le code.

## 1. Défense en profondeur sur la visibilité publique

`Listing::shouldBeSearchable()` n'indexe que les annonces `published`.
`ListingSearchService::buildFilter()` ajoute quand même
`status = "published"` en tête de **chaque** requête Meilisearch, sans
exception. Un seul de ces deux mécanismes suffirait en théorie — les deux
sont maintenus volontairement, pour qu'une modification future de l'un
n'expose jamais une annonce non publiée si l'autre n'a pas été mis à jour
en même temps. Même logique que la défense en profondeur déjà en place
sur `/admin/*` (`AdminCniReviewRequest::authorize()` + middleware
`can:access-admin`, Étape 1).

## 2. Hydratation depuis l'index, pas depuis la base

`ListingSearchResource` est construite depuis le tableau brut renvoyé par
Meilisearch (`Listing::toSearchableArray()`), jamais depuis un modèle
Eloquent rechargé. Ce choix évite une requête DB supplémentaire par page
de résultats — l'index est déjà une réplique suffisante pour l'affichage
d'une liste. Conséquence acceptée : l'affichage peut avoir quelques
secondes de retard sur la base pendant qu'un job d'indexation en file
n'a pas encore tourné (cohérence à terme, pas immédiate) — cohérent avec
le principe déjà posé à l'Étape 0 (C.2) que l'indexation ne bloque jamais
un cycle requête/réponse HTTP.

## 3. `usage_class` optionnelle → groupement (rappel de la Décision 0019)

Cette décision ne revient pas sur 0019, elle en précise l'implémentation :
quand `usage_class` est absent, le service exécute **trois requêtes
Meilisearch distinctes** (une par classe) plutôt qu'une requête unique
suivie d'un tri applicatif. Ce choix a été préféré à des facettes seules
parce que les facettes de Meilisearch donnent des comptages, pas des
listes de résultats par groupe — il fallait bien trois recherches pour
obtenir trois listes.

**Conséquence sur la pagination** : le mode groupé n'expose pas une
pagination complète par classe (ce serait trois paginations
indépendantes à gérer côté client, pour un anti-pattern que 0019 cherche
justement à éviter — un aperçu, pas un parcours complet non catégorisé).
Il expose un aperçu (`per_group`, 6 par défaut, 20 maximum) avec le total
réel par classe. Un client qui veut explorer une classe en profondeur
fournit `usage_class` et bascule en mode filtré, pleinement paginé.

## 4. Mécanique géographique (Meilisearch `_geo`)

`_geo` est indexé comme `{"lat":, "lng":}` à partir de `listings.lat`/
`listings.lng` (pas depuis la colonne spatiale MySQL `coordinates`, que
Meilisearch ne sait pas lire). Filtre : `_geoRadius(lat, lng, mètres)`.
Tri par distance : `_geoPoint(lat, lng):asc`. Les deux exigent `_geo`
dans `filterableAttributes` **et** `sortableAttributes`
(`config/scout.php`) — une exigence Meilisearch, pas un choix.

## 5. Équipements : intersection (ET), pas union (OU)

Plusieurs `amenities[]` dans la requête sont combinés par AND
(`amenities = "x" AND amenities = "y"`) : un bien doit posséder **chaque**
équipement demandé, pas au moins un. Choix guidé par l'usage réel attendu
(un utilisateur qui coche "eau 24h/24" et "groupe électrogène" veut les
deux, pas l'un ou l'autre) — à revisiter avec des données d'usage réelles
si ça s'avère trop restrictif, au même titre que 0019 le prévoit pour
`usage_class`.

## 6. Visibilité des biens boostés — nudge de classement, jamais un override

Le Tome III (1.2/1.7) indique que le boost fait « gagner en visibilité »,
sans préciser le mécanisme de recherche. Ce lot ajoute `is_boosted` en
toute dernière position des `rankingRules` Meilisearch
(`config/scout.php`) : un bien boosté ne l'emporte **jamais** sur la
pertinence textuelle, un filtre, ou un tri explicite (prix, date,
distance) — il ne départage que des résultats par ailleurs à égalité.
C'est une extension au-delà de la lettre du Tome III, actée ici plutôt
que silencieuse.

`is_boosted` est calculé à l'indexation (`boosted_until` futur ou non) —
il peut donc rester `true` dans l'index pendant la fenêtre entre
l'expiration réelle et le prochain passage du job d'expiration des boosts
(Lot 2D, `BoostOrderService`) qui sauvegarde le listing et déclenche une
réindexation. Fenêtre bornée par la fréquence de ce job, pas un nouveau
problème introduit par ce lot.

## 7. Prix non normalisé par `price_period` — limite connue, non traitée ici

`price_min`/`price_max` filtrent la colonne `price` brute, sans tenir
compte de `price_period`. En mode groupé ou avec `price_period` non
filtré, un loyer mensuel (150 000 FCFA) et un prix de vente
(30 000 000 FCFA) peuvent cohabiter dans la même plage de prix demandée,
ce qui n'a pas de sens pour l'utilisateur. **Limite documentée, pas
corrigée dans ce lot** : normaliser un "prix comparable" (ex. équivalent
mensuel) est une décision produit qui dépasse le périmètre de 3A. À
trancher explicitement avant le Lot 3C (vue carte, qui affichera ces prix
côte à côte) si l'expérience utilisateur s'en trouve confuse en pratique.

## 8. Infrastructure de test : Meilisearch réel, pas un double

Le critère explicite du Prompt Maître ("une recherche avec faute de frappe
volontaire retourne quand même des résultats pertinents") ne peut pas
être vérifié avec le driver `database` de Scout (correspondance littérale
`LIKE`, sans tolérance aux fautes). Les tests de ce lot ciblent donc un
**Meilisearch local réel**, au même titre que MySQL via WAMP est déjà une
dépendance requise pour `vendor\bin\pest`. Conséquences pratiques :

- `beforeEach()` vérifie `GET /health` sur `MEILISEARCH_HOST` et skippe
  proprement le fichier (`markTestSkipped`) si injoignable, plutôt que de
  planter avec une erreur de connexion peu lisible.
- `config(['scout.queue' => false])` en tout début de test : l'indexation
  Scout devient synchrone (pas de dépendance à un worker de file lancé en
  parallèle pendant les tests).
- Même synchrone côté Scout, Meilisearch traite l'ajout de documents comme
  une tâche asynchrone en interne — `WaitsForMeilisearchIndexing` (trait)
  fait un polling court (100 ms, jusqu'à 3 s par défaut) sur le compteur
  `totalHits` avant d'interroger `/search`, pour éliminer les faux
  négatifs d'un test qui chercherait un document pas encore indexé.
- Le test de performance mesure et documente (fichier
  `storage/app/search-performance-report.md`) plutôt que d'imposer un
  seuil serré (300 ms) qui rendrait le test intermittent sur un poste
  Windows/WAMP partagé avec d'autres process. Seuil réel fixé à 1000 ms —
  un garde-fou anti-régression algorithmique, pas une SLA.

## Ce qui reste à confirmer (non bloquant)

- `ListingSearchResource::thumbnailUrl()` suppose que chaque entrée de
  `listings.photo_urls` est un tableau avec une clé `thumbnail` (déduit
  du Lot 2B, jamais vu directement). Si la structure réelle diffère, seul
  ce point de rattachement est à corriger.
- Le nom exact des valeurs `amenities` (slugs) n'a jamais été fourni —
  les tests de ce lot utilisent des valeurs plausibles (`water_247`,
  `generator`) à titre d'exemple, sans dépendre d'une liste fermée
  particulière côté service (le filtre accepte n'importe quelle chaîne).
