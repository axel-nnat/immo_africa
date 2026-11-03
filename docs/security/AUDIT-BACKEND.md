# Audit sécurité backend — état de reprise

Date : 2026-11-03

## Contrôles vérifiés

- Les routes privées utilisent Sanctum.
- Les contrôleurs métier utilisent des policies ou des contrôles d'accès dédiés.
- Les webhooks CinetPay vérifient une signature et possèdent un test de signature valide et falsifiée.
- Les uploads passent par validation, antivirus abstrait et stockage non public.
- Les ressources publiques filtrent les champs de modération et de risque.
- Le traitement des photos est asynchrone et son accès au stockage est contrôlé.
- Les limites de débit existent pour OTP, messagerie, réservations, paiements et modération.
- Les tests de transitions d'état et d'idempotence des paiements sont présents.
- Le driver mock est désormais refusé en environnement production par le bootstrap applicatif.

## Limites restantes

- OCR, antivirus, SMS et préautorisation restent simulés.
- Le paiement CinetPay réel et le séquestre bancaire sont suspendus par la décision 0036.
- La rétention et la purge des documents CNI ne sont pas encore une politique complète.
- La purge des conversations à 12 mois reste à implémenter et tester.
- La recette d'autorisation avec des comptes réels et la recette HTTPS mobile restent manuelles.
- La configuration déployée de TLS, CORS, permissions OS, sauvegardes et APP_KEY doit être vérifiée
  en préproduction.

## Statut

Audit statique et tests locaux : en cours de finalisation. Aucune conclusion de mise en production
ne doit être tirée avant la levée des blocages externes et la recette manuelle.
