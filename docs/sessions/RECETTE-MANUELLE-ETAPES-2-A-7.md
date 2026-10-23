# Recette de validation manuelle — Étapes 2 à 7

**Version :** 14 octobre 2026  
**But :** fournir une procédure contrôlée pour vérifier les parcours intégrés qui ne sont pas prouvés par les tests automatisés seuls.  
**Environnement :** staging ou environnement local de test exclusivement. Ne pas exécuter cette recette sur la production.

## 0. Règles de sécurité et préparation

### Interdictions pendant cette recette

- N'utiliser ni vraies CNI, ni documents personnels réels, ni vraies coordonnées de clients.
- Ne pas déclencher de paiement réel, de préautorisation Mobile Money, de remboursement ni de versement.
- Ne pas lancer `migrate:fresh`, `db:wipe`, une suppression de masse, ni une commande de purge.
- Ne pas copier de jeton, mot de passe, clé API ou numéro privé dans le rapport, les captures d'écran ou un dépôt Git.
- Arrêter la recette dès qu'une requête risque d'atteindre un fournisseur de paiement de production.

### Préparation

1. Choisir un environnement explicitement destiné aux essais. Vérifier le nom de l'environnement et de la base avant toute écriture.
2. Vérifier que l'API, MySQL, Redis, Meilisearch et le worker nécessaires aux scénarios répondent.
3. Confirmer que SMS et WhatsApp sont configurés en mode mock/test, et que les appels de paiement sont simulés ou désactivés.
4. Créer des comptes fictifs séparés : propriétaire A, demandeur B, demandeur C et administrateur de test. Utiliser des courriels réservés aux tests.
5. Créer une annonce fictive et identifiable, par exemple `RECETTE-20261014-<suffixe>`, dans une ville/quartier de test.
6. Préparer Postman ou l'interface existante. Vérifier les routes réellement enregistrées avec `php artisan route:list --path=api/v1` ; les routes de bail et paiement peuvent être réparties dans des fichiers dédiés.
7. Noter dans la fiche de résultat les versions de l'application, l'environnement, l'heure, les identifiants fictifs et les réponses HTTP — jamais les secrets ni les données personnelles.
8. Exécuter les tests automatisés avant la recette. Dernière exécution complète connue dans cette session : Pest **596 réussis, 4 ignorés, 0 échec, 1 818 assertions** ; les tests Gemini sont ignorés sans clé.

**Arrêt immédiat :** si l'environnement, la base, le mode de paiement ou le caractère fictif des données n'est pas certain, ne pas poursuivre.

## 1. Étape 2 — Annonce, médias, inspection, modération et boost simulé

### Parcours propriétaire

1. Authentifier le propriétaire de test.
2. Créer une annonce avec le endpoint actuellement enregistré `POST /api/v1/listings`, en s'appuyant sur le schéma de validation/API de l'application pour les champs requis.
3. Vérifier que l'annonce apparaît dans `GET /api/v1/listings/mine` avec un état brouillon/non publié. Tenter `GET /api/v1/listings/{id}` sans autorisation si l'annonce n'est pas publique : elle ne doit pas divulguer les détails privés du brouillon.
4. Ajouter deux images fictives avec `POST /api/v1/listings/{id}/photos`. Vérifier le nombre, les URLs/états média et l'absence de fichiers d'un autre compte.
5. Ajouter un repère descriptif précis, par exemple « face à la pharmacie du quartier », et vérifier qu'il est conservé dans la fiche. Ne pas saisir de vraie adresse privée.
6. Soumettre l'annonce avec `POST /api/v1/listings/{id}/submit`. Vérifier le nouvel état de modération et que l'annonce ne figure pas dans la recherche publique avant approbation.
7. Si le rôle et le flux de test permettent une inspection, utiliser `POST /api/v1/listings/{id}/inspection` avec des données fictives et autorisées. Vérifier le score, les catégories, la date et les points de vigilance. Ne pas assimiler le score à une certification de titre foncier.

### Parcours modérateur

8. Avec un jeton administrateur de test, ouvrir la file via l'interface ou `GET /api/v1/admin/moderation/listings`.
9. Contrôler le détail, les photos, le repère, les signaux de risque et l'affichage SLA.
10. Tester les trois décisions sur trois annonces fictives distinctes :
    - approbation via `POST /api/v1/admin/moderation/listings/{id}/approve` ;
    - demande de correction via `POST /api/v1/admin/moderation/listings/{id}/request-correction` avec un message clair ;
    - rejet via `POST /api/v1/admin/moderation/listings/{id}/reject` avec un motif.
