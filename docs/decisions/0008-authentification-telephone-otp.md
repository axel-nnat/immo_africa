# 0008 — Authentification par téléphone : mot de passe optionnel, OTP en cache, split verify-otp/register

**Statut :** actée à l'Étape 1.

## Contexte

Le Tome II 1.3 décrit 6 étapes ; le prompt d'étape ne donne que 5 endpoints (`request-otp`,
`verify-otp`, `register`, `users/me`, `users/me/documents`). Il fallait faire correspondre les deux.

## Décision — mapping

| Étape (1.3) | Endpoint |
|---|---|
| 1-2. Téléphone + code SMS | `POST /auth/request-otp` |
| 3. Validation du code **et création du compte** | `POST /auth/verify-otp` |
| 4. Choix du rôle (+ nom) | `POST /auth/register` |
| 5. Complétion du profil | `GET/PATCH /users/me` |
| 6. Vérification CNI | `POST /users/me/documents` |

Le Tome II dit littéralement, à l'étape 3, « validation du code **et création du compte** » — donc
le compte naît dès `verify-otp`, avant même le choix du rôle. `verify-otp` crée un compte « nu »
(seulement `phone` + `phone_verified_at`) si le numéro est nouveau, ou connecte le compte existant
sinon — la Tome II ne décrit pas de flux de connexion séparé, donc ce même endpoint sert aux deux
cas. Il émet un jeton Sanctum dans les deux cas.

`register` correspond à l'étape 4 (choix du rôle) + le nom, appelé authentifié juste après. Une
seule complétion possible : si `role` est déjà posé, un second appel renvoie 409.

## Décision — mot de passe optionnel

`password` devient nullable (migration `2026_08_18_000001`, même technique `DB::statement` que le
nullable sur `email` à l'Étape 0, pour ne pas dépendre de doctrine/dbal). L'inscription reste
pilotée par OTP ; `register` peut recevoir un mot de passe optionnel pour qui veut aussi se connecter
classiquement plus tard. À défaut, l'utilisateur repasse toujours par un nouvel OTP pour se
connecter — c'est le comportement par défaut, pas un cas d'erreur.

## Décision — stockage des OTP en cache, pas en table

Le code et le compteur de tentatives sont stockés via `Cache` (deux clés : `otp:code:{phone}` et
`otp:attempts:{phone}`), pas dans une nouvelle table. Le TTL est natif (5 minutes, Tome II 1.3 /
Tome III 6.1), pas besoin de job de purge. Cohérent avec la Section C.2 du document maître (Redis
pour les compteurs et l'éphémère).

Store dédié : `config('immoafrica.otp.cache_store')`, piloté par la clé d'environnement
`OTP_CACHE_STORE` (défaut `redis`), **distincte** du `CACHE_STORE` général de l'application. Deux
raisons :
1. L'app peut tourner sur un cache par défaut différent sans que cela affecte le stockage des OTP.
2. Les tests forcent `OTP_CACHE_STORE=array` (via `config()` dans chaque fichier de test concerné)
   sans dépendre de Memurai/Redis ni d'un réglage global dans `phpunit.xml`.

Si `predis/predis` n'est pas installé ou que Memurai n'est pas démarré en local, une seule ligne dans
`.env` (`OTP_CACHE_STORE=array` ou `database`) suffit à contourner, sans toucher au code.

## Décision — rate limiter dédié `otp-verify`

En plus du limiter `otp` déjà posé à l'Étape 0 (protège `request-otp` : 3/min par téléphone, 10/min
par IP), un nouveau limiter `otp-verify` protège la vérification elle-même (6/min par téléphone,
20/min par IP) — budget plus large que `otp` puisqu'il ne protège pas l'envoi de SMS (coût direct par
unité). La règle métier des 3 tentatives (blocage du *code*) est portée séparément par `OtpService` ;
ce limiter est une couche infra supplémentaire contre l'abus automatisé, pas un doublon.
