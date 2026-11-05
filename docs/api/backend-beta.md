# API backend bêta

Base URL : `/api/v1`. Toutes les réponses suivent l'enveloppe JSON standard `success`, `message`,
`data` et `errors`.

| Endpoint | Autorisation | Résultat |
|---|---|---|
| `GET /ping` | publique | contrôle de disponibilité |
| `POST /bookings/{booking}/disputes/evidence` | partie de la réservation | preuve privée contrôlée |
| `GET /disputes/{dispute}` | parties, admin, médiateur | dossier filtré |
| `POST /disputes/{dispute}/status` | médiateur, transition autorisée | changement audité |
| `GET /partners` | utilisateur authentifié | partenaires actifs, champs publics |
| `POST /admin/partners` | admin | création partenaire |
| `POST /admin/partners/assign` | admin | rattachement à un dossier |
| `POST /advisor/advise` | utilisateur authentifié | critères structurés et correspondances honnêtes |
| `POST /agents/me/certification` | agent | demande de certification |
| `POST /admin/agents/{user}/certification` | admin | décision de certification |

Les documents CNI et de certification, les chemins privés, les scores de risque et les données de
modération ne sont jamais renvoyés dans les ressources publiques. Les paiements réels restent
suspendus par la décision 0036.

## Exemple conseiller

```json
{
  "message": "Je cherche un appartement à Bonapriso à 250 000 FCFA par mois, avec parking, pour 2 personnes."
}
```

Le service retourne les critères normalisés, la classe d'usage appliquée comme filtre et explique
les correspondances partielles sans forcer une annonce.
