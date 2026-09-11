# Étape 3 — Lot 3B : Alertes sauvegardées — Résumé d'intégration

**Date :** 2 septembre 2026  
**Statut :** intégré et validé localement

## Composants intégrés

Le projet contient les composants du Lot 3B suivants :

- `app/Models/SavedSearch.php`
- `app/Http/Requests/Concerns/HasListingCriteriaRules.php`
- `app/Http/Requests/SavedSearches/StoreSavedSearchRequest.php`
- `app/Http/Requests/SavedSearches/UpdateSavedSearchRequest.php`
- `app/Http/Resources/SavedSearchResource.php`
- `app/Http/Controllers/Api/V1/SavedSearchController.php`
- `app/Policies/SavedSearchPolicy.php`
- `app/Services/Search/SavedSearchMatchingService.php`
- `app/Notifications/SavedSearchAlertNotification.php`
- `app/Jobs/ProcessSavedSearchCheck.php`
- `app/Console/Commands/CheckSavedSearches.php`
- `tests/Feature/SavedSearches/SavedSearchCrudTest.php`
- `tests/Feature/SavedSearches/CheckSavedSearchesTest.php`

Les routes CRUD sont protégées par `auth:sanctum`. La commande est planifiée quotidiennement dans `routes/console.php`.

## Compatibilité Search / Scout

`ListingSearchService` conserve le callback `rawSearch()` ajouté pour Scout 11 et Meilisearch. Les requêtes d'alerte réutilisent ce service via `matchesSince()` et filtrent les annonces sur `published_at_ts`.

Les tests isolent l'index Meilisearch avec `flushSearchIndexAndWait()` et prennent en charge `totalHits` comme `estimatedTotalHits`.

## Vérifications recommandées

Depuis `api/` :

```powershell
php artisan schedule:list
vendor\bin\pest tests\Feature\SavedSearches
vendor\bin\pest --filter=Search
```

Meilisearch doit être disponible et le worker de queue doit être lancé pour exécuter réellement les jobs asynchrones.
