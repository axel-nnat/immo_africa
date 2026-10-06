# Audit des notifications — Étape 8

La commande `php artisan notifications:audit` est en lecture seule. Elle
inspecte les notifications concrètes enregistrées dans
`NotificationAuditRegistry`, leurs canaux `via()`, le marqueur critique, la
présence de `toSms()` et le nombre de segments du texte représentatif.

| Notification | Canaux actuels | Critique | SMS représentatif |
|---|---|---:|---|
| `BookingReviewReminderNotification` | SMS | Non, à arbitrer | GSM-7, 1 segment |
| `HumanHandoffNeededNotification` | SMS, Push, WhatsApp | À arbitrer | UCS-2, 2 segments |
| `LatePaymentAlertNotification` | SMS | Oui | GSM-7, 1 segment |
| `ListingModerationDecisionNotification` | SMS, Push | Oui | GSM-7, 1 segment |
| `ModerationSlaAlertNotification` | SMS, Push | Oui | GSM-7, 1 segment |
| `NewMessageNotification` | SMS, Push | Non | UCS-2, 2 segments |
| `OtpCodeNotification` | SMS | Oui, exception au doublon | GSM-7, 1 segment |
| `RentReminderNotification` | SMS | Oui | UCS-2, 1 segment |
| `SavedSearchAlertNotification` | SMS | Non, à arbitrer | UCS-2, 2 segments |

Le classement critique confirmé dans le code couvre l'OTP, les rappels et
retards de loyer, les décisions de modération et les alertes SLA. Les textes
SMS critiques sont limités à un segment par `SmsSegmentCounter`. L'interrupteur
`NOTIFY_SMS_DUPLICATE=false` retire le canal SMS des notifications critiques,
sauf pour l'OTP ; les canaux Push et WhatsApp ne sont pas modifiés.

## Écarts et arbitrages ouverts

- `SavedSearchAlertNotification` ne déclare actuellement que le SMS, alors que
  la décision 0022 prévoit SMS et push. Le canal n'a pas été modifié dans ce
  lot ; le rattrapage push nécessite une décision séparée.
- `HumanHandoffNeededNotification` est conservée avec ses trois canaux et sans
  classement critique. Son SMS représentatif utilise deux segments ; décider
  si un transfert à un humain requiert un doublon critique et une limite à un
  segment.
- `BookingReviewReminderNotification` reste hors du classement critique :
  l'exigence identifie les rappels de loyer, pas les rappels d'avis de séjour.
- Les notifications de paiement confirmé/échoué/en revue, de décision de
  réservation et de restitution de caution ne sont pas présentes dans
  `app/Notifications` ; elles ne peuvent donc pas être auditées ici.

Le test-garde compare la liste explicite de fabriques aux classes de
notification concrètes trouvées sous `app/Notifications`. Toute nouvelle
notification doit être ajoutée à `NotificationAuditRegistry`, sinon le test
échoue avec le message « enregistre-la dans le test-garde ».
