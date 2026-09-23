# Étape 4 — Recette manuelle : état d'avancement (23 septembre 2026)

## Résumé

Recette manuelle du Lot 4 (messagerie, bot FAQ, notifications) exécutée
en conditions réelles via Postman + Tinker, en l'absence de clé API IA
(ANTHROPIC_API_KEY / GEMINI_API_KEY non disponibles à ce stade).

## Environnement de test créé

| Élément | Valeur |
|---|---|
| Utilisateur A (propriétaire) | id=133, email=test-a@immoafrica.internal, role=owner |
| Utilisateur B (locataire) | id=134, email=test-b@immoafrica.internal, role=seeker |
| Annonce de test | id=69, "Studio meublé test recette", Bonamoussadi, Douala |
| Conversation de test | id=1 |

Les deux utilisateurs ont été marqués `phone_verified_at` manuellement
(non couvert par `$fillable` sur `User::create()`, mis à jour via
`update()` séparé) pour satisfaire la règle Tome II 3.3 (messagerie
active uniquement après vérification SMS).

## 1. Chat temps réel (Lot 4A) — ✅ Vérifié partiellement

- [x] Création de conversation (`POST /conversations`) — fonctionne,
      champ requis confirmé : `recipient_id` (pas `participant_id`
      comme documenté initialement dans le prompt de recette — à
      corriger dans la doc source si besoin)
- [x] `other_participant.phone` est bien `null` dans la réponse tant
      qu'aucune réservation n'est confirmée (Tome II 3.3 respecté)
- [x] Envoi de message (`POST .../messages`) — persistance confirmée,
      `sender_id` correct
- [x] Lecture de la conversation par l'autre participant
      (`GET .../messages` avec le token B) — message bien visible
- [x] Événement `App\Events\MessageSent` déclenché et traité par le
      worker de file sans erreur (confirmé dans les logs `queue:work`)
- [ ] **Non testé ce soir** : réception réelle en temps réel via un
      client WebSocket (deux clients simultanés abonnés au canal privé
      `conversation.{id}`). Le déclenchement de l'événement est
      confirmé côté serveur ; la livraison effective au client n'a pas
      été vérifiée visuellement. À faire lors d'une prochaine session.

## 2. Bot FAQ (Lot 4B) — ✅ Comportement de repli vérifié, pertinence non testable

Sans clé IA valide, le bot ne peut pas produire de réponse pertinente.
Le comportement de repli (handoff vers un humain) a été vérifié :

- [x] Message envoyé ne correspondant à aucun script reconnu → le bot
      ne répond pas directement
- [x] `conversations.needs_human_at` correctement renseigné
      (`2026-09-23 23:34:47`) suite au traitement du job
      `RespondToFaqBotMessage`
- [x] Job traité sans exception fatale malgré l'absence de clé API
- [ ] **Non testé** : pertinence réelle des réponses sur des questions
      dans le script (prix, disponibilité, adresse) — nécessite une
      clé ANTHROPIC_API_KEY ou GEMINI_API_KEY valide. À recetter dès
      qu'une clé sera disponible.

## 3. Canaux de notification (Lot 4C) — ✅ Vérifié

Confirmé dans `storage/logs/laravel.log` :

- [x] `NewMessageNotification` déclenchée à l'envoi du message initial
      (SMS mock vers +237600000002)
- [x] `HumanHandoffNeededNotification` déclenchée sur les 3 canaux
      suite au handoff :
  - SMS mock : `[SMS MOCK] À +237600000002 : ImmoAfrica — une question
    nécessite votre réponse dans une conversation.`
  - WhatsApp mock : `{"to":"+237600000002","message":"ImmoAfrica — une
    question dans votre messagerie nécessite une réponse humaine."}`
  - Push : à confirmer visuellement dans une prochaine passe (log non
    isolé explicitement dans cette session, mais le job
    `HumanHandoffNeededNotification` s'est bien exécuté 3 fois de
    suite dans `queue:work`, cohérent avec 3 canaux)
- [ ] **Non testé** : enregistrement d'un vrai device token
      (`POST /users/me/device-tokens`) et vérification que le log Push
      cite bien ce jeton précis

## Écarts constatés

1. **Bot FAQ — pertinence des réponses non vérifiable.** Aucune clé
   ANTHROPIC_API_KEY ni GEMINI_API_KEY disponible à ce jour. Seul le
   comportement de repli (handoff sans plantage) a pu être confirmé.
   À recetter intégralement (questions prix/disponibilité/adresse,
   classification hors-script) dès qu'une clé sera obtenue.

2. **WebSocket temps réel — non vérifié visuellement.** L'événement
   `MessageSent` est bien émis et traité côté serveur (confirmé par
   les logs du worker), mais la réception effective par un client
   WebSocket abonné n'a pas été testée ce soir. Reporté à une
   prochaine session.

3. **Device token Push — non testé avec un jeton réel enregistré.**
   Le mécanisme de notification Push a tourné (job traité sans
   erreur) mais sans jeton d'appareil enregistré au préalable pour
   cette conversation de test.

4. **Encodage des logs.** Les caractères accentués apparaissent
   corrompus dans `storage/logs/laravel.log` tel qu'affiché par
   PowerShell (`Ã€`, `â€”`) — à vérifier si c'est un problème
   d'affichage console uniquement ou un vrai problème d'encodage en
   base/fichier. Non bloquant, à surveiller.

## Corrections apportées pendant cette session

- `api/routes/api.php` : routes `device-tokens` sorties de la closure
  de `/user` où elles étaient mortes (jamais enregistrées), replacées
  dans le groupe `auth:sanctum` sous `/v1`
- `api/.env.example` : clé Meilisearch réelle exposée retirée,
  remplacée par un placeholder ; encodage des commentaires corrigé
- `api/tests/Feature/Notifications/HumanHandoffNotificationTest.php` :
  assertion corrigée (`'sms'` → `SmsChannel::class`, cohérent avec le
  pattern des deux autres canaux)

## Prochaine session

- Lancer le test WebSocket temps réel (deux clients Postman ou page
  Echo minimale)
- Committer les changements de cette session (voir séquence de
  commits déjà définie)
- Poursuivre vers l'Étape 5 (parcours locataire long séjour)