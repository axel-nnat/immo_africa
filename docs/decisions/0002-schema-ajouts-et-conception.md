# 0002 — Ajouts au schéma non issus littéralement des Tomes

**Statut :** actée à l'Étape 0.

Le document maître demande de signaler clairement tout ajout qui n'est pas une donnée d'origine
des Tomes (déjà fait pour les 4 tables ajoutées : `saved_searches`, `neighborhood_indices`,
`agent_mandates`, `partners`). Cette note documente les ajouts **à l'intérieur** des tables, plus
fins que le simple nom de table.

## 1. `agent_mandates.mandate_type` (exclusive / non_exclusive)

Cette distinction ne figure pas explicitement au Tome II, chapitre 4 (le tableau 4.3 ne détaille
que portefeuille / leads / agenda / mandats électroniques / API). C'est un ajout de bon sens pour
qu'un mandat électronique OHADA soit exploitable, pas une donnée d'origine.

## 2. `users.last_dispute_at`

Provisoire, en attendant le vrai système de litiges (Étape 12, table `disputes`). Colle exactement
au critère du score de fiabilité (1.5) : « Historique sans litige · +20 · Aucun signalement en six
mois ». Le service de score (Étape 1) comparera cette date à `now()->subMonths(6)`.

## 3. `agent_mandates` fait office de portefeuille agent

Pas de table séparée « portefeuille » : le portefeuille d'un agent se déduit de ses mandats actifs
(`agent_mandates` où `agent_id = X` et `status = 'active'`). Plus simple, une seule source de
vérité.

## 4. Relations polymorphiques plutôt que des clés étrangères figées

Trois tables utilisent des colonnes polymorphiques Laravel (`*_type` / `*_id`) plutôt qu'une FK
unique, pour éviter de figer une seule table cible :

- **`payments`** (`payable_type` / `payable_id`) — un paiement peut régler un loyer, une caution,
  des frais de dossier, une commission d'agent, un boost ou (V1) un abonnement. Une FK unique vers
  une seule table n'aurait pas pu couvrir tous ces cas. Ceci résout aussi une question d'ordre de
  migration : `payments` n'a pas besoin d'attendre `boost_orders` ou une future table
  `subscriptions`, puisqu'il n'y a pas de contrainte FK réelle vers la cible polymorphique.
- **`reviews`** (`reviewable_type` / `reviewable_id`) — un avis peut porter sur une `application`
  (longue durée) ou un `booking` (courte durée), au lieu de deux colonnes FK nullables dont une
  seule serait renseignée à la fois.
- **`admin_logs`** (`subject_type` / `subject_id`) — une action de modération peut cibler une
  annonce, un utilisateur, un litige, etc.

## 5. `users` n'est pas recréée, elle est complétée

La migration par défaut de Laravel (`0001_01_01_000000_create_users_table.php`, générée par
`composer create-project`) n'est **pas remplacée** — une migration `add_immoafrica_fields_to_users_table`
vient l'compléter par-dessus. Remplacer le fichier par défaut aurait risqué un conflit avec ce que
`php artisan install:api` génère également dans le même dossier.

Dans cette même migration, `email` est rendu **nullable** : le Tome II fait du **téléphone** l'identifiant
central de l'inscription (parcours en 6 étapes, 1.3), l'email n'étant qu'un bonus optionnel de +10 points
au score de fiabilité (1.5), jamais une étape obligatoire. `phone` devient donc la colonne unique et
requise ; `email` reste unique mais optionnelle (MySQL autorise plusieurs `NULL` dans une colonne
`UNIQUE`).

## 6. `applications.status` et `bookings.status` en chaîne libre, pas en ENUM MySQL

Le document maître demande explicitement une **« machine à états explicite »** pour ces deux tables,
respectivement aux Étapes 5 et 7. Figer dès l'Étape 0 la liste complète des états possibles dans un
`ENUM` MySQL aurait anticipé une conception qui ne revient qu'à ces étapes-là (et un `ENUM` MySQL est
pénible à faire évoluer — `ALTER TABLE` obligatoire à chaque nouvel état). Ces deux colonnes sont donc
des `VARCHAR` indexés ; la validité des transitions sera imposée au niveau applicatif à l'Étape 5/7, pas
au niveau de la base.

## 7. Montants en FCFA : entiers, pas décimaux

Le FCFA n'a pas de sous-unité utilisée en pratique (pas de centimes). Tous les montants
(`listings.price`, `listings.charges`, `listings.deposit_amount`, `payments.amount`,
`boost_orders.amount`) sont donc des `unsignedBigInteger`, pas des `decimal`. Seuls les taux
(`agent_mandates.commission_rate`) restent `decimal`.
