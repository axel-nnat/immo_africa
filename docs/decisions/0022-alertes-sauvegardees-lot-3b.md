# 0022 — Choix techniques du Lot 3B (alertes sauvegardées)

**Date :** 2 septembre 2026  
**Étape :** 3, Lot 3B (Recherche, carte & alertes)  
**Statut :** Actée

## Contexte

Le Tome III (1.3) fixe le contrat produit : jusqu'à 5 alertes par utilisateur, comparaison quotidienne des nouvelles annonces aux critères enregistrés, notification SMS + push. Le DOCX nomme explicitement le job `CheckSavedSearches`. Cette décision documente les choix d'implémentation qui vont au-delà de cette lettre.

## 1. Canal push : stub, pas d'architecture multi-canaux anticipée

Le DOCX confie explicitement l'abstraction commune `NotificationChannel` (SMS/push/WhatsApp) à l'Étape 4. Construire cette interface maintenant reviendrait à anticiper un travail déjà planifié ailleurs. Ce lot envoie un SMS réel (réutilise le canal `SmsChannel` de l'Étape 1) et journalise un stub push (`Log::info(...)` dans `SavedSearchMatchingService::check()`, commenté `// TODO Étape 4`) sans créer de fausse classe `PushChannel`.

## 2. `User::routeNotificationForSms()` — patch nécessaire

`$user->notify(new SavedSearchAlertNotification(...))` exige que `Notifiable::routeNotificationFor('sms', ...)` sache résoudre un numéro de téléphone sur le modèle `User`. L'OTP route explicitement via `Notification::route('sms', $phone)` parce que le compte peut ne pas encore exister. Ici, l'utilisateur existe déjà : `routeNotificationForSms()` permet donc l'envoi direct par notification.

## 3. `usage_class` obligatoire sur une alerte

`usage_class` reste optionnel sur `/search` pour permettre l'exploration, mais il est obligatoire pour une alerte sauvegardée : la classe conditionne les critères suivis dans le temps.

## 4. Date de départ des alertes

`SavedSearchMatchingService::check()` compare contre `last_checked_at` si l'alerte a déjà été vérifiée, sinon contre `created_at`. La première vérification ne notifie donc pas les annonces publiées avant la création de l'alerte. `last_checked_at` avance à chaque vérification, avec ou sans correspondance.

## 5. Filtre des nouvelles annonces

Le filtre porte sur `published_at_ts`, et non `created_at`, afin de détecter ce qui vient d'apparaître publiquement après modération.

## 6. Quota de cinq alertes actives

Le quota porte sur les alertes actives. Mettre une alerte en pause libère un emplacement sans supprimer ses critères.

## 7. Mise à jour partielle

`PUT` accepte une mise à jour partielle : le nom, l'état actif et les critères fournis peuvent être modifiés séparément. Les critères fournis sont fusionnés avec les critères existants.

## 8. Réutilisation du service de recherche

`matchesSince()` est ajouté à `ListingSearchService` pour réutiliser la construction des filtres et le callback `rawSearch()` compatible avec Scout 11 et Meilisearch. Le critère interne `published_since_ts` n'est jamais exposé par la requête HTTP publique.

## 9. Commande et job

`CheckSavedSearches` est la commande appelée quotidiennement par le planificateur. Elle met en file un `ProcessSavedSearchCheck` par alerte active afin qu'une erreur sur une alerte ne bloque pas les autres.

## 10. Planification

Le projet utilise le squelette Laravel moderne avec `routes/console.php`. La commande est donc enregistrée avec `Schedule::command(CheckSavedSearches::class)->daily()` dans ce fichier, en complément du job d'expiration déjà planifié.

## Réserves

Le SMS ne contient pas encore de lien vers une page de détail frontend, car cette page relève du lot suivant. Le canal push reste journalisé jusqu'à la mise en place de l'abstraction multi-canaux de l'Étape 4.
