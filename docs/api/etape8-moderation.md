# API de modération — Étape 8

Les endpoints d'administration exigent une authentification Sanctum et le
capability `access-admin`. Le contrôleur renvoie le format JSON standard
`success`, `message`, `data`, `errors`; un utilisateur authentifié non
administrateur reçoit HTTP 403. Toute décision d'une annonce déjà traitée
renvoie HTTP 409.

## File et détail

| Méthode | Route | Description |
|---|---|---|
| GET | `/api/v1/admin/moderation/listings` | Annonces `pending_moderation`, paginées (20 par défaut, maximum 50). |
| GET | `/api/v1/admin/moderation/listings/{listing}` | Détail d'une annonce encore dans la file. |

Les éléments exposent le propriétaire et son niveau de vérification, le type
d'usage, la localisation brute, les photos, le score de risque, le statut et
les horodatages/champs de décision présents. Ils ajoutent `sla` avec
`deadline_at`, `elapsed_minutes`, `remaining_minutes` et `state`, ainsi que
`flags[]` (`code`, `label_fr`, `points`) et `media.failed_count`.

Les données de modération sont filtrées sur le détail partagé :

- visiteur ou tiers : aucun des champs `risk_score`,
  `moderation_submitted_at`, `moderation_decided_at`,
  `moderation_reason_code`, `moderation_message` ;
- propriétaire : seulement `moderation_reason_code` et
  `moderation_message`, pour lire une demande de correction ;
- administrateur : tous les champs sur l'API admin. La ressource du détail
  public n'est pas une surface de lecture admin.

## Décisions

| Méthode | Route | Transition |
|---|---|---|
| POST | `/api/v1/admin/moderation/listings/{listing}/approve` | `pending_moderation` → `published` |
| POST | `/api/v1/admin/moderation/listings/{listing}/reject` | `pending_moderation` → `rejected` |
| POST | `/api/v1/admin/moderation/listings/{listing}/request-correction` | `pending_moderation` → `draft` |

Le rejet exige `reason_code` parmi `fraud_suspected`, `title_unverifiable`,
`incomplete_information`, `inappropriate_content`, `duplicate_listing`,
`unrealistic_price`, `other`, et un `message` de 5 à 2 000 caractères. Une
demande de correction exige un `message` de 5 à 2 000 caractères.

Chaque écriture est limitée par `moderation-write` (20 requêtes/minute par
administrateur). Chaque décision verrouille la ligne et écrit un `admin_logs`
dont le `metadata` contient `status_before`, `status_after`, `reason_code` et
`message`. L'annonce approuvée rejoint l'index public ; rejet et demande de
correction en sont retirés via le comportement Scout normal.

L'approbation répond HTTP 409 avec `errors.code=media_processing` si au moins
une photo ou la vidéo est `pending` ou `processing`. Le test a lieu dans la
transaction de décision, sous verrou. Un média en échec (`failed`) ne bloque
pas ; le détail admin fournit son nombre dans `media.failed_count`.

Une modification du contenu d'une annonce publiée ou l'ajout de média la
remet en modération et la retire de la recherche publique. L'approbation ne
modifie jamais les preuves de vérification du titre foncier.

## SLA de modération

La configuration surchargeable est `MODERATION_WARNING_MINUTES=90`,
`MODERATION_SLA_MINUTES=120` et `MODERATION_WATCH_INTERVAL_MINUTES=10`.
`warning_minutes` doit être inférieur à `sla_minutes`; la cadence est comprise
entre 1 et 59 minutes.

Le calcul renvoie `ok` avant 90 minutes, `warning` de 90 à 119 minutes, et
`breached` à partir de 120 minutes. Le jalon est calculé depuis
`moderation_submitted_at`. La commande `moderation:watch-sla`, triée de la
soumission la plus ancienne à la plus récente, est planifiée avec
`withoutOverlapping`. La cadence de dix minutes implique qu'une alerte peut
partir jusqu'à dix minutes après le seuil.

Les alertes sont envoyées aux administrateurs par SMS et push, avec uniquement
l'identifiant de l'annonce et le délai en minutes. Chaque seuil est réservé
une seule fois par soumission au moyen d'une mise à jour conditionnelle des
colonnes `sla_warning_sent_at` et `sla_breach_sent_at`; une nouvelle soumission
ou un retour en modération les remet à `NULL`.
