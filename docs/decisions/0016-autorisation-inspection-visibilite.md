# Décision 0016 — Autorisation d'inspection et visibilité de l'endpoint

**Statut :** Actée — Lot 2C.

## Qui peut inspecter

Le commentaire de `create_listing_evaluations_table` (Étape 0) avait déjà
tranché le principe : *"les inspecteurs certifiés ne sont pas un 5ᵉ rôle
distinct des 4 listés en 1.2 — gérés comme un sous-ensemble d'utilisateurs
admin habilités"*. Restait à décider **comment** distinguer ce
sous-ensemble.

**Décision :** `ListingPolicy::inspect()` autorise tout utilisateur
`role === 'admin'`, sans flag de certification dédié.

**Pourquoi pas un flag `is_inspector` :** contrairement aux agents
immobiliers, qui ont un parcours de certification complet dédié (Étape 9 :
carte professionnelle, pièce d'identité, agrément, file de vérification
48h), aucune étape de la feuille de route ne construit de parcours
d'onboarding pour les inspecteurs. Ajouter un flag sans aucun moyen de le
positionner via l'application (autre que du bidouillage manuel en base)
aurait été une donnée morte. Si un vrai besoin de granularité apparaît
(distinguer un admin support d'un inspecteur formé), le flag s'ajoute
alors facilement, en migration additive, sans rien casser.

## Visibilité de `GET /listings/{listing}/inspection`

**Décision :** endpoint public quand l'annonce est publiée (hors groupe
`auth:sanctum`), visible aussi par le propriétaire pour une annonce non
encore publiée.

**Justification :** Tome II 2.3 est explicite — *"un chiffre unique sur
cent, accompagné du détail complet pour qui souhaite l'examiner catégorie
par catégorie"*. Ce détail s'adresse d'abord au locataire potentiel, pas
seulement au propriétaire : c'est le mécanisme de confiance central du
Chapitre 2. Restreindre l'accès aurait été contraire à l'esprit du
référentiel. `risk_flags` (points de vigilance) reste inclus dans la
réponse publique pour la même raison (Tome II 2.4 : *"le locataire y
trouve la garantie qu'aucune information n'a été dissimulée"*).

Utilise `$request->user('sanctum')` explicitement (leçon retenue du bug
corrigé par Axel sur `ListingController::show()` au Lot 2A :
`$request->user()` seul ne se résout pas de façon fiable pour une route
placée hors du groupe `auth:sanctum`).
