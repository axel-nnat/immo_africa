# MANIFEST — Étape 8 : mode hors-ligne, marché africain et modération

Dernière mise à jour : 2026-10-05

La conception complète, les contrats et les portes de passage sont dans
[`CONCEPTION.md`](./CONCEPTION.md).

| Sous-lot | Contenu | État | Archive miroir |
|---|---|---|---|
| 8A-1 | Schéma additif, service de modération transactionnel, file/détail/décisions admin, indexation et notification après commit, réexamen du contenu/média publié | Livré ; migration appliquée localement ; durcissement 8A-2 ajouté | `ImmoAfrica_Etape8_Lot8A-1.zip` |
| 8A-2 | Confidentialité des ressources, verrouillage média, explication du score, SLA, alertes idempotentes et planification | Livré ; migration appliquée ; Pest complet 576 passés / 4 ignorés ; PHPStan sans erreur | `ImmoAfrica_Etape8_Lot8A-2.zip` |
| 8A-3 | `display_location`, inventaire SMS et interrupteur de doublon | Livré ; 596 tests passés / 4 ignorés ; PHPStan sans erreur | `ImmoAfrica_Etape8_Lot8A-3.zip` |
| 8B-0 | Fiche annonce reliée depuis résultats | Livré ; lint, typecheck, 12 tests front et build Next.js validés | `ImmoAfrica_Etape8_Lot8B-0.zip` |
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

## Journal de lot — 8A-3

- **P1 — localisation :** formatter pur et partagé ajouté à `ListingResource`,
  `ListingSearchResource` et à la réponse de localisation du FAQ bot. Tests
  couvrant les doublons accentués, champs vides, espaces et repère de 200
  caractères ; test de détail public et ressource de recherche. Pest ciblé :
  23 tests passés, 46 assertions. Aucun changement de schéma.
- **P2 — audit SMS :** commande en lecture seule et registre explicite des neuf
  notifications concrètes ; vérification des canaux, du classement critique
  et du nombre de segments GSM-7/UCS-2. Les notifications critiques ont un SMS
  limité à un segment.
- **P3 — doublon SMS :** `NOTIFY_SMS_DUPLICATE` est activé par défaut et peut
  désactiver le canal SMS des notifications critiques, sauf l'OTP. Les canaux
  Push et WhatsApp restent inchangés. Les écarts de classification et de
  canaux sont consignés dans la décision 0040 et la documentation API.
- **Validation :** Pest ciblé, 65 tests / 268 assertions ; Pest complet,
  596 passés / 4 ignorés / 0 échec (1 818 assertions), avec
  `memory_limit=1G` ; Pint ciblé réussi ; PHPStan niveau 5 `[OK] No errors`,
  baseline inchangée. Le collecteur `inputs_8.txt` inclut les contrats et
  décisions de l'Étape 8 sans lire `.env`.
- **À suivre :** arbitrer les écarts de canaux et de criticité énumérés dans
  [l'audit SMS](../../api/etape8-notifications.md) au prochain lot concerné.

## Journal de lot — 8B-0

- La route serveur `/annonce/[id]` charge les ressources publiques annonce et
  inspection, avec mapping typé, délai réseau de 8 secondes, page 404 pour les
  annonces non visibles et état explicite quand l'API est indisponible.
- La vue est prop-only et sans composant client ; les cartes de recherche
  ouvrent la fiche. La présentation reprend les tokens déjà présents, met le
  repère en premier et n'invente ni badge de titre vérifié ni profil
  propriétaire.
- Outils de test ajoutés et épinglés après vérification de compatibilité :
  Vitest 4.1.11, Testing Library React 16.3.3 et jsdom 27.0.1. Aucun autre
  paquet direct ajouté pour le lot.
- Build Next.js 16.3.1/Turbopack : `/annonce/[id]` First Load JS de 462 225
  octets non compressés, identique à la page d'accueil et sans chunk propre à
  la fiche. Voir la [décision 0041](../../decisions/0041-fiche-annonce-web.md)
  et la [doc web](../../web/fiche-annonce.md).
- **Validation :** 12 tests front réussis ; `npm run lint`, `npm run typecheck`
  et `npm run build` réussis. La suite API n'a pas été modifiée ni relancée.
- **À suivre :** cache IndexedDB LRU du lot 8B-1. Vérifier au déploiement que
  `API_BASE_URL` pointe vers l'API, et régler CORS du stockage photo avant la
  recette hors-ligne.