11. Après chaque décision, vérifier l'état en base/API, le journal d'administration lorsqu'il est prévu, la sortie de l'annonce de la file et sa visibilité publique attendue.
12. Refaire une requête de modération sans authentification et avec un compte non-admin : vérifier respectivement refus d'accès (401/403 selon le middleware) ; aucun changement ne doit être appliqué.

### Boost

13. Sur une annonce publiée dont le compte propriétaire est autorisé, tester le flux boost uniquement jusqu'à la création d'ordre simulé via `POST /api/v1/listings/{id}/boost`.
14. Vérifier le statut de l'ordre avec `GET /api/v1/boost-orders/{id}`, les montants affichés et l'échéance d'activation/expiration définie par le système.
15. **Ne pas confirmer ou payer l'ordre avec un fournisseur réel.** Si l'interface dirige vers un moyen de paiement non simulé, arrêter et marquer l'étape bloquée à cet endroit.

**Réussite Étape 2 :** parcours création → médias → soumission → décision admin prouvé, états/publication cohérents, accès admin interdit aux autres rôles, boost testé sans transaction réelle.

## 2. Étape 3 — Recherche, Meilisearch et alertes

1. Vérifier Meilisearch : `GET /health` doit répondre correctement. Vérifier que la configuration de l'API pointe vers le service de test et non un index partagé/production.
2. Après approbation de l'annonce de recette, attendre son indexation et chercher par titre, quartier et classe d'usage via `GET /api/v1/search`.
3. Vérifier que l'annonce publiée est présente, qu'une annonce en attente/rejetée est absente, et que la classe d'usage ne mélange pas les résultats.
4. Tester un filtre ville/quartier, un prix min/max, un tri disponible et, si renseignés, équipements et rayon géographique.
5. Sur un compte demandeur, créer une alerte via `POST /api/v1/saved-searches` pour un critère qui ne correspond pas encore à l'annonce.
6. Créer ou publier ensuite une annonce fictive qui correspond. Vérifier qu'une seule notification est produite après exécution du mécanisme planifié et qu'elle contient un lien utile.
7. Relancer le contrôle de l'alerte : la même annonce ne doit pas déclencher de doublon. Vérifier aussi l'absence de notification si aucun résultat ne correspond.
8. Confirmer le planificateur avec `php artisan schedule:list`. Ne pas lancer `schedule:run` en bloc dans un environnement partagé : il peut exécuter d'autres tâches. Si une exécution immédiate est nécessaire, identifier et exécuter uniquement la commande de contrôle des alertes, après confirmation que ses effets sont confinés à des comptes de test.
9. Pour le benchmark, séparer cette recette fonctionnelle du test de charge. La mesure ponctuelle connue de 74,8 ms sur 3 000 annonces ne vaut pas mesure p95. Définir le volume cible, le matériel, la concurrence, la durée et la percentîle à consigner avant de conclure sur les performances.

**Réussite Étape 3 :** index correct, filtres cohérents, alertes uniques et déclenchées dans le délai prévu. Reporter la clôture performance tant qu'un p95 reproductible n'est pas mesuré.

## 3. Étape 4 — Messagerie, bot et notifications

### Messagerie

1. Ouvrir deux sessions distinctes : propriétaire A et demandeur B.
2. Depuis B, créer une conversation avec A au moyen de `POST /api/v1/conversations` et du champ attendu `recipient_id`.
3. Vérifier que la lecture est autorisée aux participants et refusée à un troisième compte.
4. Envoyer un message via `POST /api/v1/conversations/{id}/messages`; vérifier sa persistance, son auteur et sa lecture par l'autre participant.
5. Connecter les deux clients simultanément au canal privé Reverb configuré pour la conversation. Envoyer un nouveau message depuis A et vérifier que B le reçoit sans recharger la page ; refaire dans le sens inverse.
6. Vérifier déconnexion/reconnexion et que le canal privé n'est pas accessible à un compte tiers. Conserver une capture expurgée ou un horodatage de réception comme preuve.

### Bot et notifications

