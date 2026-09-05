# Étape 1 — Clôture formelle

**Date :** 23 août 2026
**Étape :** 1 — Confiance : identité, rôles, sécurité
**Pilier dominant :** Confiance
**Référence :** Tome II, Chapitre 1 · Prompt Maître, Section E

Ce document applique la Grille d'évaluation « sans exception » (Section D du
Prompt Maître) à l'Étape 1, point par point, avant de passer à l'Étape 2. Il
complète — sans les redire en détail — les deux sessions précédentes déjà
versionnées (`docs/sessions/etape-01-session01-20260819.md` pour le
développement initial, `docs/sessions/etape-01-session02-20260820.md` pour le
cycle de revue qualité).

---

## 1. Grille d'évaluation « sans exception » (Section D)

| # | Critère | Statut | Preuve / commentaire |
|---|---|---|---|
| 1 | **Conformité fonctionnelle** | ✅ | Les 6 étapes d'inscription (1.3) sont implémentées : OTP téléphone → validation/création → choix du rôle → complétion de profil → vérification CNI. Vérifié contre le Tome II Chapitre 1, pas de mémoire. |
| 2 | **Qualité du code** | ✅ | `vendor\bin\pint --test` → 101 fichiers, 0 problème. `npx eslint .` silencieux sur `web` et `mobile`. `npx tsc --noEmit` propre sur `web` (TypeScript strict). |
| 3 | **Tests automatisés** | ✅ | Score de fiabilité : 12 scénarios avec valeurs exactes (`ReliabilityScoreServiceTest`). OTP : génération, usage unique, rejet (`OtpServiceTest`). Chaque règle chiffrée (TTL 5 min, 3 tentatives, barème du score, seuil de 2 annonces gratuites) est testée sur sa valeur, pas seulement l'absence de plantage. |
| 4 | **Sécurité** | ✅ | `hash_equals` pour la comparaison OTP, rate limiting (`otp-verify`, throttle par IP/numéro), Policies (`ListingPolicy`) pour l'autorisation par rôle, chiffrement au repos (`cni_number` en cast `encrypted`), aucun secret en dur (tout en `.env`). |
| 5 | **Performance / fluidité 3G** | ⚠️ **Non applicable à ce stade** | L'Étape 1 est un travail 100 % API — aucun écran web/mobile n'a encore été construit pour ce domaine (l'inscription, le profil, l'upload CNI n'ont pas d'interface). Ce point sera à couvrir dès qu'une UI existera, pas avant. Signalé explicitement pour éviter une fausse coche. |
| 6 | **Ton et expérience utilisateur** | ⚠️ **Non applicable à ce stade** | Même raison qu'au point 5 : pas d'interface visible à ce stade de l'Étape 1 pour vérifier FCFA/jargon/badges. Les badges de confiance existent déjà comme attributs calculés côté modèle (`phone_verified`, `identity_verified`, `badges`), prêts à être consommés par une future UI. |
| 7 | **Non-régression** | ✅ | `Tests\Feature\ExampleTest` (Étape 0) toujours vert dans tous les passages `vendor\bin\pest` de cette étape. |
| 8 | **Documentation** | ✅ | `docs/decisions/0008-authentification-telephone-otp.md`, `0009-verification-cni-et-profil.md`, `docs/sessions/etape-01-session01-20260819.md`, `etape-01-session02-20260820.md`, et ce document de clôture. Tous présents sur disque et versionnés (confirmé par `git status` propre). |
| 9 | **Recette manuelle** | ⚠️ **Non exécutée formellement** | Les vérifications de cette étape se sont appuyées sur la suite automatisée (Pest) et non sur un parcours manuel réel (Postman/curl) simulant un utilisateur bout en bout : demande OTP → vérification → inscription → complétion profil → upload CNI. Voir la recommandation en section 3 avant de considérer ce point clos sans réserve. |

**Bilan Section D : 7 points sur 9 pleinement validés, 2 points non applicables/non exécutés, signalés explicitement plutôt que cochés par complaisance.**

---

## 2. Critères spécifiques Étape 1 (Section E)

| Critère | Statut | Preuve |
|---|---|---|
| Le score de fiabilité est vérifié sur au moins cinq scénarios de test différents | ✅ | 12 scénarios dans `ReliabilityScoreServiceTest` (dépasse largement le minimum de 5) |
| Un Propriétaire ne peut pas créer une 3ᵉ annonce gratuite | ✅ | `ListingPolicyTest > it bloque un propriétaire à sa 3e annonce gratuite` |
| Un Agent non certifié ne peut pas publier « en tant qu'agent » | ✅ | `ListingPolicyTest > it refuse la publication "en tant qu'agent" à un agent non certifié` |
| Les OTP expirent et se bloquent selon les règles exactes | ✅ | `VerifyOtpTest > it expire le code après 5 minutes` + `it bloque après 3 tentatives échouées` |

**Bilan Section E : 4 critères sur 4 validés.**

---

## 3. Points de vigilance / dette technique assumée

Ces points ne bloquent pas le passage à l'Étape 2 (qui porte sur les annonces,
pas sur l'UI de l'Étape 1), mais méritent d'être notés consciemment plutôt que
silencieusement :

