# Étape 6 — Paiements Mobile Money & séquestre
## Rapport de clôture, fiche de décisions et plan de fin

*État au 2026-10-01 — suite de tests : 498 passed, 4 skipped (intégration Gemini, clé absente), 0 échec.*
*À ranger dans `docs/sessions/etape6/` à côté de `MANIFEST.md`.*

---

## 1. Les six critères d'acceptation de l'Étape 6

| # | Critère (prompt de l'Étape 6) | État | Ce qui est fait | Ce qui manque |
|---|---|---|---|---|
| 1 | Webhook à signature invalide rejeté et journalisé | **Fait** | Rejet 403, journal `payment_webhook_logs`, 8 tests dont falsification de montant | Validation de l'ordre des champs de la signature **en bac à sable CinetPay réel** |
| 2 | Aucune caution ne transite hors séquestre | **Partiel** | Colonne `escrow_partner_reference`, état du séquestre sur `leases` | Convention avec la banque partenaire ; refus d'initier un paiement de caution sans référence de séquestre configurée ; test dédié |
| 3 | `EscrowService` appelé par le vrai webhook, plus par une simulation | **Non fait** | Chaîne prête jusqu'à l'événement `InstallmentPlanCompleted` | Branchement sur `EscrowService` et restriction des endpoints de simulation (Lot 6B-3) |
| 4 | Fractionné 2 ou 3 versements, pénalité en cas de retard | **Moteur fait** | Découpage, échéancier stocké, pénalité unique, règlement par versement | Le locataire doit pouvoir **choisir** le nombre de versements dans le parcours du bail ; notification de pénalité ; clause dans le bail PDF |
| 5 | Commission agent correcte à 3 %, 4 %, 5 % | **Calcul et registre faits** | Calculateur, registre (accrued → released → paid_out), bénéficiaire figé | Lien agent ↔ transaction réel, déclenchement « exigible » à la remise des clés, décision A/B (Lot 6C-3) |
| 6 | Frais de dossier (2 000) et de bail (5 000) rapprochés d'un vrai paiement | **Répartition faite** | `FeeSplitter` 50/50 | Vrais paiements CinetPay reliés à `applications.dossier_fee_settled_at` (Lot 6B-3) |

## 2. Inventaire de ce qui est livré

- **6A-1 / 6A-2** — client CinetPay, vérification de signature, webhook léger + contre-vérification serveur à serveur, idempotence, relance, expiration, statuts (`pending`, `succeeded`, `failed`, `expired`, `needs_review`), consultation du statut, `payments:check-schema`.
- **6B-1** — règles pures : découpage en versements, pénalité de retard, répartition 50/50 des frais.
- **6B-2** — échéancier stocké (`installment_plans`, `payment_installments`), ouverture du paiement par versement (une seule session à la fois, ordre imposé), règlement automatique, pénalité quotidienne idempotente, événement `InstallmentPlanCompleted`.
- **6C-1 / 6C-2** — calcul de commission (3 à 5 %, arrondi au multiple de 5), registre de commissions, interface de résolution de l'agent (résolveur par défaut : « pas d'agent »).
- **Outils** — `db:dump-columns`, `tools/collect-6B2-inputs.ps1`.

## 3. Ce qui manque pour clore

### 3.1 Lot 6B-3 — branchement du séquestre *(bloqué : `inputs_6B2.txt`)*
1. `InstallmentPlanCompleted` → `EscrowService::markDepositReceived()` (caution) ou `markFirstRentReceived()` (premier loyer) ; la remise des clés continue de déclencher `confirmKeyHandover()` — jamais de loyer libéré avant.
2. Création des échéanciers dans le parcours du bail, avec **choix du nombre de versements** par le locataire.
3. Endpoints de simulation (`deposit-received`, `first-rent-received`, `markPaid`) restreints à `local` et `testing` ; tests des Lots 5B/5C adaptés.
4. Frais de dossier (2 000) et de bail (5 000) en vrais paiements, reliés à `dossier_fee_settled_at`.
5. Accès administrateur dans `PaymentPolicy` et `InstallmentPlanPolicy`.
6. Garde « caution hors séquestre impossible » + test.
7. Notifications du locataire : rappel avant échéance de versement, avertissement de pénalité (règle de transparence, Tome I 7.3).
8. Clause de pénalité dans le bail PDF (`LeasePdfContentTest` à compléter) : une pénalité non écrite au contrat est contestable.

