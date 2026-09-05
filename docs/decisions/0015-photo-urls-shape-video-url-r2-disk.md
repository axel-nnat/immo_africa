# Décision 0015 — Forme de `photo_urls`, colonne `video_url`, disk R2

**Statut :** Actée — Lot 2B.

## Forme de `photo_urls` (finalise le point différé par la décision 0013)

Chaque entrée du tableau JSON :

```json
{
  "id": "uuid",
  "order": 0,
  "status": "pending | processed | failed",
  "original_key": "listings/{id}/photos/{uuid}/original.{ext}",
  "thumbnail_url": "https://... | null",
  "medium_url": "https://... | null",
  "large_url": "https://... | null"
}
```

`status=pending` à la création (job pas encore passé), `processed` une
fois les 3 variantes générées, `failed` si l'original est introuvable ou
le traitement échoue après ses tentatives (3 tries). `original_key` reste
renseigné dans tous les cas, pour permettre un retraitement manuel sans
tout reperdre.

## `video_url` — nouvelle colonne, pas un élément de tableau

Une annonce n'a qu'une seule vidéo (contrairement aux photos, multiples) :
colonne dédiée `listings.video_url` (string, nullable). Seule migration
additive de ce lot — cohérent avec la décision 0013 (ne pas dupliquer ce
qui existe déjà, mais `video_url` n'existait nulle part).

## `config/filesystems.php` — disk `r2` manquant, comblé

Gap déjà identifié dans le fichier de contexte fourni par Axel (§9.2.e) :
`.env` règle `FILESYSTEM_DISK=r2` depuis l'Étape 0
(`AWS_ACCESS_KEY_ID`, `AWS_SECRET_ACCESS_KEY`, `AWS_DEFAULT_REGION=auto`,
`AWS_BUCKET=immoafrica`, `AWS_ENDPOINT`, `AWS_USE_PATH_STYLE_ENDPOINT`),
mais aucun disk nommé `r2` n'existait encore dans `config/filesystems.php`.
Sans lui, tout upload vers R2 aurait échoué. Comblé ce lot (snippet dans
le résumé de session — fichier non fourni en entier, patch ciblé plutôt
que réécriture à l'aveugle, même principe que pour `routes/api.php`).

## Pas de réencodage vidéo

Confirme la décision 0012 : upload direct vers R2 après validation
format/poids (mp4/mov, 50 Mo max), aucun pipeline ffmpeg. `UploadListingVideo`
fait un simple transfert fichier, mis en file pour ne jamais bloquer la
requête HTTP sur une connexion 3G.

## Ordre écriture-puis-file, jamais l'inverse

`ListingMediaController::storePhotos()` persiste les entrées `pending`
dans `photo_urls` **avant** de dispatcher `ProcessListingPhoto`. Un job
Redis suffisamment rapide qui s'exécuterait avant l'écriture ne
trouverait pas son entrée dans le tableau et perdrait silencieusement sa
mise à jour (`ProcessListingPhoto::updatePhotoEntry()` ne fait rien si
aucune entrée ne correspond à l'id recherché).
