# Décision 0024 — Modèle de chiffrement de la messagerie

**Statut :** Confirmée (Étape 4, Lot 4A)

## Contexte

Le Tome III (1.4) demande un chat « chiffré de bout en bout ». Un vrai
chiffrement de bout en bout (E2EE) signifie que seuls les appareils des
participants détiennent les clés — le serveur ne peut alors structurellement
pas lire le contenu des messages. Ceci entre en conflit direct avec le point
2 de l'Étape 4 : le bot FAQ (Lot 4B) doit lire chaque message pour décider
s'il répond automatiquement ou transfère à un humain.

## Décision

**Transit + repos**, pas un E2EE cryptographique strict :

- Transit : HTTPS pour l'API, WSS pour la diffusion Reverb.
- Repos : `messages.content` chiffré via le cast Eloquent `encrypted`
  (même mécanisme que les données d'identité depuis l'Étape 1 — cast
  `encrypted`, colonne `TEXT` pour absorber le surcoût du chiffrement,
  cf. la leçon `cni_number` documentée dans les principes du projet).

Le serveur peut donc lire le contenu en clair côté application (le cast
déchiffre à la lecture), tout en protégeant les messages contre
l'interception réseau et contre une fuite de la base de données.

## Justification

C'est la lecture la plus cohérente avec l'usage du mot « chiffré » ailleurs
dans les tomes : les CNI sont décrites comme « chiffrées au repos » (Tome II
7.4), pas comme échappant structurellement à la plateforme. Un E2EE strict
aurait nécessité que le bot fonctionne *hors* du fil chiffré (une couche de
réponses rapides avant l'ouverture de la conversation privée), un périmètre
nettement plus lourd, non retenu.

## Conséquences

- `MessageResource` peut exposer `content` en clair dans l'API — il n'y a
  pas de restriction supplémentaire à ce niveau.
- `FaqBotService` (Lot 4B) pourra lire `message->content` normalement,
  sans contournement.
- Si une vraie exigence d'E2EE apparaît plus tard (ex. demande légale ou
  produit spécifique), elle nécessitera une refonte du modèle de données
  des messages, pas une simple extension.
