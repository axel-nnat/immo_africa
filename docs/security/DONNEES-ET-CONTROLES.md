# Données personnelles et contrôles observés

État du dépôt au 7 octobre 2026. Revue statique des sources et configurations
versionnées ; ce document ne vaut ni audit d'infrastructure ni preuve de
configuration d'un environnement déployé.

| Domaine | Contrôle observé | Limite ou preuve encore requise |
|---|---|---|
| Numéro CNI | `User.cni_number` est masqué dans les ressources implicites et casté `encrypted` par Laravel ; l'APP_KEY est nécessaire au déchiffrement. | Vérifier la gestion, la sauvegarde et la rotation de l'APP_KEY en production. |
| Images CNI | `DocumentController` les écrit sur le disque `local`, dont la racine configurée est `storage/app/private`; l'accès passe par les contrôleurs et non par le lien public standard. | Le contenu des fichiers n'est pas chiffré par l'application. Contrôler les permissions OS, sauvegardes, volumes et accès opérateur. |
| Conservation CNI | Les chemins sont conservés dans `users.cni_document_paths`. | Aucun délai ni processus de suppression après vérification/rejet n'a été trouvé. Une nouvelle soumission peut laisser d'anciens fichiers orphelins. Définir et implémenter la rétention avant d'utiliser des CNI réelles. |
| Analyse de fichiers | Le contrôleur appelle `AntivirusScannerContract` avant l'OCR. | L'implémentation actuellement liée est simulée ; ne pas accepter de vrais documents avant intégration et test d'un scanner de production. L'OCR est également simulé. |
| API et autorisations | Les routes privées utilisent Sanctum ; les opérations sensibles d'administration vérifient `access-admin`; des limites explicites existent notamment pour OTP, messagerie, réservations et écritures de modération. | Confirmer les limites de requêtes effectives pour l'upload CNI, les lectures et les routes publiques dans la configuration déployée. |
| Journal d'administration | Les décisions CNI et de modération écrivent dans `admin_logs` avec l'administrateur, l'action, le sujet et l'horodatage. | Contrôler rétention, accès, sauvegarde et alertes sur ces journaux. |
| Débogage | `config/app.php` lit `APP_DEBUG`, avec valeur par défaut `false`. | `.env.example` active le débogage pour le développement ; imposer et vérifier `APP_DEBUG=false` sur tout environnement exposé. Aucune configuration de production n'est versionnée. |
| Cache hors-ligne | Le cache du navigateur utilise une liste blanche et retire les clés relatives aux coordonnées, jetons, CNI, modération et risques. Les réponses admin et API ne sont pas précachées par Workbox. | Vérifier ce comportement dans un navigateur réel et décider de la politique de purge des données publiques sur les appareils partagés. |

## Portes avant données réelles

1. Remplacer les implémentations OCR et antivirus simulées et tester le refus,
   l'échec et la suppression des fichiers temporaires.
2. Définir une durée de conservation documentée pour les CNI ; purger les
   documents et références obsolètes de façon fiable, y compris après rejet,
   remplacement de documents et suppression de compte.
3. Vérifier les permissions réelles des répertoires, les sauvegardes, TLS,
   APP_KEY, `APP_DEBUG=false`, les limites de requêtes et les journaux sur un
   environnement de préproduction.
4. Ne pas activer de paiement réel avant la levée des conditions de la
   décision [0036](../decisions/0036-suspension-etape6-dependances-externes.md).
