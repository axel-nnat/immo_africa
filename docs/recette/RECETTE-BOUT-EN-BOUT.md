# Recette backend bout en bout

Cette recette est destinée à la validation manuelle après les tests automatisés. Les paiements,
SMS, OCR et antivirus doivent rester en mode simulé tant que la décision 0036 n'est pas levée.

## Préparation

- démarrer WAMP/MySQL et Redis ;
- configurer `.env` avec `APP_ENV=local` et `APP_DEBUG=true` uniquement en local ;
- lancer `php artisan migrate:fresh --seed` sur une base de recette dédiée ;
- lancer `php artisan serve` et un worker de queue ;
- vérifier `php artisan route:list --path=api/v1` et `php artisan schedule:list`.

## Parcours

| Parcours | Résultat attendu | Couverture automatique |
|---|---|---|
| OTP et profil | code valide, expiration et limite de tentatives correctes | `RequestOtpTest`, `VerifyOtpTest` |
| Publication et modération | annonce non publiée avant décision admin | `ListingModerationTest` |
| Photos et inspection | médias traités en file, inspection enregistrée | `ListingPhotoUploadTest`, `ListingInspectionTest` |
| Recherche | seuls les biens publiés et de la bonne classe apparaissent | tests recherche, Meilisearch requis |
| Messagerie | accès limité aux participants, numéro masqué | suites Chat |
| Candidature et bail | transitions autorisées, documents protégés | suites Applications/Leases |
| Paiement simulé | signature, idempotence et états cohérents | suites Payments |
| Courte durée | préautorisation, QR serveur, réponse ou expiration | suites Bookings |
| Accès d'autrui | utilisateur A reçoit 403 ou 404 pour les ressources de B | tests de policies et contrôleurs |

## Vérifications manuelles encore requises

- recette avec un compte administrateur réel ;
- recette HTTPS sur téléphone ;
- purge et suppression des données personnelles ;
- contrôle des logs sans secret ni document CNI ;
- recette Meilisearch réel ;
- recette CinetPay sandbox lorsque le compte sera disponible.

## Verdict provisoire

Backend prêt pour une bêta sans paiement réel : **à confirmer après recette manuelle**.  
Backend prêt pour des paiements réels : **non**, décision 0036 et dépendances externes non levées.
