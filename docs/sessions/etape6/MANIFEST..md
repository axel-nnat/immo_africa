# MANIFEST — Étape 6 : Paiements Mobile Money & séquestre
**STATUT GLOBAL : SUSPENDUE pour les points dépendant de tiers (décision 0036, 2026-10-02).** Tests : 512 passed, 4 skipped.

| Lot | Contenu | Statut |
|---|---|---|
| 6A-1 | Fondations CinetPay : client, signature, migrations, schéma-check | CLOS |
| 6A-2 | Webhook, contre-vérification, idempotence, relance, événements | CLOS |
| 6B-1 | Règles pures : fractionné, pénalité, répartition 50/50 des frais | CLOS |
| 6B-2 | Échéancier de versements | CLOS |
| 6C-1 | Calcul de commission, `db:dump-columns`, script de collecte | CLOS |
| 6C-2 | Registre de commissions (livre de comptes, sans versement) | CLOS |
| DEC | Décisions P1-P17 (0035) + garde « seuls les loyers se fractionnent » | CLOS |
| 6B-3a | Branchement `EscrowService`, simulations limitées à local/testing, accès admin | **SUSPENDU** (paiements réels / banque) |
| 6B-3b | Échéanciers dans le bail, frais en vrais paiements, SMS, caution diaspora 2 mois, clause de pénalité | **SUSPENDU** |
| 6C-3 | Résolveur d'agent réel, commission exigible à la remise des clés | **SUSPENDU** (Étape 9 + séquestre) |
| 6E | Carte bancaire diaspora | **SUSPENDU** (activation CinetPay) |
| Flux sortants | Loyer reversé, caution restituée, commission versée | **SUSPENDU** (banque partenaire) |

## Verrou de mise en production
Aucune bêta avec de vrais paiements avant : 6B-3a livré, convention de séquestre signée, recette bac à sable passée, planification vérifiée
(`php artisan schedule:list`), pénalité relue par un juriste (ou à 0 %). Une bêta SANS paiement reste possible (MVP, Tome I 9.2).

## Petites vérifications sans tiers, à faire quand tu veux
- `php artisan schedule:list` : `payments:apply-late-penalties` et `RetryPendingPayments` doivent y figurer.
- `php artisan db:dump-columns bookings reviews admin_logs` avant l'Étape 7.
- `.env` de production : `PAYMENTS_LATE_PENALTY_PERCENT=0`.

## Prochaine action
Choisir l'étape suivante parmi celles sans dépendance externe (proposition : Étape 8, puis Étape 9).
