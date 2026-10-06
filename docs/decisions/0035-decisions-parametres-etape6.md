# Décision 0035 — Décisions de paramétrage de l'Étape 6 (P1 à P17)

Date : 2026-10-02 — Statut : **décidée par délégation**. Axel a demandé à Claude de trancher en s'appuyant sur les Tomes I, II et III.
Toute décision ci-dessous est **révisable** : voir la règle de révision en bas.

Principe de décision : on suit le texte des Tomes quand il existe ; sinon on choisit la voie la plus prudente pour l'utilisateur
(règles non négociables du Tome I 7 : aucun frais caché, caution uniquement sous séquestre bancaire, pas de décision irréversible automatique).

| ID | Décision | Appui dans les Tomes | Où la changer |
|---|---|---|---|
| **P1** | Seuls le **premier loyer** et les **loyers mensuels** se règlent en 2 ou 3 versements. La **caution, les frais et les réservations** se règlent en une seule fois. La remise des clés reste conditionnée à 100 % du premier loyer et de la caution. | Tome III 1.6 (« loyer réglable en deux ou trois versements »), Tome II 3.5 (caution bloquée en séquestre). Le prompt maître évoque « premier loyer/caution » : on suit le Tome. | `config/payments.php` → `installments.fractionable_purposes` |
| P2 | Maximum **3** versements | Tome III 1.6 | `installments.max_count` |
| P3 | Intervalle de **10 jours** entre versements (versements aux jours 1, 11, 21 du mois) | Choix d'ingénierie, cohérent avec « 2 ou 3 versements » | `installments.interval_days` |
| P4 | Délai de grâce de **3 jours** ; le rappel SMS avant échéance et le délai de grâce restent deux mécanismes distincts | Tome II 3.6 (rappel J-3, alerte à J+5) | `installments.grace_days` |
| P5 | Pénalité de retard de **2 %, appliquée une seule fois**. **En production, elle reste à 0 % tant qu'un juriste camerounais/OHADA n'a pas relu la clause et que le bail ne la mentionne pas** (`PAYMENTS_LATE_PENALTY_PERCENT=0`). Le Tome dit seulement « configurable ». | Tome III 1.6 | `.env` : `PAYMENTS_LATE_PENALTY_PERCENT` |
| **P6** | **Lecture A** : la commission de 3 à 5 % est **due à l'agent** (prélevée sur le paiement du propriétaire). Direction cible ; **aucun versement réel** tant que la convention bancaire n'est pas signée (le registre suit l'état). | Tome II ch.1 (agent : « commissions automatiques »), Tome II 4.4. Indice : le Tome I 9.1 et le Tome III 1.7 ne listent aucune commission de 3-5 % parmi les revenus d'ImmoAfrica. | `.env` : `COMMISSION_BENEFICIARY` (`agent` ou `platform`) ; figé par écriture |
| P7 | Taux porté par le **mandat** de l'agent, **4 %** à défaut, borné à 3-5 % | Tome II ch.4 (mandats), 4.4 | `config/commission.php` |
| P8 | Base : **premier loyer** (longue durée) ; **montant de la réservation** (courte durée). Une fois par transaction, pas chaque mois. | Tome II 4.4 (« chaque transaction ») | Résolveur d'agent (Lot 6C-3) |
| P9 | Commission exigible à la **remise des clés confirmée** (longue durée) ; en courte durée, à la **fin du séjour sans litige** (à préciser à l'Étape 7). | Tome II 3.5 (rien n'est libéré avant la remise des clés) | Lot 6C-3 |
| P10 | Frais 50/50 : la part du propriétaire est **prélevée sur le loyer libéré**, avec une **ligne explicite** « loyer brut − frais = net » visible du propriétaire. | Tome II 7.3 (50/50), Tome I 7.3 (jamais de frais caché) | Lot 6B-3b |
| P11 | **Carte bancaire pour la diaspora** : **lot de suivi 6E, hors clôture de l'Étape 6** (dépend de l'activation côté CinetPay). Canal actuel : Mobile Money. | Tome III 1.6 (mode diaspora), Tome II 3.4 | `CINETPAY_CHANNELS` + champs client (6E) |
| P12 | Délais techniques de relance et d'expiration conservés (5 min / 60 min / 5 tentatives) ; à réviser après la bêta d'après le nombre de paiements en revue manuelle. | — | `config/cinetpay.php` → `retry` |
| P13 | Caution des locataires diaspora : **2 mois** de loyer, au lieu du 1 mois appliqué par défaut dans le code actuel. | Tome II 7.2 (dépôt de garantie « un à trois mois selon le profil »), Tome II 3.4 (« à déterminer ») | Lot 6B-3 (le code actuel du bail sera modifié après lecture des fichiers) |
| **P14 ⚑** | Aucune mention « sous séquestre bancaire » en interface tant que la convention avec la banque partenaire n'est pas signée. | Tome I 7.2 (règle non négociable) | Décision produit à lever après signature |
| P15 | SMS au locataire **3 jours avant** chaque échéance de versement et **dès l'application d'une pénalité**. | Tome III 1.6 (SMS systématique), Tome I 7.3 | Lot 6B-3b |
| P16 | Accès **administrateur en lecture seule** aux paiements et échéanciers (médiation). | Tome II 6.4 | Policies (Lot 6B-3a) |
| **P17 ⚑** | Endpoints de simulation de paiement actifs **uniquement** en `local` et `testing`. | Tome I 7.2, 7.4 | Lot 6B-3a |

## Mise en œuvre immédiate (ce lot)
- **P1** est appliqué dans le code : `InstallmentPlanService::create()` refuse de fractionner un paiement hors liste ; la règle se change dans la configuration.
- **P5** : à positionner dans le `.env` de production (`PAYMENTS_LATE_PENALTY_PERCENT=0`).
- Les autres décisions sont appliquées dans les Lots 6B-3 et 6C-3.

## Hors périmètre acté
L'argent **qui sort** (loyer reversé au propriétaire, caution restituée, commission versée à l'agent) reste un état tenu en base, sans transfert réel, jusqu'à la convention bancaire (lot « flux sortants », avec l'Étape 12).

## Règle de révision (« revenir sur les règles »)
1. Une décision n'est jamais modifiée en silence : on écrit une **nouvelle décision** (numéro suivant) qui indique « remplace la 0035, ligne Pn » et la raison.
2. La valeur technique est changée à l'endroit indiqué dans la colonne « Où la changer ».
3. Les Tomes restent la source : si un Tome est amendé, on réexamine les lignes qui citent le passage concerné.
4. Les lignes marquées ⚑ (P14, P17) découlent des règles non négociables du Tome I 7 : elles ne se lèvent qu'en modifiant ces règles elles-mêmes, par décision explicite du fondateur.
