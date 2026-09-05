# Décision 0017 — Heuristique du score de risque, et sa vraie fonction

**Statut :** Actée — Lot 2D.

## Le point à réconcilier entre les deux sources

Le Prompt Maître (Étape 2, point 4) dit que le score de risque, "au-dessus
d'un seuil, place l'annonce en file de modération humaine". Lu vite, cela
pourrait suggérer qu'une annonce à faible risque pourrait sauter la
modération. Le Tome I (7.4) est pourtant explicite et non négociable :
*"aucune annonce n'est publiée sans passer par la modération décrite au
Tome II, même si cela ralentit la croissance du catalogue au démarrage."*

**Décision :** le score de risque est un **signal de priorisation**, pas
un aiguillage. Toutes les annonces soumises passent par
`pending_moderation` (comportement déjà en place depuis le Lot 2A,
inchangé ici) — le score, désormais calculé et stocké à cette occasion,
servira à la file de modération de l'Étape 8 pour trier/prioriser, pas à
décider qui y entre.

## L'heuristique (Prompt Maître : "définis une heuristique simple")

Score sur 100, cumulatif :

| Facteur | Points | Justification |
|---|---|---|
| Description absente ou < 20 caractères | +15 | Transparence minimale (Tome I 7.3) |
| Moins de 3 photos | +25 | Tome II 3.2 attend 10-20 photos ; en dessous de 3, quasi rien à montrer |
| Aucun équipement renseigné | +10 | Signal de remplissage bâclé |
| Prix hors de [0,5×, 2×] la médiane des annonces comparables | +30 | Sur- ou sous-évaluation, les deux sont suspectes |

Cohérence classe/type non revérifiée : structurellement impossible depuis
le Lot 2A (`PropertyTypeMatchesUsageClass`), ne peut donc jamais se
produire à ce stade — omission volontaire, pas un oubli.

## Comparables pour le facteur prix

Même `usage_class` + `property_type` + `price_period` + ville ; quartier
d'abord, repli ville si moins de 5 comparables au quartier ; **signal
ignoré** (aucun point ajouté) si même le repli ville n'atteint pas 5
comparables — mieux vaut ne rien signaler que d'accuser à l'aveugle sur un
marché sans historique, cohérent avec le principe déjà appliqué à
`IndiceImmoAfricaService` de ne jamais forcer un résultat sur des données
insuffisantes.

## Où le score est calculé

`ListingController::submit()` (draft/rejected -> pending_moderation),
juste avant la transition de statut. Pas au moment de la création
(`store()`) : un brouillon en cours de rédaction n'a pas à être noté.
