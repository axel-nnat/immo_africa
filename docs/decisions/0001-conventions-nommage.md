# 0001 — Conventions de nommage : classes d'usage et rôles

**Statut :** actée à l'Étape 0.

## Décision

Les classes d'usage sont codées en anglais dans toute la base de données et le code :

| Français (Tomes I/II/III) | Identifiant de code |
|---|---|
| Ménage | `residential` |
| Business | `business` |
| Évènement | `event` |

Les rôles utilisateur :

| Français | Identifiant de code |
|---|---|
| Demandeur | `seeker` |
| Propriétaire | `owner` |
| Agent immobilier | `agent` |
| Administrateur | `admin` |

## Pourquoi

La Section C.1 du document maître impose : « Identifiants de code (variables, fonctions,
tables) en anglais — convention internationale... ; tous les textes visibles par
l'utilisateur restent en français ».

## Point de vigilance — conflit avec le prompt de l'Étape 2

Le prompt copier-coller de l'Étape 2 (dans `ImmoAfrica_Prompt_Maitre_Developpement.md` et dans
`ImmoAfrica.docx`) écrit littéralement : *« le champ `classe_usage` (enum : `menage` | `business` |
`evenement`) »* — en français, alors que `business` y est déjà en anglais (incohérence du prompt
lui-même). **Cette décision prime sur la formulation littérale de ce prompt** : le champ s'appelle
`usage_class` et ses valeurs sont `residential` / `business` / `event`. Si une future session colle
le prompt Étape 2 tel quel sans relire ce fichier, elle risque de recréer un enum incohérent avec le
schéma déjà posé ici — à vérifier explicitement en démarrant l'Étape 2.

## Textes utilisateur

Les libellés affichés (« Ménage », « Business », « Évènement », « Demandeur »...) restent en
français côté interface — seuls les identifiants de code changent.
