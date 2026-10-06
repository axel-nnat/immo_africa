# Décision 0027 — Canaux de notification unifiés

**Statut :** Confirmée (Étape 4, Lot 4C)

## Contexte

Le Tome III (1.4, point 3) demande : « SMS systématique... + push », avec un
canal WhatsApp Business API en complément, « derrière une interface commune
"NotificationChannel" pour pouvoir l'activer plus tard sans réécrire le
reste. »

## Décisions

**`NotificationChannelContract` a la même signature qu'un canal Laravel
natif** (`send($notifiable, Notification $notification): void`), pas un
système parallèle. `PushChannel` et `WhatsAppChannel` restent de vrais
canaux Laravel, utilisables via `via()` sur n'importe quelle Notification —
exactement comme le canal SMS existant depuis l'Étape 1. L'interface
documente et type le contrat commun sans rien changer au fonctionnement de
Laravel (résolution par duck-typing).

**Le canal SMS existant n'a pas été modifié.** Son contenu n'a jamais été
vu dans cette session ; sa forme (`send($notifiable, $notification)`)
satisfait déjà structurellement le contrat sans qu'il soit nécessaire de le
toucher. Ajouter `implements NotificationChannelContract` dessus reste une
amélioration cosmétique optionnelle, pas une nécessité fonctionnelle.

**`PushChannel` interroge directement la table `device_tokens`**
(`DeviceToken::where('user_id', $notifiable->id)`) plutôt que d'exiger une
relation `$user->deviceTokens()` sur le modèle `User` — évite de dépendre
du contenu actuel de `User.php`, jamais vu dans cette session.

**FCM : driver configurable (`log` par défaut, `fcm` sur vraies
identifiants), même logique que les mocks OCR/antivirus de l'Étape 1.**
FCM HTTP v1 exige OAuth2 (compte de service), pas une simple clé API.
Implémenté avec `openssl_sign()` natif (flux JWT Bearer RFC 7523) plutôt
qu'une dépendance composer supplémentaire non vérifiable dans cet
environnement — flux stable et documenté depuis des années côté Google,
contrairement au nommage des modèles Gemini.

**WhatsApp reste un mock** (Décision déjà actée à l'Étape 4, confirmée
ici) : l'API WhatsApp Business exige une vérification d'entreprise Meta que
le projet n'a pas encore.

**`FaqBotService::handOffToHuman()` envoie maintenant réellement
`HumanHandoffNeededNotification`**, fermant le renvoi explicitement laissé
ouvert dans le commentaire de code du Lot 4B.

**`NewMessageNotification` (SMS + Push) et `HumanHandoffNeededNotification`
(SMS + Push + WhatsApp) utilisent des jeux de canaux différents** : un
transfert vers un humain est plus rare et plus important qu'un message
ordinaire — le canal WhatsApp mock a plus de sens démontré sur l'un que
répété sur chaque message échangé.

## Conséquences

- Table `device_tokens` créée — collision possible avec un schéma déjà
  posé à l'Étape 0 pour « les notifications et canaux (SMS, push,
  WhatsApp) », jamais vu dans cette session. À vérifier avant `php
  artisan migrate`.
- `MessageObserver::created()` distingue maintenant explicitement deux
  filtres indépendants : `shouldTriggerBot()` (ignore les messages du
  bot et les types non-texte) et `notifyOtherParticipant()` (s'applique à
  tous les messages, y compris les réponses du bot).
- ASSOMPTION à vérifier : le canal SMS existant est référencé par l'alias
  `'sms'` dans `via()`, en supposant qu'un `Notification::extend('sms', ...)`
  a déjà été enregistré. Si le canal SMS existant est plutôt référencé par
  son nom de classe complet, un seul ajustement dans les deux fichiers
  `Notification` créés dans ce lot.
