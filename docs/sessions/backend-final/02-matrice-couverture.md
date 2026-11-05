# Matrice de couverture backend

Date de l'audit : 2026-11-05

Statut : `COMPLET` signifie que code, route, autorisation et test ont été retrouvés. `PARTIEL`
signifie que le moteur existe mais qu'une dépendance, une recette ou une surface métier manque.
`BLOQUÉ EXTERNE` signifie qu'une action ne peut pas être validée sans un fournisseur ou un contrat.

| Domaine | Fichiers principaux | Tests observés | Statut |
|---|---|---|---|
| Bootstrap, réponse JSON, erreurs API | `bootstrap/app.php`, `ApiResponse` | `ApiResponseFormatTest` | COMPLET |
| OTP et authentification | `AuthController`, `OtpService` | `RequestOtpTest`, `VerifyOtpTest`, `OtpServiceTest` | COMPLET |
| Profils, rôles, CNI | `ProfileController`, `DocumentController`, `PurgeExpiredCniDocuments`, contracts OCR/antivirus | `RegisterTest`, `DocumentUploadTest`, `CniReviewTest`, `CniRetentionTest` | PARTIEL — drivers réels et validation juridique de la durée externes |
| Annonces, médias, inspection | contrôleurs Listing, médias, inspection | suites Listing et Inspection | COMPLET |
| Modération et SLA | `ListingModerationService`, `ModerationSlaService` | suites Admin et SLA | COMPLET |
| Recherche et alertes | `ListingSearchService`, `SavedSearchMatchingService` | tests conditionnels Meilisearch | PARTIEL |
| Messagerie et masquage | services Conversation/Message, `ConversationRetentionService` | suites Chat, `ConversationRetentionTest` | COMPLET pour l'accès et la rétention simulée |
| Réservations courte durée | `BookingService`, QR, états | suites Bookings | COMPLET en simulation |
| Candidatures | `ApplicationController`, state machine | suites Applications | COMPLET |
| Baux et résiliation | services Lease, `LeaseTerminationController`, `DisputeService` | suites Leases, `LeaseMediationTest` | COMPLET pour la bêta — bail, caution, suspension et résolution médiée couverts ; partenaires hors périmètre de cette ligne |
| Paiements et échéanciers | CinetPay, webhook, `EscrowService`, installments | suites Payments | PARTIEL / BLOQUÉ EXTERNE pour le réel |
| Notifications | canaux SMS, Push, WhatsApp | suites Notifications | BLOQUÉ EXTERNE — contrats locaux et mocks couverts ; fournisseurs réels et credentials manquants |
| Agent, mandats, agenda, leads | certification, portefeuille | `AgentCertificationTest` | PARTIEL — certification, badge, SLA et plafond de 100 annonces livrés ; leads/commissions restent à compléter ; agenda/mandats/synchronisation REPORTÉS V1 |
| IA conversationnelle et moteurs avancés | `ConversationAdvisorService`, provider IA | `ConversationAdvisorTest` | PARTIEL — extraction structurée et repli honnête livrés ; valorisation/recommandation/prédiction reportées V1 |
| Indice de développement des quartiers | — | — | REPORTÉ V1 — données réelles non disponibles |
| Tableaux de bord et abonnements | — | — | REPORTÉ V1 — grille métier et facturation à valider |
| Médiation | `Dispute`, `DisputeAudit`, `DisputeController`, `DisputePolicy`, upload privé de preuves | `LeaseMediationTest` | COMPLET pour la bêta — bail/réservation, contenu réel, upload antivirus contrôlé, IDOR, lecture seule, résolution et suspension |
| Partenaires | `PartnerController`, `PartnerAssignment`, `PartnerResource`, policies | `PartnerTest` | PARTIEL — types, statut, couverture, rattachement, notification, administration et règle de séquestre bancaire couverts ; enrichissements métier et recette publique restent à confirmer |
| Purge conversations et rétention CNI | `ConversationRetentionService`, commandes de retention, config CNI | `ConversationRetentionTest`, `CniRetentionTest` | COMPLET en simulation — durée CNI à valider juridiquement et legal hold à intégrer à la médiation |

## Règles chiffrées déjà couvertes

Les règles OTP, scores de risque, Indice ImmoAfrica, commissions, frais, fractionnement, QR,
délais de réservation, SLA de modération et pénalités simulées possèdent des tests unitaires ou
feature ciblés. Les règles de production dépendant d'un fournisseur ou d'un contrat restent
explicitement bloquées.

## Propositions métier/juridiques à valider

- `DISPUTE_ESCALATION_HOURS=72` est une proposition de délai maximal avant escalade automatique.
- La résolution `shared` et le montant retenu sont enregistrés, mais aucune règle automatique
  de partage ou de versement n'est appliquée sans décision métier validée.
- La durée CNI configurée reste une **PROPOSITION À VALIDER JURIDIQUEMENT**.
- Les mentions légales, le délai d'escalade de 72 heures, la règle de répartition
  `shared`, le SLA agent de 48 heures et les quotas restent des **PROPOSITIONS À
  VALIDER JURIDIQUEMENT/MÉTIER**.
