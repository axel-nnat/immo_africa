# MANIFEST — Étape 8 : mode hors-ligne, marché africain et modération

Dernière mise à jour : 2026-10-04

La conception complète, les contrats et les portes de passage sont dans
[`CONCEPTION.md`](./CONCEPTION.md).

| Sous-lot | Contenu | État | Archive miroir |
|---|---|---|---|
| 8A-1 | Schéma additif, service de modération transactionnel, file/détail/décisions admin, indexation et notification après commit, réexamen du contenu/média publié | Livré ; migration appliquée localement ; durcissement 8A-2 ajouté | `ImmoAfrica_Etape8_Lot8A-1.zip` |
| 8A-2 | Confidentialité des ressources, verrouillage média, explication du score, SLA, alertes idempotentes et planification | Livré ; migration appliquée ; Pest complet 576 passés / 4 ignorés ; PHPStan sans erreur | `ImmoAfrica_Etape8_Lot8A-2.zip` |
| 8A-3 | `display_location`, inventaire SMS et interrupteur de doublon | À faire ; l'inventaire doit être validé avant tout patch | — |
| 8B-0 | Fiche annonce reliée depuis résultats | Requis ; aucune page de détail trouvée dans `web/src/app` | — |
| 8B-1 | Cache IndexedDB LRU (50 annonces) | À faire | — |
| 8B-2 | Service Worker, coque et vue hors-ligne | À faire | — |
| 8B-3 | E2E hors-ligne et recette téléphone/HTTPS | À faire | — |
| 8C | Interface admin de modération et clôture Étape 8 | À faire | — |

## Reprise 8A-1

- Les valeurs réelles castées de `listings.status` sont conservées :
  `draft`, `pending_moderation`, `published`, `rejected`, `archived`.
- La migration `2026_10_04_010000_add_listing_moderation_fields` ajoute les
  horodatages et champs de décision et prépare la file. Elle est `Ran` dans la
  base locale ; revérifier `php artisan migrate:status` dans tout nouvel
  environnement.
- La décision associée est
  [`0038-moderation-humaine-des-annonces.md`](../../decisions/0038-moderation-humaine-des-annonces.md).
- Vérification complète le 2026-10-04 : 560 passed, 4 skipped, 0 failed
  (1 627 assertions). Vérifications ciblées antérieures : `ListingModerationTest`,
  `ListingModerationSearchTest`, `ListingCreationTest` et
  `ListingPhotoUploadTest`.
- PHPStan ciblé (contrôleurs, service, ressource, notification) : aucune erreur.
- PHPStan complet le 2026-10-04 : 157 erreurs sur l'ensemble de l'API ; aucun
  nouveau diagnostic 8A-1 ciblé. Établir une baseline complète avant
  d'interpréter une variation.
- Pas de paiement réel. Aucun poids de `RiskScoreService` n'est modifié.

## 8A-2 — SLA, explications et durcissement

- Configuration : avertissement à 90 minutes, SLA à 120 minutes, surveillance
  toutes les 10 minutes. Voir la [décision 0039](../../decisions/0039-sla-de-moderation.md).
- L'alerte de dépassement peut arriver jusqu'à 10 minutes après l'échéance en
  raison de la cadence. Les marqueurs atomiques assurent un envoi au plus une
  fois par seuil et par soumission.
- Les champs de modération sont filtrés selon le rôle ; l'approbation renvoie
  `409 media_processing` tant qu'une photo ou vidéo est en attente/traitement.
- La migration `2026_10_04_020000_add_moderation_sla_alert_fields` est
  additive et appliquée localement. Elle ajoute les deux marqueurs SLA et
  `video_processing_status` ; l'index `(status, moderation_submitted_at)` déjà
  ajouté en 8A-1 est réutilisé.
- La suite complète après 8A-2 : 576 tests passés, 4 ignorés, 0 échec
  (1 733 assertions). PHPStan niveau 5 : `[OK] No errors`, baseline inchangée.
