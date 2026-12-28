# Décision 0042 — Parcours du bail et paiements simulés

Date : 2026-12-28 — Statut : en place, sauf le point 1 b qui attend l'accord du fondateur.

## Contexte
Les écrans restants de la maquette (réservation, bail, loyers, caution, départ, inspection, mise en avant,
vérification des CNI) sont construits sans compte CinetPay ni fournisseur SMS.

## Décisions
1. **Paiements.** Sans clé CinetPay, `SimulatedPaymentGateway` remplace la passerelle : le payeur confirme sur le site,
   chaque écran porte la mention « paiement simulé » et aucun argent ne bouge.
   - a. Active en `local` et `testing`, comme le demande la 0035 (P17).
   - b. En `staging` (démo Render), elle reste **éteinte**. `PAYMENTS_SIMULATED_ON_STAGING=true` l'allume : ce réglage
     déroge à P17 et demande un accord explicite.
   - c. En `production`, elle est refusée quel que soit le réglage : l'écran indique que le paiement n'est pas ouvert.
   - Les réservations gardent leur préautorisation simulée (0037), elle aussi refusée en production.
2. **Signature du bail.** Le propriétaire s'engage en acceptant le dossier. Le bail est créé quand le candidat le signe.
   L'annonce quitte alors les résultats, et un bien déjà loué ne peut pas l'être une seconde fois.
3. **Remise des clés** seulement après paiement complet de la caution et du premier loyer (P1). Le propriétaire y joint
   l'état des lieux d'entrée.
4. **Départ.** Aucun loyer n'est dû après la date d'effet du préavis. Une retenue ne dépasse jamais la caution et
   demande l'accord du locataire ; contestée, elle bloque la caution jusqu'à la décision de l'administration.
5. **Pénalité de retard** à 0 % par défaut en production (P5), 2 % ailleurs.
6. **CNI.** Chaque consultation d'une image est écrite dans `admin_logs`.
7. **« Séquestre bancaire »** n'est écrit nulle part dans l'interface ni dans le bail (P14).