7. Sans clé d'IA, vérifier seulement le comportement de repli vers une personne et l'absence d'exception fatale. Ne pas présenter ce test comme validation de la qualité de réponse IA.
8. Si une clé Gemini/Claude de test est disponible, la configurer localement dans le gestionnaire de secrets de l'environnement, jamais dans un chat ou un commit. Poser des questions fictives sur prix, disponibilité et localisation, puis une question hors périmètre ; vérifier réponse, escalade et absence de données inventées. Retirer la clé après le test si elle était temporaire.
9. Vérifier que SMS/WhatsApp restent mockés : message initial, nouveau message et escalade humaine. Vérifier destinataire de test, langue, contenu et doublon éventuel.
10. Pour valider le push, enregistrer un appareil de test avec un device token via `POST /api/v1/users/me/device-tokens`, déclencher une notification de recette et vérifier la réception sur l'appareil. Ne pas coller le token dans la preuve ; supprimer son enregistrement à la fin.
11. Vérifier qu'un numéro de téléphone n'est pas exposé à un participant avant que les règles métier l'autorisent.

**Réussite Étape 4 :** les messages sont reçus en temps réel par les deux participants, les droits privés tiennent, chaque canal simulé est tracé et le push est réellement reçu sur un appareil de test. À défaut d'accès IA, garder la validation IA réelle explicitement en attente.

## 4. Étape 5 — Candidature, bail et échéancier

### Préparation du scénario

1. Utiliser une annonce de location publiée, un compte propriétaire A et deux demandeurs fictifs B/C.
2. Vérifier les endpoints exposés avec `php artisan route:list --path=api/v1` et la documentation des lots Applications/Leases. Ne pas inventer un endpoint de création de bail : la décision de candidature peut être le point qui génère ou rend accessible le bail.
3. Si l'API ne fournit pas de parcours de création de bail testable, noter ce blocage avant d'aller plus loin ; ne pas insérer directement des lignes en base pour simuler une validation métier.

### Parcours

4. B crée et soumet une candidature à l'annonce. Vérifier que le brouillon n'est pas traité comme soumis.
5. B lit sa candidature ; vérifier les champs visibles et que les documents bruts/confidentiels ne sont pas exposés au propriétaire dans la ressource.
6. A consulte les candidatures de son annonce et accepte B via l'action de décision disponible. Vérifier qu'une candidature non liée à cette annonce ou un compte étranger ne peut pas être décidée.
7. Vérifier la création/l'accès au bail résultant et contrôler parties, annonce, dates, montants, périodicité et frais contre les règles approuvées.
8. Générer et ouvrir le PDF du bail ; contrôler qu'il correspond aux valeurs du système et qu'il ne comporte pas de données d'un autre utilisateur.
9. Vérifier la génération de l'échéancier : dates, montants et totaux. Tester aussi le cas d'échéance invalide/refusée via les tests automatisés, sans déclencher un paiement réel.
10. Vérifier l'accès aux rappels/commandes de loyer et aux règles de retard dans un environnement isolé. Ne pas envoyer de notification à un vrai numéro.
11. Si la résiliation fait partie du lot validé, tester le dépôt d'un préavis fictif, l'inspection de sortie, le remboursement simulé et le chemin de litige. Ne pas déplacer de fonds.

**Réussite Étape 5 :** candidature autorisée, acceptation cohérente, bail/PDF/échéancier exacts, droits d'accès vérifiés et aucun paiement réel. Toute absence de route/UI pour achever le flux doit être enregistrée comme manque fonctionnel, pas contournée en base.

## 5. Étape 6 — Paiements et séquestre : gate de sécurité

**Statut de départ : bloqué / suspendu. Cette section n'autorise pas un paiement réel.**

### Ce qui peut être testé sans fonds

1. Sur environnement local/test seulement, vérifier le schéma avec `php artisan payments:check-schema`.
2. Exécuter les tests locaux/unitaires/feature des règles, signatures et webhooks simulés.
3. Vérifier une signature de webhook invalide : le système doit refuser sans changer l'état de paiement/lease.
4. Vérifier une notification de paiement dupliquée : le traitement ne doit pas créer de double crédit, de double reçu ni de transition répétée.
5. Vérifier que les montants reçus sont contre-vérifiés par l'intégration, pas crus uniquement depuis le corps du webhook.
6. Vérifier que les erreurs de fournisseur laissent un état explicite et réessayable, sans présenter le paiement comme réussi.

### Conditions obligatoires avant tout test sandbox fournisseur

