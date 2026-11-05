# Roadmap V1 — éléments reportés hors bêta fermée Douala

Ces domaines ne sont pas nécessaires à la bêta fermée et ne sont pas déclarés
implémentés. Ils sont reportés en V1 car leur qualité dépend de données réelles,
d'un cadrage métier ou d'une facturation qui reste suspendue par la décision 0036.

| Domaine | Statut | Raison du report |
|---|---|---|
| Indice de développement des quartiers | REPORTÉ V1 | Tome III 3.6 : pondérations et données d'infrastructure, sécurité, dynamisme et prix non validées avec des données réelles. Prérequis : sources territoriales fiables, modèle validé et audit de biais. |
| Valorisation et prédiction de prix | REPORTÉ V1 | Tome III 3.6 : absence de jeu de données fiable ; aucune estimation ne doit être présentée comme une valeur métier. Prérequis : historique anonymisé, métriques d'erreur, validation juridique et modèle versionné. |
| Recommandation avancée | REPORTÉ V1 | Tome III 3.6 : besoin de signaux d'usage et de données de comparaison réelles. Prérequis : consentement, qualité des données, explications et tests de non-correspondance. |
| Abonnements | REPORTÉ V1 | Grille de quotas et facturation récurrente à valider ; paiement réel bloqué par la décision 0036. Prérequis : offre validée, fournisseur de paiement sandbox puis réel, facturation et résiliation. |
| Tableaux de bord agence / investisseur | REPORTÉ V1 | Agrégats métier et droits d'accès à stabiliser après la bêta. Prérequis : indicateurs approuvés, RBAC détaillé, agrégation sans fuite de données personnelles. |
| Agenda agent, mandats OHADA et synchronisation webhooks | REPORTÉ V1 | Parcours métier, exigences OHADA et contrats externes non validés pour la bêta fermée. Prérequis : modèles juridiques, agenda anti-conflit, HMAC, retries et idempotence. |

Le conseiller conversationnel d'extraction structurée, lui, reste dans le
périmètre bêta ; il ne fournit aucune prédiction de prix et ne force jamais une
correspondance.
