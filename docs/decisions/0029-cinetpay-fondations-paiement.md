# Décision 0029 — Fondations du module de paiement CinetPay (Étape 6, Lot 6A)

Date : 2026-09-30 — Statut : proposée (à valider à la première exécution en bac à sable)

## Contexte
La table `payments` (Étape 0, polymorphe) existe mais son schéma n'avait pas été confirmé.
L'état du séquestre vit sur `leases` (Étape 5). CinetPay est l'agrégateur (MTN MoMo, Orange Money).

## Décisions
1. **Migration additive et défensive** sur `payments` : chaque colonne n'est ajoutée que si absente.
   Aucune colonne existante n'est modifiée. `down()` est volontairement vide (règle « additive-only »).
2. **`php artisan payments:check-schema`** vérifie le schéma réel (colonnes manquantes, colonnes NOT NULL
   sans défaut que le module ne renseigne pas). À lancer après `migrate`.
3. **Deux barrières avant tout effet métier** (Lot 6A-2) : signature du webhook valide, PUIS contre-vérification
   serveur à serveur du statut et du montant auprès de CinetPay. Le corps de la notification ne suffit jamais.
4. **Règle de prudence sur les statuts** : seul « ACCEPTED » vaut succès, seul « REFUSED » vaut échec ;
   tout autre cas reste « pending ».
5. **Ordre des champs de la signature configurable** (`config/cinetpay.php`) : à confirmer contre le bac à sable.
6. **Devise par défaut XAF** (franc CFA d'Afrique centrale, Cameroun), configurable. Montants entiers, multiples de 5.
7. **Interfaces `PaymentGateway` et `SignatureVerifier`** : la passerelle est remplaçable sans toucher au métier.
8. **Comparaisons de statut** toujours contre `PaymentStatus::Case` (leçon Étape 5). `PaymentStatus::fromValue()`
   tolère une colonne castée en enum ou restée en string.

## Limite connue
La caution arrive sur le solde marchand CinetPay, pas sur un compte bancaire séquestre. La règle « jamais sur un
compte ImmoAfrica » (Tome I 7.2) n'est tenue que par la convention avec le partenaire bancaire. La colonne
`escrow_partner_reference` permet de tracer la référence du compte séquestre. Ne pas afficher « sous séquestre
bancaire » en interface tant que cette convention n'existe pas. Point à valider avec le partenaire bancaire et un conseil.