- décision écrite autorisant sandbox, rôles, montants fictifs et critères de rapprochement ;
- compte et clés sandbox dédiés, jamais compte marchand réel ;
- URL HTTPS publique de test avec secret de webhook sandbox ;
- confirmation écrite que le endpoint n'est pas partagé avec la production ;
- scénarios idempotence, montant incorrect, devise incorrecte, signature invalide, timeout, callback dupliqué et remboursement définis ;
- procédure de coupure/rollback et personne responsable présentes.

**Si une condition manque : ne pas appeler CinetPay ou un autre fournisseur.** L'étape reste bloquée. Même un passage sandbox ne valide pas à lui seul la réalité juridique et opérationnelle d'un séquestre bancaire.

## 6. Étape 7 — Réservation courte durée

**Précondition :** utiliser uniquement les préautorisations simulées déjà prévues. Étape 6 non close ne doit pas être contournée.

1. Créer une annonce fictive disponible avec propriétaire A ; confirmer la route de disponibilité publique `GET /api/v1/listings/{id}/availability`.
2. Depuis B, lire la disponibilité, puis créer une réservation via `POST /api/v1/bookings` avec le parcours/payload défini par l'API.
3. Vérifier le prix total, la durée, la devise FCFA et les frais séparés côté demandeur/propriétaire. Comparer au calcul attendu, ne pas faire de transfert.
4. Vérifier que la réservation apparaît aux parties autorisées et n'est pas visible par C.
5. Avec A, répondre favorablement via `PUT /api/v1/bookings/{id}/respond`. Vérifier état accepté et dates.
6. Refaire avec une autre réservation fictive et refuser ; vérifier que le refus libère les dates et ne déclenche pas d'encaissement.
7. Tester l'expiration et l'annulation avec des réservations dédiées ; vérifier que la disponibilité est rétablie, sans altérer la réservation acceptée du scénario principal.
8. Simuler le refus ou l'échec de la préautorisation ; vérifier un état `payment_failed` cohérent, sans état de succès ni paiement encaissé.
9. Vérifier le QR code via `GET /api/v1/bookings/{id}/qr-code` et `POST /api/v1/bookings/verify-qr` : valide une fois selon la règle, QR inconnu ou expiré refusé, QR d'une autre réservation refusé.
10. Tenter les opérations depuis un compte tiers : consulter, répondre, annuler ou noter la réservation ; elles doivent être refusées selon la règle d'accès.
11. Après le séjour simulé, vérifier la clôture, puis soumettre les avis autorisés via `POST /api/v1/bookings/{id}/reviews`. Vérifier qu'un utilisateur ne peut pas noter avant le séjour ou deux fois si la règle l'interdit.
12. Vérifier le planificateur (`php artisan schedule:list`) pour expiration, complétion et rappels. Ne pas lancer l'ensemble du scheduler dans un environnement partagé.

**Réussite Étape 7 :** disponibilité, transitions, prix, autorisations, QR et avis sont cohérents en simulation ; aucune transaction ni préautorisation réelle ne doit partir.

## 7. Clôture et preuves à conserver

Pour chaque scénario, consigner :

| Champ | Valeur à renseigner |
|---|---|
| Étape / scénario | |
| Date, heure et environnement | |
| Version/commit testé | |
| Comptes fictifs (rôle + identifiant non sensible) | |
| Résultat attendu | |
| Résultat observé / code HTTP | |
| Réussi / échoué / bloqué / non exécuté | |
| Défaut ou lien de suivi | |
| Preuve expurgée (capture/log sans token ni donnée personnelle) | |
| Nom du testeur | |

Ne cocher « réussi » que si le résultat attendu a été observé et sa preuve conservée. Un endpoint présent, un test unitaire vert ou une commande planifiée ne remplace pas la recette utilisateur correspondante.

### Verdict provisoire sur les étapes 2–7

- **Étape 2 :** partielle jusqu'à la recette admin de bout en bout et boost strictement simulé.
- **Étape 3 :** fonctionnelle ; clôture performance en attente d'un p95 reproductible.
- **Étape 4 :** partielle jusqu'à WebSocket et push réel ; IA réelle uniquement si une clé sandbox est disponible.
- **Étape 5 :** partielle jusqu'au parcours candidature → bail → PDF → échéancier côté rôles.
- **Étape 6 :** bloquée tant que les arbitrages et prérequis sandbox/séquestre ne sont pas levés.
- **Étape 7 :** cœur fonctionnel à recetter en simulation ; ne pas présenter comme paiement opérationnel.
