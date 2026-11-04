# Vérification de reprise — phases B à L

Date : 2026-11-04  
Branche : `chore/backend-finalization`  
Dernier commit vérifié : `875d5ae fix: finaliser le bootstrap des paiements backend`

## Résultats

| Phase | Statut | Preuve |
|---|---|---|
| B — tri/quarantaine | FAIT | Vérification de `_quarantaine/INDEX.md` : aucun orphelin sûr confirmé, donc aucun déplacement. |
| C — dépendances | FAIT | `cd api && composer audit --no-interaction` : `No security vulnerability advisories found.` ; `symfony/mime` en 7.4.22. |
| D — paiements/scheduler | FAIT | `cd api && php artisan schedule:list` : retry toutes les 5 minutes, pénalités à 06:00 ; tests d’infrastructure paiements verts ; provider enregistré et routes centralisées. |
| G — sécurité applicative | PARTIEL | `composer run validate-backend` confirme PHPStan sans erreur et les tests existants ; couverture IDOR exhaustive, audit OWASP, uploads, rate limits, CORS/TLS et recette préproduction restent à compléter. |
| H — tests | PARTIEL | `composer run validate-backend` : 606 tests passés, 4 ignorés, 1 853 assertions ; les skips Meilisearch/Gemini sont conditionnels et aucun profil perf/charge p95 complet n’est livré. |
| I — base de données | PARTIEL | `cd api && php artisan migrate:status` confirme les migrations locales, dont la migration de rétention encore pending avant exécution ; `migrate:fresh --seed`, rollback/re-migrate et seeders de démonstration restent non prouvés. |
| J — validation | FAIT | `cd api && composer run validate-backend` exécute Pint, PHPStan, Pest et Composer Audit ; sortie verte. |
| K — documentation | PARTIEL | README API, audit, matrice, journal et vérification présents ; documentation API complète, collection importable et journal de modifications restent à produire. |
| L — recette | PARTIEL | Pack de recette existant ; les nouveaux domaines, les comptes de démonstration et les tentatives d’attaque exigées restent à intégrer. |

## Baux et résiliation — détail vérifié

| Exigence | Preuve | Statut |
|---|---|---|
| Bail PDF | `LeasePdfService`, vue PDF et `LeasePdfContentTest` | COMPLET |
| Mentions obligatoires du bail | loyer, charges, caution, durée, préavis, médiation, loi 77/016 et intermédiaire dans le test PDF | COMPLET |
| Préavis locataire | `tenant_notice_days`, test exact 30 jours | COMPLET |
| Préavis propriétaire | `landlord_notice_days`, test exact 90 jours | COMPLET |
| État des lieux de sortie | endpoint et service avec photos ; contrôle avant restitution | COMPLET |
| Restitution sous 7 jours | calcul et test avant/après délai ; restitution simulée par `EscrowService` | COMPLET en simulation |
| Déduction documentée | montant + motif obligatoire + photos | COMPLET |
| Médiation | état `disputed` et mention PDF ; aucun dossier de médiation complet avec médiateur, accès en lecture et journal dédié | PARTIEL |
| Blocage restitution en litige | `finalizeReturn()` ne vérifie pas actuellement un dossier de médiation ouvert | ABSENT |

## Rétention CNI

`immoafrica.cni_retention_months` vaut 60 mois par défaut dans
`api/config/immoafrica.php`. Cette durée est explicitement une **PROPOSITION À VALIDER
JURIDIQUEMENT** et peut être configurée par `CNI_RETENTION_MONTHS`.

La commande `cd api && php artisan users:purge-expired-cni` ne supprime que les fichiers
référencés par `cni_document_paths` d'un utilisateur vérifié dont la date de vérification
dépasse la durée configurée ; elle conserve le statut de vérification et les champs
comptables. La suppression des fichiers obsolètes et le remplacement de document sont donc
séparés de l'intégrité comptable. Une conservation juridique explicite pour un litige devra
être ajoutée avec le modèle de médiation avant l'activation d'une purge en production.

## Replanification après la phase F

1. G : compléter IDOR, fuites et sécurité de production.
2. H : profils Meilisearch/Gemini/performance et tests contractuels.
3. I : base jetable, rollback et seeders de démonstration.
4. J : intégrer routes, scheduler et migrations à une commande unique.
5. K : documentation API et collection importable.
6. L : recette manuelle complète avec les nouveaux domaines.

Les paiements réels, fournisseurs OCR/antivirus/SMS et validation juridique restent `BLOQUÉ EXTERNE`
conformément à la décision 0036.
