# Tri initial du projet backend

Date : 2026-11-03

## Résultat

Aucun déplacement n'a été effectué. Les recherches de références n'ont pas permis de confirmer un
fichier PHP, une migration, une route ou une décision entièrement orphelin qui puisse être déplacé
sans risque.

Les documents historiques qui mentionnent Laravel 11, Docker ou des versions précédentes sont
conservés afin de préserver l'historique. La documentation active doit les qualifier comme
historique et renvoyer vers la configuration actuelle Laravel 12/WAMP.

La quarantaine est suivie dans [`_quarantaine/INDEX.md`](../../../_quarantaine/INDEX.md).

## Contrôles effectués

- les migrations n'ont pas été déplacées ;
- les fichiers `.env.example` et `composer.lock` n'ont pas été déplacés ;
- les décisions d'architecture n'ont pas été supprimées ;
- `vendor/`, les caches et les fichiers temporaires restent hors du suivi Git ;
- les tests conditionnels Meilisearch/Gemini restent en place avec des messages explicites.
