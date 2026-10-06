# Décision 0034 — Registre de commissions (Lot 6C-2)

Date : 2026-10-01 — Statut : appliquée (décision d'architecture, réversible) ; **la lecture A/B de la décision 0032 reste ouverte**

## Principe : un livre de comptes, pas un système de versement
Le registre fonctionne à l'identique dans les deux lectures du Tome II 4.4 :
- **Lecture A** (commission DE l'agent) : l'écriture est une dette envers l'agent, suivie jusqu'au versement.
- **Lecture B** (commission SUR l'agent) : l'écriture est un revenu ImmoAfrica, jamais versé.
Le bénéficiaire (`agent` | `platform`) est un réglage (`COMMISSION_BENEFICIARY`, défaut `agent` = lecture du document maître) **figé sur chaque
écriture à sa création** : basculer de lecture plus tard ne réécrit pas l'historique.

## Décisions
1. **Une commission par transaction** (`unique(source_type, source_id)`), calcul 100 % automatique via `CommissionCalculator` (6C-1).
2. **Cycle de vie** : `accrued` (calculée) → `released` (exigible : la transaction est acquise) → `paid_out` (versée) ; `cancelled` possible
   avant versement. Un versement est définitif : annuler une commission déjà versée exige un processus de reprise non construit (levée d'erreur explicite).
3. **Rien n'est exigible avant la remise des clés** (même règle que le loyer au séquestre) : le passage `released` sera déclenché au Lot 6C-3,
   depuis la confirmation de remise des clés.
4. **Aucun versement exécuté ici.** `markPaidOut` enregistre un versement fait ailleurs. Verser réellement de l'argent à un agent (transfert mobile
   money sortant) est un risque financier et réglementaire qui exige : la décision A/B, le contrat de transfert CinetPay, et un cadre juridique validé.
5. **Lien agent ↔ transaction par interface** (`CommissionContextResolver`), avec un résolveur par défaut qui répond « pas d'agent ».
   Le listener `AccrueCommissionOnPlanCompleted` est donc **sans effet** tant que 6C-3 n'a pas branché le vrai résolveur : installer ce lot ne change rien
   au comportement actuel du projet.
6. **Solde d'agent** (`balanceFor`) : dû / exigible / versé, commissions « agent » uniquement (prêt pour les tableaux de bord de l'Étape 11).

## Questions ouvertes pour 6C-3
- Lecture A ou B (décision 0032) ; base de calcul (premier loyer ? réservation ?) ; qui fixe le taux de chaque agent (mandat ? annonce ? barème ?).
- Comment l'agent est relié à une annonce ou un bail (tables de l'Étape 0 : colonnes réelles à lire avec `db:dump-columns`).
