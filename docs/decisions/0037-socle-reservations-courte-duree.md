# Décision 0037 — Socle des réservations courte durée

Date : 2026-10-03 — Statut : décidée pendant l'exécution de l'Étape 7.

## Dates et disponibilité

- `bookings.start_at` et `bookings.end_at` sont conservés comme unique source de
  dates ; aucune paire de colonnes `starts_on` / `ends_on` n'est ajoutée.
- Ces bornes représentent l'intervalle semi-ouvert `[start_at, end_at)`,
  normalisé à minuit `Africa/Douala`. La durée facturée est le nombre de jours
  entre les deux bornes.
- Une réservation `requested`, `preauthorized` ou `accepted` bloque les dates.
  Les états terminaux les libèrent.
- L'annonce existante n'a pas de colonne de capacité. Le nombre de voyageurs
  ne peut donc pas être comparé à une capacité tant que le schéma ne la fournit
  pas ; aucune capacité n'est inventée à partir de `amenities`.

## États et historique

- `bookings.status` reste une chaîne en base, nommée côté PHP par `BookingStatus`.
- Le statut historique `confirmed` est renommé `accepted` par la migration
  additive. La constante `Booking::STATUS_CONFIRMED` est conservée comme alias
  de compatibilité ; le démasquage du téléphone se déclenche sur `accepted`.
- Transitions : `requested` vers `preauthorized`, `payment_failed` ou
  `cancelled` ; `preauthorized` vers `accepted`, `payment_failed`, `declined`,
  `auto_declined` ou `cancelled` ; `accepted` vers `completed`. Un
  administrateur peut également annuler une réservation acceptée.
- Chaque transition validée est écrite dans `booking_status_histories`. Les
  lignes d'historique ne sont pas modifiables via le modèle.

## Prix

- Le prix journalier multiplié par le nombre de jours forme le sous-total.
- Les frais distincts de réservation sont de 3 % côté locataire et de 7 % côté
  propriétaire, arrondis chacun au multiple de 5 FCFA selon le calculateur
  existant.
- La commission d'agent de 3–5 % reste distincte : elle n'est due que si un
  agent est réellement impliqué, conformément à la décision 0035. Le
  branchement du résolveur d'agent n'est pas livré dans le socle 7A-1.
- Les taux et montants de réservation sont figés sur chaque réservation.

## Paiement

Le socle ne déclenche aucun paiement réel. La passerelle simulée est réservée
au lot 7B-1 ; la capacité CinetPay à préautoriser et capturer réellement reste
à vérifier avant tout branchement de production, conformément à la décision
0036.

## Fin de séjour et avis (lots 7C–7D)

- Le QR signé (version `v1`, HMAC-SHA256) n'est émis que pour une réservation
  acceptée. Sa clé doit être fournie via `BOOKING_QR_KEY`; aucune valeur par
  défaut n'est autorisée. La commande de génération figure dans `api/.env.example`.
  Seul le propriétaire de l'annonce peut vérifier un QR.
- La tâche quotidienne `bookings:complete` termine les séjours acceptés après
  leur date de fin, à l'heure locale configurée.
- Après `completed`, le locataire et le propriétaire peuvent chacun noter
  l'autre de 1 à 5 une seule fois. Les avis de réservation restent des avis
  polymorphiques et conservent donc leur prise en compte dans la note reçue
  existante.
- Des rappels SMS sont prévus à J+1 et J+3, une fois par participant et par
  échéance. Un locataire ayant un avis en attente plus de sept jours après la
  fin du séjour ne peut pas créer de nouvelle réservation ; une clé
  d'idempotence correspondant à une réservation déjà créée reste rejouable.
