# Pack de recette backend bout en bout

Date : 2026-11-05. Environnement : WAMP, PHP 8.2+, MySQL, Redis. Les comptes sont ceux du
seeder de démonstration ; mot de passe local commun : `password` (ne jamais le réutiliser).

## Préparation

- [ ] `php artisan migrate:fresh --seed` sur une base jetable.
- [ ] `php artisan route:list --path=api/v1`.
- [ ] `php artisan schedule:list`.
- [ ] `composer run validate-backend`.
- [ ] Les drivers SMS/OCR/antivirus et paiements restent simulés.

## Parcours livrés

| Case | Parcours | Résultat attendu | Tests automatiques |
|---|---|---|---|
| [ ] | OTP et profil | expiration, quota et rôle contrôlés | `RequestOtpTest`, `VerifyOtpTest` |
| [ ] | annonce résidentielle | publication après modération seulement | `ListingModerationTest` |
| [ ] | annonce business/évènement | classe d'usage et type cohérents | suites Listing |
| [ ] | recherche | biens publiés seulement, Meilisearch skip explicite hors service | `ListingSearchTest` |
| [ ] | photos/vidéo | upload privé, job, trois variantes, antivirus simulé | `ListingPhotoUploadTest` |
| [ ] | messagerie | participants uniquement, numéro masqué | suites Chat |
| [ ] | candidature et bail | transitions et documents protégés | suites Applications/Leases |
| [ ] | restitution et litige | caution bloquée, médiation auditable, suspension | `LeaseMediationTest` |
| [ ] | réservation courte durée | QR, réponse, paiement simulé | suites Bookings/Payments |
| [ ] | partenaire | lecture publique limitée, admin et rattachement | `PartnerTest` |
| [ ] | conseiller | critères, classe d'usage, repli honnête | `ConversationAdvisorTest` |
| [ ] | agent | certification, badge, SLA, plafond 100 | `AgentCertificationTest` |
| [ ] | purge | rétention conforme à la configuration et journalisée | suites retention |

## Comptes et données de démonstration

- propriétaire : `demo.owner@immoafrica.test`
- locataire : `demo.tenant@immoafrica.test`
- agent certifié : `demo.agent@immoafrica.test`
- inspecteur : `demo.inspector@immoafrica.test`
- médiateur : `demo.mediator@immoafrica.test`
- administrateur : `demo.admin@immoafrica.test`
- données : trois classes à Douala, un bail actif, une réservation courte durée, un litige ouvert,
  une banque de séquestre de démonstration.

## Attaques manuelles obligatoires

- [ ] A lit la ressource de B : 403/404 standard.
- [ ] A modifie la ressource de B : 403/404.
- [ ] webhook falsifié : rejeté et journalisé.
- [ ] OTP forcé : rate limit et code invalide rejetés.
- [ ] dépassement de quota : réponse 422/429 exacte.
- [ ] agent non certifié publie ou agit : refus.
- [ ] agent certifié tente la 101e annonce active : refus exact.
- [ ] litige ouvert puis demande de restitution : refus tant qu'actif.
- [ ] médiateur tente d'écrire un bail, message ou paiement : 403.
- [ ] second litige actif sur le même dossier : refus.
- [ ] tiers upload une preuve : 403/404.
- [ ] réponse publique inspectée : aucun CNI, chemin privé, token, score de risque ou donnée de modération.

## Verdict

| Critère | Résultat |
|---|---|
| Suite automatisée verte | oui |
| PHPStan/Pint/audit | oui |
| Base fraîche et seed réaliste | à exécuter sur base jetable |
| Recette manuelle sécurité | à exécuter |
| Fournisseurs réels | non, bloqués par décision 0036 |
| Backend prêt pour la bêta simulée | **oui sous réserve de la recette manuelle** |
| Backend prêt pour les paiements réels | **non** |
