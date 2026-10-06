# Décision 0025 — Liaison booking ↔ conversation pour le démasquage du téléphone

**Statut :** Confirmée (Étape 4, Lot 4A)

## Contexte

La règle métier (Tome II 3.3) : les numéros de téléphone restent masqués
tant qu'aucune réservation n'est confirmée. Mais la vraie machine à états
de `bookings`/`applications` (états nommés, transitions validées) n'arrive
qu'à l'Étape 7 — `bookings.status` est aujourd'hui une chaîne libre par
défaut `requested` (voir commentaire de la migration d'origine, Décision
0002 point 6).

Il fallait donc une façon de (a) savoir *quelle* conversation démasquer
quand un booking est confirmé, et (b) ne pas bloquer ce comportement
jusqu'à ce que l'Étape 7 soit livrée.

## Décision

**Appariement par `listing_id` + participant, pas de clé étrangère
directe.** `BookingObserver::updated()` réagit à tout changement de
`status` vers `Booking::STATUS_CONFIRMED` et appelle
`PhoneVisibilityService::revealForListingAndSeeker($booking->listing_id,
$booking->seeker_id)`, qui révèle toute conversation portant sur cette
annonce où ce demandeur est participant.

Pas de colonne `booking_id` ajoutée à `conversations` : la correspondance
listing + demandeur suffit et évite une dépendance de schéma supplémentaire
avant que la vraie relation bail/réservation ↔ conversation ne soit
clarifiée aux Étapes 5/7.

**Observer de modèle plutôt qu'attente de la machine à états.**
`BookingObserver` ne dépend d'aucune transition validée — il réagit au
fait brut que `status` a changé vers `"confirmed"`, quel que soit le
mécanisme qui l'amène (mise à jour manuelle aujourd'hui via tinker/admin,
transition de la vraie machine à états demain). Aucune modification ne
sera nécessaire ici quand l'Étape 7 sera livrée.

## Conséquences

- `app/Models/Booking.php` créé au Lot 4A avec un contenu minimal
  (fillable, casts, relations, `STATUS_CONFIRMED`) — l'Étape 7 l'enrichira
  avec la vraie machine à états. À fusionner, pas à écraser, si ce fichier
  a évolué entretemps.
- `BookingFactory` créée pour les besoins de test de ce lot — l'Étape 7
  l'enrichira probablement avec des states par statut.
- Si un jour plusieurs bookings existent pour la même paire
  annonce/demandeur (ex. réservations répétées), le comportement reste
  correct : `revealForListingAndSeeker` est idempotent
  (`whereNull('phone_numbers_revealed_at')`), donc la première
  confirmation suffit et les suivantes n'ont aucun effet observable.

## Schéma complémentaire (additif, non lié à une décision distincte)

- `conversations.last_message_at` (nullable) — tri par activité récente,
  mis à jour par un hook du modèle `Message`, pas par un job.
- `messages.metadata` (JSON, nullable) — données structurées pour les
  types `listing_share` (`listing_id`) et `visit_request`
  (`requested_at`, `note`), même motif que `saved_searches.criteria` au
  Lot 3B.