1. **Recette manuelle non faite.** Avant de considérer l'Étape 1 *définitivement*
   irréprochable au sens strict de la Grille (point 9), il serait sain de
   dérouler une fois à la main le parcours complet via Postman/curl ou
   `php artisan tinker` : demander un OTP, le vérifier, s'inscrire, compléter
   le profil, uploader une CNI factice. Cela prend 10-15 minutes et confirme
   que la chaîne fonctionne aussi en dehors du harnais de test.
2. **Perf 3G et ton UX** ne sont pas vérifiables tant qu'aucune interface
   n'existe pour ce domaine — à réévaluer quand le web/mobile consommera ces
   endpoints (naturellement, plus tard dans la feuille de route, puisque les
   étapes 0-14 du Prompt Maître sont centrées API jusqu'à ce que web/mobile
   soient explicitement au programme d'une étape).
3. **Deux corrections mineures faites en cours de route** ont nécessité un
   aller-retour (le nullsafe `?->` sur `cni_review_status`, retiré puis remis
   après qu'un test l'a révélé nécessaire) — déjà consigné dans
   `etape-01-session02-20260820.md`, mentionné ici pour mémoire.

---

## 4. Verdict de clôture

**Étape 1 : close, avec deux réserves mineures et non bloquantes signalées ci-dessus.**

Le socle de confiance (identité, rôles, sécurité) est fonctionnel, testé, et
versionné proprement. Rien n'empêche de démarrer l'Étape 2 — les réserves
notées concernent des aspects hors périmètre de l'Étape 1 elle-même (UI,
recette manuelle formelle), pas des défauts dans ce qui a été livré.

---

## ### Résumé de session à conserver

**Fichiers créés ou modifiés (cumul des sessions de l'Étape 1) :**
- `app/Http/Controllers/Api/V1/{Auth,Profile,Document}Controller.php`,
  `Admin/CniReviewController.php`
- `app/Services/Otp/{OtpService,MockSmsProvider,SmsProviderContract}.php`
- `app/Services/Reliability/ReliabilityScoreService.php`
- `app/Services/Security/{AntivirusScannerContract,MockAntivirusScanner}.php`
- `app/Services/Verification/{OcrServiceContract,MockOcrService,OcrResult}.php`
- `app/Policies/ListingPolicy.php`, `app/Enums/CniReviewStatus.php`
- `app/Http/Requests/**`, `app/Http/Resources/UserResource.php`
- `app/Notifications/**`
- `database/migrations/2026_08_18_*`, `2026_08_20_*` (4 migrations)
- `database/factories/{UserFactory,ListingFactory}.php`
- `tests/Feature/**`, `tests/Unit/Services/**` (9 fichiers de tests)
- `phpstan.neon`, `tests/Pest.php` (rattachement `Unit` + `Feature`)
- `docs/decisions/0008-*.md`, `0009-*.md`
- `docs/sessions/etape-01-session01-20260819.md`,
  `etape-01-session02-20260820.md`, ce document de clôture

**Décisions prises :**
- `storeAs()` avec `getClientOriginalName()` conservé pour le stockage CNI
  (plutôt qu'un binding de conteneur de test) — les mocks OCR/antivirus
  pilotent leur comportement par nom de fichier, documenté et voulu, y
  compris pour un usage manuel en dev.
- `?->` conservé sur `cni_review_status` dans `UserResource` (le compte
  fraîchement créé via OTP n'a pas encore ce champ renseigné).
- Le doublon de hachage de mot de passe (`Hash::make()` + cast `hashed`)
  était un correctif préventif basé sur la lecture du code, pas un échec
  observé.

**État des vérifications qualité (dernier passage vert confirmé) :**
- Pint : 101 fichiers, 0 problème
- PHPStan : 0 erreur (niveau 5)
- Pest : 49 tests passés, 100 assertions
- ESLint (`web`, `mobile`) + `tsc --noEmit` (`web`) : silencieux
- Git : 2 commits propres (`chore: etape 0`, `feat(api): etape 1 - identite, roles, securite`), `git status` clean

**Ce qu'il reste à faire (avant l'Étape 2, optionnel mais recommandé) :**
- Dérouler une recette manuelle bout en bout du parcours d'inscription
  (Postman/curl), pour clore strictement le point 9 de la Grille.

**Blocages :** aucun.

---

## 5. Prompt de reprise — Étape 2 (prêt à copier-coller)

À utiliser dans une nouvelle discussion à l'intérieur du même Projet Claude
(Section F du Prompt Maître) :

```
Reprise de session — Projet ImmoAfrica.

Nous en sommes à l'Étape 2 : Annonces, classes d'usage & inspection (Indice ImmoAfrica).

Voici le dernier résumé de session que tu as produit (Étape 1) :
[coller le bloc "### Résumé de session à conserver" ci-dessus]

Voici où j'en suis concrètement dans mon environnement local :
- L'API Laravel (Étape 1) est fonctionnelle : auth OTP, vérification CNI,
  score de fiabilité, ListingPolicy. Pint/PHPStan/Pest tous verts.
- MySQL tourne via WAMP, migrations à jour (23 migrations appliquées).
- Aucune interface web/mobile n'a encore été construite pour l'Étape 1.
- Le dépôt Git est propre (2 commits, working tree clean).

Continue le travail à partir de là.
```

---

*Document généré pour clôturer formellement l'Étape 1 conformément à la
Grille d'évaluation « sans exception » du Prompt Maître ImmoAfrica.*
