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

## Reprise n°5 — médiation — 2026-11-04

- Vérification du trailer de `2ea32c0` : `Co-authored-by: Copilot
  <223556219+Copilot@users.noreply.github.com>` correctement formé.
- Dossier de litige réservation complété avec messages, paiements et photos réels via
  `dispute_evidence_photos`, avec test de lecture médiateur.
- Médiateur strictement en lecture : restitution, transitions sans issue, double litige et
  accès tiers testés ; les actions métier restent réservées aux parties ou à la transition
  de médiation autorisée.
- Montant retenu supérieur à la caution refusé à `300001` FCFA ; montant égal à `300000` accepté.
- Notifications testées pour les quatre états `open`, `in_progress`, `escalated`, `resolved` et
  enregistrées dans `NotificationAuditRegistry`.
- Deux litiges successifs testés : suspensions de 2 jours + 2 jours, échéance exacte décalée
  du 11 au 15 novembre 2026. La médiation est marquée COMPLET pour la bêta fermée.
- Délai d'escalade de 72 heures et règle de partage `shared` documentés comme **PROPOSITIONS À
  VALIDER JURIDIQUEMENT/MÉTIER** ; aucun partage automatique n'est exécuté.

## Reprise n°6 — correctifs de médiation — 2026-11-04

- Ajout de `POST /api/v1/bookings/{booking}/disputes/evidence`, réservé au demandeur ou au
  propriétaire de l'annonce.
- Les fichiers sont validés par FormRequest (image, types autorisés, 10 MiB maximum), analysés
  via `AntivirusScannerContract`, puis conservés sur le disque privé sous un identifiant opaque.
  Aucun chemin de stockage n'est exposé dans la réponse ou la ressource médiateur.
- Tests ajoutés pour l'upload réel, l'IDOR d'un tiers, le refus d'écriture du médiateur et la
  lecture médiateur de la preuve déposée par endpoint.
- La résolution expose désormais `retained_amount` et `refund_amount`; aucun versement
  automatique n'est exécuté pour `shared`.
- Validation ciblée : 13 tests passés, 62 assertions ; PHPStan 0 erreur ; Pint OK.
- La matrice sépare désormais Médiation (`COMPLET`) et Partenaires (`ABSENT`).

## Validation globale — 2026-11-04

- `composer run validate-backend` est vert après correction du runner de tests : Pint OK,
  PHPStan 0, `627` tests passés, `4` ignorés, `1 957` assertions et Composer Audit sans avis.
- Le runner utilise directement Pest avec `memory_limit=1G` ; `artisan test` réinitialisait
  le plafond à 128 MiB pendant les tests GD d'images et provoquait un faux échec de validation.
- Les dépendances Symfony ont été mises à jour vers les versions corrigées, notamment
  `http-foundation`, `http-kernel`, `routing` et `yaml` en `7.4.23`.
- La matrice a été corrigée pour refléter les livraisons réelles : partenaires `PARTIEL`,
  conseiller `PARTIEL`, agent réduit `PARTIEL`, et aucun domaine non livré n'est déclaré COMPLET.

## Reprise clôture — 2026-11-05

- Connexion MySQL de test débloquée et prouvée par `php artisan migrate:status --env=testing` :
  toutes les migrations étaient `Ran`.
- Lots committés séparément :
  - `c105c57` — documentation sécurité, recette et API ;
  - `2eab028` — scripts de charge ;
  - `72faa0e` — seeder Douala ;
  - `2b1a7df`, `e44da1f`, `f1398fc` — corrections d'idempotence et compatibilité MySQL du seeder ;
  - `007717e` — variables d'environnement bêta non secrètes.
- Validation après chaque lot : Pint OK, PHPStan 0, `627` tests passés, `4` ignorés,
  `1957` assertions, Composer Audit propre.
- `migrate:fresh --seed --env=testing` réussi. Une seconde exécution du seeder conserve
  exactement `6` utilisateurs, `3` annonces, `1` bail, `1` réservation, `1` litige et
  `1` partenaire.
- Rollback de `2026_11_04_000006_add_agent_certification_documents`, puis re-migrate :
  réussi ; `migrate:status` confirme toutes les migrations `Ran`.
- Médiation ciblée : `13` tests passés, `62` assertions dans `LeaseMediationTest`.
- Les réserves de médiation déjà couvertes n'ont pas été recréées ; les tests existants
  prouvent le contenu réel, la suspension, l'escalade, la lecture seule, `shared`,
  l'IDOR et les notifications.
