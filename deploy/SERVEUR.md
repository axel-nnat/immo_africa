# Installer ImmoAfrica sur un vrai serveur

Pour plus tard, avec un serveur **Ubuntu 24.04** (4 Go de mémoire au minimum, accès root). Il doit accepter Docker : demande-le à l'hébergeur avant de payer.

1. Fais pointer un domaine vers l'adresse IP du serveur, et ouvre les ports 80 et 443. Un domaine gratuit suffit, par exemple chez [DuckDNS](https://www.duckdns.org).
2. Envoie le zip sur le serveur, connecte-toi et lance :

```
sudo apt update && sudo apt install -y unzip
unzip immoafrica.zip
cd immoafrica/deploy
./installer.sh mondomaine.duckdns.org
```

3. Donne-toi les droits d'administrateur : `./immo admin +237XXXXXXXXX "Ton nom"`.
4. Lis les codes de connexion, tant que les SMS sont simulés : `./immo codes`.

Une sauvegarde est faite chaque nuit dans `deploy/sauvegardes/` (les 7 dernières sont gardées). Copie-la régulièrement sur ton ordinateur : elle contient la base, les fichiers et les clés. `./immo` affiche toutes les commandes.

Pour mettre à jour, dézippe le nouveau zip au même endroit avec `unzip -o`, puis lance `./immo mettre-a-jour`.

Avant d'ouvrir à de vrais clients, il faut encore brancher un fournisseur de SMS, un vrai antivirus et les paiements.
