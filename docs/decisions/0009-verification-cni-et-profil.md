# 0009 — Vérification CNI, complétion de profil, portée des niveaux 3/4

**Statut :** actée à l'Étape 1.

## Stockage des documents CNI : disque `local`, pas Cloudflare R2

Les fichiers CNI recto/verso sont stockés via `Storage::disk('local')`. Dans Laravel 11/12, le disque
`local` pointe par défaut sur `storage/app/private` — privé par défaut, sans configuration
supplémentaire. Pas de nouveau disque à définir dans `config/filesystems.php`, et pas de dépendance à
des identifiants Cloudflare R2 pour cette étape (R2 est prévu au Tome III pour les fichiers en
général, mais rien n'impose qu'il porte déjà les documents d'identité à l'Étape 1 — bascule
envisageable à l'Étape 2 quand les photos d'annonces seront branchées sur R2).

## Colonne `cni_review_status`

Nouvelle colonne (migration `2026_08_18_000002`), cast en enum PHP natif `App\Enums\CniReviewStatus`
(`not_submitted` / `verified` / `pending_manual_review` / `rejected`). Un échec du mock OCR fait
passer le statut à `pending_manual_review` plutôt que de laisser `cni_verified_at` indéfiniment nul
sans explication — trace explicitement le « avec relecture manuelle en cas d'échec de la lecture
automatique » du Tome II 1.3.

Colonne créée à cette étape : aucun code existant n'en dépend, donc le cast enum ne risque pas de
casser une comparaison ailleurs (contrairement à `role`, laissé en chaîne brute par prudence — cast
non appliqué pour ne pas risquer de casser une comparaison `$user->role === 'owner'` déjà existante
ailleurs dans le code).

## Endpoint admin minimal pour la relecture manuelle

`POST /admin/users/{user}/cni-review` (`Admin\CniReviewController`), gardé par le Gate
`access-admin` au niveau de la route **et** dans `AdminCniReviewRequest::authorize()` (défense en
profondeur). Action ponctuelle et volontairement minimale — pas l'interface de modération complète
(Étape 8), juste ce point d'entrée précis explicitement demandé par 1.3.

Journalisée dans `admin_logs` (Tome III 6.1 : « journalisation de toute action administrative »).
Schéma réel confirmé après coup (voir résumé de session Étape 1) : `admin_id`, `action` (chaîne
libre, style `cni.approved` / `cni.rejected`, cohérent avec l'exemple `listing.approved` donné),
`subject_type`/`subject_id` (`nullableMorphs`), `metadata` (json nullable — pas `detail`),
timestamps. Écriture en `DB::table('admin_logs')->insert()` plutôt que via un modèle Eloquent
`AdminLog`, pour ne dépendre que du schéma de colonnes confirmé et pas d'un `$fillable`/`$casts`
que je n'ai pas sous les yeux.

## Colonne `whatsapp_number`

Absente du schéma actuel, alors que le Tome II 1.6 la liste comme document requis pour Propriétaire
**et** Demandeur. Ajoutée (migration `2026_08_18_000002`), distincte de `phone` (identifiant de
connexion / OTP) au cas où l'utilisateur utilise un autre numéro pour WhatsApp. Rattachée à la
complétion de profil (`ProfileController::maybeMarkProfileCompleted()`) : le profil est marqué
complet dès que `name`, `role` et `whatsapp_number` sont réunis. Le titre foncier et les coordonnées
bancaires ne sont volontairement pas exigés pour la complétion de profil à cette étape — les
coordonnées bancaires sont rattachées au séquestre (Étape 6), pas à l'inscription.

## Portée des 4 niveaux de vérification (1.4)

Les 4 badges/accesseurs sont **tous** implémentés sur `User` (les colonnes `*_verified_at` existent
déjà depuis l'Étape 0), mais seuls les **mécanismes de saisie** des niveaux 1 (téléphone, via
`request-otp`/`verify-otp`) et 2 (CNI, via `users/me/documents`) sont construits à cette étape. Le
selfie (niveau 3, « détection de mouvement en direct ») et le titre foncier MINDCAF (niveau 4) n'ont
pas de point d'entrée ici : le parcours d'inscription en 6 étapes (1.3) s'arrête à la CNI, et le
Tome II 3.2 rattache explicitement le titre foncier à la mise en ligne d'une annonce (« le
propriétaire s'inscrit, télécharge sa CNI et son titre foncier »), donc à l'Étape 2, pas à
l'inscription.

## Chiffrement au repos (Tome III 6.1, Tome II 7.4)

`cni_number` est déjà chiffré (cast Eloquent `'encrypted'`, fait à l'Étape 0) — c'est la seule
donnée listée par 7.4 (« CNI, selfie, coordonnées bancaires ») qui existe comme colonne à ce stade
(le selfie n'a pas de mécanisme, les coordonnées bancaires sont à l'Étape 6).

Le **téléphone n'est volontairement pas chiffré** : 7.4 ne le liste pas (contrairement à la CNI), et
il doit rester interrogeable pour la connexion (`User::where('phone', ...)`, unicité) — le
chiffrement Eloquent standard produit un texte différent à chaque opération, ce qui casserait
l'unicité et la recherche par égalité.
