# Décision 0040 — Localisation descriptive et doublon SMS critique

- **Date :** 2026-10-05
- **Statut :** adoptée pour le lot 8A-3 ; les arbitrages SMS non ambigus sont
  explicitement listés ci-dessous.

## Localisation descriptive

- `landmark` reste un repère descriptif, pas une adresse formelle. Aucun champ
  ni aucune migration n'est ajouté.
- `ListingLocationFormatter` est la source unique de `display_location` dans
  les ressources détail et recherche, et dans la réponse de localisation du
  FAQ bot. Il assemble repère, quartier et ville, normalise les espaces,
  supprime le quartier répété (comparaison sans casse et sans accents), et
  limite le résultat à 140 caractères à une frontière de mot.
- Le FAQ bot annonce « Localisation indicative » pour ne pas présenter le
  repère comme une adresse vérifiée. Son texte diffère donc de la formulation
  antérieure ; les tests couvrent le nouveau contrat.

## Audit SMS

- Une notification critique est identifiée par `CriticalNotification`.
  Lorsqu'elle est active, elle déclare SMS ; la désactivation du doublon retire
  ce canal, sauf pour `OtpCodeNotification`, dont le SMS reste indispensable.
- `NOTIFY_SMS_DUPLICATE` vaut `true` par défaut. L'interrupteur n'altère pas les
  canaux Push ou WhatsApp et ne change pas les canaux des notifications non
  critiques.
- La comptabilisation suit GSM-7 (160 unités pour un segment, 153 par segment
  concaténé ; les caractères d'extension coûtent deux unités) et UCS-2 (70
  unités par segment, 67 en concaténé). Les textes dynamiques critiques trop
  longs sont tronqués à une frontière de mot avec un marqueur de troncature.
- L'audit du dépôt trouve neuf notifications concrètes. Les classes critiques
  du lot sont l'OTP, les rappels et retards de loyer, la décision de modération
  et l'alerte SLA. Le tableau complet et les longueurs représentatives sont
  maintenus dans [l'audit API](../api/etape8-notifications.md).

## À arbitrer sans bloquer 8A-3

- Le rappel d'avis de réservation est laissé non critique ; confirmer s'il
  doit être assimilé à un rappel de loyer.
- Le transfert vers un humain est laissé non critique, avec SMS, Push et
  WhatsApp inchangés. Son texte représentatif dépasse un segment ; décider si
  le contenu doit être raccourci et s'il est critique.
- L'alerte d'annonce sauvegardée est laissée telle qu'elle existe (SMS seul).
  La décision 0022 prévoit SMS et Push : réconcilier cet écart dans un lot
  dédié, sans modifier silencieusement cette notification ici.
- Les notifications de paiement, de décision de réservation et de restitution
  de caution évoquées par le périmètre métier n'existent pas encore dans
  `app/Notifications` ; elles devront être classées à leur création.
