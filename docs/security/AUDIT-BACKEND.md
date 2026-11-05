# Audit sécurité backend — phases G à L

Date de référence : 2026-11-05. Portée : API Laravel `/api/v1` de la bêta fermée Douala.

## Résumé

| Contrôle | Statut | Preuve |
|---|---|---|
| Authentification et rôles | FAIT | Sanctum, policies, suites Feature |
| IDOR et séparation des rôles | FAIT sur les ressources livrées | tests de policies, bookings, leases, disputes, partners |
| Uploads | FAIT en simulation | validation, antivirus contractuel, disque privé, tests photos et preuves |
| Webhooks | FAIT en simulation | signature, idempotence et journalisation dans la suite Payments |
| Rate limiting | PARTIEL | OTP, bookings, paiements et modération couverts ; inventaire préproduction restant |
| Fuites de données | PARTIEL | ressources filtrées ; recette manuelle des logs et des numéros encore requise |
| OWASP A01/A05/A07/A08 | FAIT localement | middleware, policies, validation, versionnement API |
| OWASP A02/A04/A06/A09/A10 | PARTIEL/BLOQUÉ EXTERNE | TLS, secrets, observabilité et fournisseurs relèvent de la préproduction |

## Contrôles vérifiés

- Les routes privées utilisent Sanctum et les actions sensibles une policy ou un middleware admin.
- Les ressources publiques ne renvoient pas CNI, documents agent, chemins privés, score de risque,
  données de modération ou tokens.
- Un tiers ne peut pas lire ou modifier le dossier d'une autre personne ; le médiateur reste en
  lecture seule hors transition autorisée.
- Les preuves de litige sont limitées aux parties, validées par type/taille, analysées par
  `AntivirusScannerContract` et conservées sur un disque privé.
- Les webhooks de paiement simulés rejettent une signature invalide, sont idempotents et
  journalisent l'événement sans secret.
- Les drivers mock sont interdits au bootstrap en production ; aucun credential réel n'est commité.

## Risques restants à traiter avant production

1. Configurer TLS, CORS, permissions OS, sauvegardes chiffrées et gestionnaire de secrets en
   préproduction.
2. Exécuter les attaques manuelles de la recette avec deux comptes distincts.
3. Brancher et auditer séparément les fournisseurs SMS/OCR/antivirus/push/WhatsApp avant activation.
4. Finaliser la purge des conversations et le legal hold de médiation.
5. Valider juridiquement la rétention CNI, le délai d'escalade de 72 h, le `shared`, le SLA agent
   de 48 h et les quotas.

Conclusion : **socle bêta simulé acceptable sous réserve de recette manuelle ; pas de mise en
production avec paiements ou fournisseurs externes réels**.
