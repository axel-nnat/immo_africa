# Journal de finalisation backend

## 2026-11-03

- Création de la branche `chore/backend-finalization`.
- Snapshot local committé : `0d12a7d`.
- Baseline documentée dans `00-baseline.md`.
- Aucun fichier déplacé en quarantaine ; décision documentée dans `01-tri-projet.md`.
- Mise à jour de `symfony/mime` vers 7.4.22.
- Provider de paiement enregistré et routes CinetPay centralisées.
- Scheduler complété pour les retries et les pénalités quotidiennes.
- Tests de régression du provider, du scheduler et des doublons de routes ajoutés.
- Les tests locaux ciblés sont verts ; la suite complète doit être relancée après les changements.
- Validation complète après le lot : 600 tests passés, 4 ignorés, 1 828 assertions ;
  PHPStan sans erreur ; Pint réussi ; Composer Audit sans avis.

Prochaine action : poursuivre la matrice sur les domaines encore partiels (rétention CNI, purge,
agent, partenaires, tableaux de bord et intégrations externes) sans activer de paiement réel.

## 2026-11-04

- Vérification de reprise n°3 : branche `chore/backend-finalization`, état du dépôt et preuves
  B/C/D/G/H/I/J/K/L consignés dans `03-verification-reprise.md`.
- Rétention CNI documentée comme **PROPOSITION À VALIDER JURIDIQUEMENT** ; la purge conserve
  le statut vérifié et les données comptables, avec legal hold à intégrer au futur modèle de litige.
- Lot retention/contenu légal validé : `606` tests passés, `4` ignorés, `1 853` assertions,
  PHPStan 0 erreur, Pint OK et Composer Audit propre.
- Point de retour demandé : tag local `backend-final-checkpoint-3` posé après le commit du lot.

Prochaine action : implémenter le modèle de litige, le journal d'audit, le rôle médiateur et le
blocage de restitution de caution, sans activer de fournisseur externe.

- Priorité 1 — médiation, sous-lot bail : modèle polymorphe `Dispute`, journal `DisputeAudit`,
  transitions auditées `open → in_progress → resolved/escalated`, policy d'accès et rôle
  médiateur ajoutés.
- La restitution de caution est refusée tant qu'un litige bail est actif ; après résolution,
  le délai réglementaire de 7 jours continue d'être calculé par la logique existante.
- Routes ajoutées sous `/api/v1` pour ouvrir/consulter un litige et changer son état ; les
  notifications de changement restent branchées sur le canal SMS mock local.
- Tests `LeaseMediationTest` : 3 passés, 17 assertions ; PHPStan 0 erreur, Pint OK.
- Limites restantes de ce sous-lot : rattachement partenaire, litiges réservation et test
  explicite de lecture médiateur des messages/paiements/photos à élargir.
- Le garde-fou `NotificationAuditTest` a été mis à jour pour enregistrer
  `DisputeStatusChangedNotification` (`0712332`).
- Validation complète après correction : `609` tests passés, `4` ignorés, `1 874` assertions,
  Pint OK, PHPStan 0 erreur et Composer Audit sans avis.

## Reprise n°4 — 2026-11-04

- Cadrage bêta fermée Douala : indice de quartiers, valorisation, recommandation,
  prédiction, abonnements et tableaux de bord sont reportés en V1 dans `docs/roadmap-v1.md`.
- Vérification fonctionnelle de `DisputeResource` : le dossier médiateur renvoie les messages,
  les paiements et les photos réels, avec test dédié.
- Médiation étendue aux réservations ; un seul litige actif par dossier, motif obligatoire,
  tiers refusé et transitions contrôlées.
- Résolution métier ajoutée avec issue `tenant` / `landlord` / `shared` et montant retenu
  plafonné à la caution ; aucun partage automatique de fonds n'est décidé sans validation métier.
- Suspension du délai : état des lieux le 4 novembre, litige du 6 au 9 novembre, échéance
  exacte décalée du 11 au 14 novembre ; escalade automatique configurable et planifiée.
- Tests ciblés de reprise n°4 : 7 passés, 31 assertions.
- Validation globale du sous-lot médiation : `613` tests passés, `4` ignorés, `1 888`
  assertions, Pint OK, PHPStan 0 erreur et Composer Audit sans avis.

Prochaine action : finaliser le sous-lot partenaires minimal puis le conseiller conversationnel
structuré ; les drivers réels restent désactivés et les intégrations externes bloquées.