### 3.2 Lot 6C-3 — commission réelle *(bloqué : `inputs_6B2.txt` + décision A/B)*
1. Résolveur réel : « cette transaction a-t-elle été générée par un agent certifié, sur quelle base, à quel taux ? ».
2. Passage `released` déclenché par la confirmation de remise des clés.
3. Annulation de commission si le bail est annulé avant remise des clés.

### 3.3 Recette en bac à sable CinetPay *(à faire chez toi — voir §5)*
Aucun test automatisé ne remplace un vrai paiement de test : l'ordre des champs de signature, les codes de la contre-vérification et la devise XAF n'ont été lus que dans la documentation.

### 3.4 Hors périmètre, à acter explicitement
L'Étape 6 gère **l'argent qui entre** (paiements, séquestre en état, commissions en livre de comptes). **L'argent qui sort** — versement du loyer au propriétaire, restitution de la caution au locataire, versement d'une commission à un agent — n'est que de l'état (`returnDeposit`, `markPaidOut`) : aucun transfert réel n'est exécuté. Avec un vrai séquestre bancaire, ces sorties passent par la banque partenaire. À planifier dans un lot « flux sortants » (avec l'Étape 12, partenaires) une fois la convention bancaire signée.

## 4. Fiche de décisions — paramètres

*Toutes ces décisions ont été **prises par délégation le 2026-10-02**, en s'appuyant sur les Tomes I à III : détail, sources et règle de révision dans `docs/decisions/0035-decisions-parametres-etape6.md`. Seul reste ouvert, hors paramètres : la convention de séquestre avec la banque partenaire.*

