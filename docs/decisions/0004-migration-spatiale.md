# 0004 — Index spatial sur `listings` : migration isolée, colonne NOT NULL

**Statut :** actée à l'Étape 0.

## Ce que dit MySQL 8 (vérifié)

D'après la documentation officielle MySQL 8 : *« Columns in spatial indexes must be declared NOT
NULL »* — un index spatial InnoDB exige une colonne géométrique NOT NULL, avec un attribut SRID
explicite pour que l'optimiseur puisse réellement utiliser l'index.

## Conséquence sur `listings.lat` / `listings.lng`

Ces deux colonnes sont **NOT NULL** (aucune valeur par défaut) : un propriétaire doit positionner
son bien sur la carte pour pouvoir enregistrer une annonce, même en brouillon. C'est ce qui permet à
la colonne générée `coordinates` (calculée automatiquement à partir de `lat`/`lng` via
`ST_SRID(POINT(lng, lat), 4326)`) d'être elle-même NOT NULL, condition requise pour l'index spatial.

## Pourquoi une migration séparée (`..._add_spatial_index_to_listings_table.php`)

C'est la pièce la plus exotique de tout le schéma — Laravel gère moins nativement la combinaison
« colonne générée + type géométrique + SRID + index spatial » que les colonnes classiques. En
l'isolant dans sa propre migration (après `create_listings_table`), un échec sur ce point précis ne
bloque pas les 14 autres tables : l'application reste fonctionnelle avec de simples `lat`/`lng`
décimaux, et la recherche géographique par rayon (Tome III 1.3) sera de toute façon portée par
Meilisearch (champ `_geo`, filtre `_geoRadius`) à l'Étape 3 — pas par une requête spatiale MySQL.
L'index spatial MySQL sert donc de secours/consolidation, pas de mécanisme principal.

## À faire en priorité, chez vous, avant de valider le reste de l'étape

Lancez `php artisan migrate` en isolant cette migration en premier :
```
php artisan migrate --path=database/migrations/xxxx_add_spatial_index_to_listings_table.php
```
Si elle échoue, un repli en SQL brut équivalent est documenté en commentaire dans le fichier de
migration lui-même.
