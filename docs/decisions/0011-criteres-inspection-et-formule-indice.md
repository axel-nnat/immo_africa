# Décision 0011 — Les 47 critères d'inspection et la formule de l'Indice ImmoAfrica

**Statut :** Actée — Lot 2C.

## Contexte

Tome II 2.2 fixe les 6 catégories et leurs poids (20/18/20/22/10/10 %,
somme = 100) mais ne nomme que des exemples par catégorie, jamais les 47
critères. La première proposition (session de cadrage de l'Étape 2) était
devinée de mémoire, répartie proportionnellement (9/8/10/10/5/5) mais sans
contenu sourcé. Axel a fourni `etape2-lot2c-47-criteres-normes-universalite.md`,
qui remplace cette liste devinée par un travail sourcé et honnête sur
l'universalité de chaque critère.

## Les 47 critères

Liste complète dans `database/seeders/InspectionCriteriaSeeder.php`
(idempotent, upsert par `number`). Répartition confirmée par le seeding :
9 (Emplacement et quartier) / 8 (Sécurité et surveillance) / 10 (État du
bâtiment) / 10 (Équipements et services) / 5 (Environnement et cadre de
vie) / 5 (Accessibilité et transport) = 47.

Chaque critère porte `normative_basis` (la norme ou pratique invoquée) et
`universality_rationale` (pourquoi ce critère est jugé universel, ou pas —
le critère n°7, proximité des lieux de culte, est explicitement signalé
comme contextuel plutôt qu'universel strict, sans le déguiser).

**Note méthodologique :** la table de synthèse du fichier source annonce
des totaux par famille de norme (ISO/ISO-CEN : 6, etc.) qui ne
correspondent pas exactement à un recomptage ligne par ligne (8 dans ce
cas précis). Plutôt que de forcer les données à coller à ce total global,
`normative_basis`/`universality_rationale` restent en texte libre, fidèles
ligne par ligne — c'est la donnée fiable. Aucun enum de "palier
d'universalité" n'a été créé pour cette raison (docs/decisions non
créée pour ce point mineur, signalé ici pour mémoire).

## La formule (nouvelle dans cette décision — hors scope du fichier source)

Barème par critère : **0 à 5** (saisie terrain rapide). Pour chaque
catégorie C avec n critères notés s₁..sₙ :

```
score_catégorie (%)     = (Σ sᵢ) / (n × 5) × 100
contribution_catégorie  = poids(C) × score_catégorie / 100
Indice ImmoAfrica       = Σ contribution_catégorie sur les 6 catégories
```

**Cas de test vérifiable à la main** (utilisé dans
`IndiceImmoAfricaServiceTest`) : Emplacement (20 %) + État du bâtiment
(20 %) + Environnement (10 %) à 5/5 ; Sécurité (18 %) + Équipements
(22 %) + Accessibilité (10 %) à 0/5. Attendu : 20 + 20 + 10 + 0 + 0 + 0 =
**50,00**.

## Architecture (confirme la décision 0013)

`listing_evaluation_scores` (nouvelle table, 47 lignes par évaluation) est
la source de vérité, écrite par l'inspecteur. `category_scores` /
`weighted_scores` / `final_index` (sur `listing_evaluations`) et
`indice_immoafrica` (sur `listings`) sont des caches recalculés par
`IndiceImmoAfricaService::refreshAndPersist()` — même patron que
`ReliabilityScoreService` (Étape 1), exactement comme l'anticipait déjà le
commentaire de la migration `create_listing_evaluations_table` (Étape 0).