| ID | Paramètre | Valeur actuelle (où) | Ma recommandation | Pourquoi / conséquence | Ta décision |
|---|---|---|---|---|---|
| **P1** | **Qu'est-ce qui peut être fractionné ?** | Tout paiement de bail (code) | Loyers mensuels (+ premier loyer) ; **caution en une seule fois** | La clé n'est remise qu'à 100 % reçu : fractionner la caution ou le premier loyer retarde l'emménagement de jusqu'à 20 jours. Le Tome III 1.6 ne cite que le « loyer » comme fractionnable. **Attention : le prompt maître de l'Étape 6 parle, lui, de « premier loyer/caution »** — ma recommandation suit le Tome, pas ce prompt. | ✅ Décidé le 2026-10-02 (délégation) — voir décision 0035 |
| P2 | Nombre max de versements | 3 (`payments.installments.max_count`) | 3 | Tome III 1.6 | ✅ Décidé le 2026-10-02 (délégation) — voir décision 0035 |
| P3 | Intervalle entre versements | 10 jours (`interval_days`) | 10 jours | 3 versements tiennent dans un mois | ✅ Décidé le 2026-10-02 (délégation) — voir décision 0035 |
| P4 | Délai de grâce avant pénalité | 3 jours (`grace_days`) | 3 jours | Aligné sur le rappel SMS à J-3 ; l'alerte propriétaire/garant du Tome II 3.6 reste à J+5. Dans le code, rappel (avant échéance, `RentReminderCommand`) et délai de grâce (après échéance, `LatePenaltyCalculator`) sont deux mécanismes distincts. | ✅ Décidé le 2026-10-02 (délégation) — voir décision 0035 |
| P5 | Pénalité de retard | 2 % du versement, **une seule fois** (`late_penalty_percent`) | 2 %, unique | Dissuasive sans être punitive. **À valider juridiquement** (loi n° 77/016, OHADA) et à inscrire dans le bail | ✅ Décidé le 2026-10-02 (délégation) — voir décision 0035 |
| **P6** | **Qui reçoit la commission 3-5 % ?** | `agent` (`commission.beneficiary`) | **À toi de trancher** : A (due à l'agent) ou B (revenu ImmoAfrica) | Sous A, un versement sortant sera nécessaire (hors périmètre, §3.4). Sous B, aucune sortie d'argent. Le registre fonctionne dans les deux cas. **Indice textuel** : les tableaux de revenus du Tome I 9.1 et du Tome III 1.7 listent cinq sources (commission courte durée, mise en relation, boost, abonnements, état des lieux) et **aucune** commission de 3-5 % sur les agents — ce qui penche vers A (commission de l'agent). Pas une preuve : le Tome II 4.4 dit « ImmoAfrica prélève ». | ✅ Décidé le 2026-10-02 (délégation) — voir décision 0035 |
| P7 | Taux par défaut et qui le fixe | 4 % défaut, bornes 3-5 % (`commission.*`) | Taux porté par le **mandat** de l'agent, 4 % à défaut | Le mandat est le contrat entre propriétaire et agent (Tome II ch.4) | ✅ Décidé le 2026-10-02 (délégation) — voir décision 0035 |
| P8 | Base de calcul | Non définie | Premier loyer (longue durée) ; montant de la réservation (courte durée) | Une commission « par transaction » = une fois, pas chaque mois | ✅ Décidé le 2026-10-02 (délégation) — voir décision 0035 |
| P9 | Commission exigible quand ? | Non branché | À la **remise des clés confirmée** | Même règle que le loyer au séquestre : rien n'est acquis avant | ✅ Décidé le 2026-10-02 (délégation) — voir décision 0035 |
| P10 | Frais 50/50 : comment le propriétaire paie sa moitié ? | Non défini | Prélevée sur ce qui lui est dû (loyer libéré), pas un second paiement CinetPay | Évite de demander un paiement à un propriétaire pour 1 000 FCFA. **Critère obligatoire (Tome I 7.3, jamais de frais caché)** : le propriétaire voit une ligne explicite « Loyer brut − frais de dossier/bail = net », pas une différence silencieuse. | ✅ Décidé le 2026-10-02 (délégation) — voir décision 0035 |
| **P11** | **Canaux de paiement — lot de suivi 6E, HORS clôture de l'Étape 6** | `MOBILE_MONEY` (`CINETPAY_CHANNELS`) | Ajouter la **carte bancaire** pour la diaspora | Le Tome II impose aux diaspora passeport + garant ; un locataire à l'étranger n'a souvent pas de Mobile Money camerounais. La carte exige des champs client supplémentaires (nom, e-mail, adresse…) et l'**activation côté CinetPay**, dépendance externe : on ne bloque pas la clôture dessus. | ✅ Décidé le 2026-10-02 (délégation) — voir décision 0035 |
| P12 | Délais techniques | relance 5 min, expiration 60 min, 5 tentatives, attente 2/10/30/120/720 min (`cinetpay.retry`) | Garder, réviser après la bêta | Un paiement confirmé après 60 min passe en revue manuelle (`needs_review`) : surveiller leur nombre | ✅ Décidé le 2026-10-02 (délégation) — voir décision 0035 |
| P13 | Caution des locataires diaspora | « à déterminer » ; 1 mois par défaut (code existant) | Fixer une règle écrite (ex. 2 mois) | Le Tome II 3.4 laisse la case vide | ✅ Décidé le 2026-10-02 (délégation) — voir décision 0035 |
| **P14 ⚑** | **Exigence non négociable** — Affichage « sous séquestre bancaire » | Non affiché | **Ne pas l'afficher** tant que la convention bancaire n'est pas signée | Les fonds arrivent sur le solde marchand CinetPay, pas sur un compte bancaire séquestre (promesse du Tome I 7.2) | ✅ Décidé le 2026-10-02 (délégation) — voir décision 0035 |
| P15 | Notifications de versement | Aucune | SMS à J-3 de l'échéance + SMS à l'application d'une pénalité | Transparence (Tome I 7.3), canal SMS déjà en place | ✅ Décidé le 2026-10-02 (délégation) — voir décision 0035 |
| P16 | Accès administrateur aux paiements | Aucun | Lecture seule pour le rôle administrateur | Médiation (Tome II 6.4) | ✅ Décidé le 2026-10-02 (délégation) — voir décision 0035 |
| **P17 ⚑** | **Exigence non négociable** — Simulations de paiement | Actives | Limitées à `local` et `testing` | Sinon n'importe quel administrateur peut marquer une caution « reçue » en production : faille de confiance directe, pas un simple réglage. | ✅ Décidé le 2026-10-02 (délégation) — voir décision 0035 |

## 4 bis. Clôturée côté développement ≠ prête pour la production

Les six critères du §1 peuvent être « Fait » alors que la promesse de confiance du Tome I 7.2 n'est **pas encore tenue en production**.
Conditions à remplir avant d'ouvrir les vrais paiements (bêta comprise) :

| Condition | Pourquoi |
|---|---|
| ⚑ Convention signée avec la banque partenaire pour le séquestre (P14) | Sans elle, la caution reste sur le solde marchand CinetPay : la règle « jamais une caution ailleurs que sous séquestre bancaire » n'est pas honorée. Aucune mention « sous séquestre bancaire » en interface d'ici là. |
| ⚑ Simulations de paiement désactivées hors `local`/`testing` (P17) | Un administrateur pourrait marquer une caution « reçue » sans argent. |
| ⚑ Pénalité de retard relue par un juriste camerounais/OHADA et inscrite dans le bail (P5) | Une clause non écrite ou non conforme est contestable. Je ne suis pas juriste : aucun de ces chiffres n'est validé juridiquement. |
| ⚑ Ligne explicite « brut − frais = net » pour le propriétaire (P10) | Règle « jamais de frais caché ». |
| Recette réelle en bac à sable CinetPay passée (§5) | L'ordre des champs de signature n'a été lu que dans la documentation. |
| Flux sortants (versement du loyer, restitution de la caution, commission d'agent) : hors périmètre, à planifier avec la banque partenaire | Aujourd'hui, ce sont des états, pas des virements (§3.4). |

---

## 5. Recette en bac à sable CinetPay (Grille D : « recette manuelle »)

1. Renseigner `.env` : `CINETPAY_API_KEY`, `CINETPAY_SITE_ID`, `CINETPAY_SECRET_KEY`, `CINETPAY_NOTIFY_URL` (HTTPS **public** — tunnel cloudflared ou ngrok en local), `CINETPAY_RETURN_URL`, `CINETPAY_CURRENCY=XAF`.
2. `php artisan queue:work` et `php artisan schedule:work` lancés.
3. Créer un échéancier d'un petit montant (multiple de 5) et ouvrir le paiement : vérifier le lien CinetPay.
4. Payer avec un compte de test : vérifier dans `payment_webhook_logs` une ligne `accepted`, puis le versement passé en `paid`.
5. **Si `rejected_signature`** : copier une ligne de `payment_webhook_logs.payload` (sans secret) — l'ordre des champs de `config/cinetpay.php` se corrige sans toucher au code.
6. Refuser un paiement : statut `failed`, pas de relance automatique.
7. Laisser expirer un paiement : statut `expired` après 60 min.
8. Rejouer le webhook (même requête, deux fois) : un seul `PaymentSucceeded`.
9. Noter les codes réels renvoyés par `/payment/check` et la devise.

## 6. Définition de « Étape 6 clôturée » (côté développement)

*La mise en production est un second niveau : voir le §4 bis.*

- [ ] Les six critères du §1 sont tous « Fait ».
- [ ] Suite complète verte, y compris les tests des Lots 5B/5C adaptés.
- [ ] `php artisan schedule:list` affiche `payments:apply-late-penalties` et `RetryPendingPayments`.
- [ ] Recette bac à sable du §5 passée.
- [ ] Décisions P1 à P17 renseignées, paramètres reportés dans la configuration.
- [ ] Grille D passée : conformité aux Tomes, qualité (Pint/PHPStan), sécurité (rate limiting, signature), non-régression, documentation (README + `docs/api/`), recette manuelle.
- [ ] Audit des tables héritées `bookings`, `reviews`, `admin_logs` (`php artisan db:dump-columns bookings reviews admin_logs`) avant l'Étape 7.
- [ ] `MANIFEST.md` et mémoire du projet à jour.

## 7. Ordre de travail proposé

1. **Toi (≈ 10 min)** : lancer `tools\collect-6B2-inputs.ps1` et m'envoyer le fichier **produit** `inputs_6B2.txt` (pas le script) ; lancer `php artisan schedule:list`. *Les décisions P1-P17 sont prises (0035).*
2. **Lot 6B-3a** : branchement `EscrowService`, simulations restreintes, accès admin, garde « caution sous séquestre ».
3. **Lot 6B-3b** : échéanciers dans le parcours du bail avec choix du nombre de versements, frais en vrais paiements, notifications, clause de pénalité dans le PDF.
4. **Lot 6C-3** : résolveur d'agent réel, commission exigible à la remise des clés.
5. **Recette bac à sable** (§5), puis **Grille D** et clôture.
