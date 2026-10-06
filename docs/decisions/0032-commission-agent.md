# Décision 0032 — Commission liée aux agents certifiés (Lot 6C-1, calcul pur)

Date : 2026-09-30 — Statut : PROPOSÉE — **une ambiguïté des Tomes à trancher avant le câblage (6C-2)**

## Ce que disent les Tomes
- Tome II 4.4 : « ImmoAfrica prélève automatiquement une commission de 3 à 5 % sur chaque transaction générée
  par un agent certifié, calculée et versée sans intervention manuelle ».
- Tome II ch.1 (rôles) : l'agent dispose de « commissions automatiques ».
- Tome II 7.3 (distinct) : la commission de mise en relation d'un mois de loyer est un revenu ImmoAfrica.

## L'ambiguïté : qui reçoit ces 3 à 5 % ?
| Lecture | Bénéficiaire | Conséquence technique |
|---|---|---|
| A — commission DE l'agent | L'agent | Retenue sur le paiement du propriétaire puis VERSÉE à l'agent (transfert mobile money sortant) |
| B — commission SUR l'agent | ImmoAfrica | Simple écriture de revenu ; aucun versement sortant |

Le prompt de l'Étape 6 (document maître) retient la lecture A (« créditée sur un compte agent »), mais la phrase du
Tome II 4.4 (« ImmoAfrica prélève ») se lit aussi en B. Le calcul ci-dessous est identique dans les deux cas ;
le registre et le versement (6C-2) dépendent de la réponse. Sous A, un versement sortant exige l'API de transfert
CinetPay (contrat et frais à vérifier) et ajoute un risque financier : à traiter derrière une interface, avec mock en dev.

## Règles de calcul (implémentées, testées)
- Taux borné 3 % à 5 % (points de base, deux décimales maximum) ; défaut proposé 4 % (`config/commission.php`).
- Arithmétique entière uniquement ; commission arrondie au multiple de 5 FCFA le plus proche, moitié vers le haut
  (aucun biais systématique) ; jamais supérieure à la base ni négative.
- Tests sur les trois scénarios exigés : 3 %, 4 %, 5 % (75 000 FCFA → 2 250 / 3 000 / 3 750).

## Questions ouvertes pour 6C-2
1. Lecture A ou B ci-dessus ?
2. Base de calcul : premier loyer (longue durée) et montant de réservation (courte durée) ? Un mois de loyer par an ensuite ?
3. Qui fixe le taux de chaque agent (par mandat ? par annonce ? barème unique) ?
4. Comment l'agent est relié à la transaction (mandats/portefeuille : tables de l'Étape 0, Étape 9 pas encore construite).
