# Décision 0036 — Mise en suspens des parties de l'Étape 6 qui dépendent de tiers

Date : 2026-10-02 — Statut : **décidée par le fondateur** (Axel). Remplace l'ordre « Étapes 0 à 6 d'abord, sans exception » du document maître (Section G, « Ordre non négociable »)
pour le seul périmètre listé ci-dessous.

## Contexte
Le projet est nouveau : les partenaires (banque pour le séquestre, juriste, compte CinetPay de production) et le financement de chaque volet ne sont pas
encore assurés. Le fondateur choisit de **ne pas avancer sur ce qu'il ne maîtrise pas** et de poursuivre sur les lots qui ne dépendent d'aucun tiers.

## Pourquoi cette dérogation reste cohérente avec les Tomes
- Tome I 9.2 : au jalon M3 (MVP), **0 réservation et 0 FCFA de volume** sont prévus ; les réservations démarrent à M6. Le MVP n'a donc pas besoin de paiements réels.
- Tome II 7.3 : les frais de visite sont gratuits au lancement.
- Tome I 7.4 / 7.2 : « la confiance ne se sacrifie jamais à la croissance » et « jamais une caution ailleurs que sous séquestre bancaire ». La suspension **protège** ces règles : on n'ouvre pas de paiements réels sans les conditions réunies.

## État de l'Étape 6 : close côté développement jusqu'au Lot 6B-2 / 6C-2, suspendue pour le reste
Suite de tests au moment de la suspension : **512 passed, 4 skipped, 0 échec**.

### Points suspendus
| Point | Dépendance externe | Condition de reprise | Garde-fou en attendant |
|---|---|---|---|
| Convention de séquestre avec la banque partenaire (critère 2) | Partenaire bancaire | Convention signée | Aucune mention « sous séquestre bancaire » en interface (P14) |
| Lot 6B-3a : `EscrowService` branché sur le vrai webhook ; simulations limitées à local/testing ; accès admin | Paiements réels (compte CinetPay de production + banque) | Ouverture des paiements réels | **Aucune bêta avec paiements** (voir verrou ci-dessous) |
| Lot 6B-3b : échéanciers dans le parcours du bail, frais en vrais paiements, SMS d'échéance et de pénalité, caution diaspora à 2 mois, clause de pénalité au bail | Idem + juriste pour la clause | Idem | Idem |
| Lot 6C-3 : résolveur d'agent réel, commission exigible à la remise des clés | Module agent (Étape 9) + séquestre | Étape 9 livrée et séquestre actif | Le résolveur par défaut répond « pas d'agent » : aucune commission n'est créée |
| Versement réel de commissions, loyers reversés, cautions restituées (« flux sortants ») | Banque partenaire, contrat de transfert | Convention signée | États en base uniquement, aucun virement |
| Pénalité de retard (P5) | Relecture par un juriste camerounais/OHADA | Clause validée et inscrite au bail | `PAYMENTS_LATE_PENALTY_PERCENT=0` en production |
| Carte bancaire diaspora (lot 6E, P11) | Activation côté CinetPay | Activation confirmée | Canal Mobile Money seul |
| Recette en bac à sable CinetPay | Compte bac à sable / production CinetPay | Compte disponible | L'ordre des champs de signature n'est validé que par la documentation |

### Verrou de mise en production (non négociable)
**Aucune bêta ni mise en production impliquant de vrais paiements** tant que les points suivants ne sont pas tous levés :
1. Lot 6B-3a livré (simulations restreintes à `local`/`testing`, `EscrowService` branché, garde « caution sous séquestre ») ;
2. convention de séquestre signée ;
3. recette bac à sable CinetPay passée ;
4. `RetryPendingPayments` et `payments:apply-late-penalties` planifiés (`php artisan schedule:list`) ;
5. pénalité relue par un juriste (ou laissée à 0 %).
Une bêta **sans paiement** (annonces, vérification, recherche, messagerie) reste possible : elle correspond au MVP du Tome I 9.2.

### Ce qui reste actif et reste vrai
Tout le code des Lots 6A-1 à 6C-2 et la décision 0035 (P1 à P17) restent en place ; les décisions P1 à P17 non liées à un tiers ne sont pas remises en cause.

## Comment reprendre
Quand une condition est levée : écrire une décision qui remplace la ligne concernée du tableau, puis relancer le lot correspondant (les fichiers à fournir sont listés dans `docs/sessions/etape6/6B-1_resume.md` et `tools/collect-6B2-inputs.ps1`).

## Conséquence sur la feuille de route
L'Étape 7 (réservation courte durée) dépend du paiement : elle sera reprise après les étapes sans dépendance externe, avec la passerelle de paiement simulée (interface `PaymentGateway`) tant que le compte CinetPay n'est pas disponible. La pré-autorisation d'un paiement mobile (Tome II 3.8) devra être vérifiée contre ce que CinetPay permet réellement.
