# Décision 0033 — Échéancier de versements (Lot 6B-2)

Date : 2026-10-01 — Statut : appliquée (décision d'architecture, réversible)

## Contexte
Tome III 1.6 : paiement fractionné en 2 ou 3 versements. Les fichiers du séquestre (`EscrowService`, `Lease`…) n'étaient pas
disponibles : ce lot ne dépend d'AUCUN d'eux. Il produit un signal propre (`InstallmentPlanCompleted`) auquel le Lot 6B-3
branchera `EscrowService`.

## Décisions
1. **Tout paiement de bail passe par un échéancier** ; payer en une fois = échéancier à 1 versement. Un seul chemin de code.
2. **Deux tables** : `installment_plans` (payable polymorphe, payeur, finalité, total, statut) et `payment_installments`
   (rang, montant, échéance, pénalité, statut). `payments.payable` pointe sur le VERSEMENT : aucune colonne ajoutée à `payments`.
3. **Le serveur calcule toujours le montant** (versement + pénalité). Le client ne fournit que « quel versement payer ».
4. **Ordre imposé** : le versement n+1 ne s'ouvre qu'une fois le n réglé.
5. **Une seule session ouverte par versement** : un paiement en attente, OU échoué mais programmé pour relance, est réutilisé
   (aucun risque de double débit).
6. **Pénalité figée et unique** (0031) : appliquée par `payments:apply-late-penalties` (idempotente, quotidienne). Pas d'application
   pendant qu'un paiement est en cours, pour ne pas changer le montant sous les pieds du locataire.
7. **Anomalies = alerte, jamais de validation silencieuse** : montant reçu différent du montant dû, ou second paiement sur un
   versement déjà réglé → aucune écriture, `Log::alert` (`installments.amount_mismatch`, `installments.duplicate_payment`).
8. **Signal de sortie** `InstallmentPlanCompleted` : émis une seule fois, quand 100 % est reçu. Une caution ou un loyer ne sont
   « reçus » qu'en totalité (Tome II 3.5) ; le premier versement ne déclenche rien côté séquestre.
9. **Limiteurs de débit en ligne** (`throttle:10,1` sur le paiement, `60,1` sur la lecture) pour ne pas dépendre de `AppServiceProvider`.

## Limites connues
- `startPayment` appelle CinetPay à l'intérieur d'un verrou de ligne (timeout 15 s) : volontaire, pour garantir une seule session.
- Aucun envoi de notification au locataire lors de l'application d'une pénalité (à ajouter : règle de transparence Tome I 7.3).
- L'annulation d'un échéancier (statut `cancelled`) n'a pas encore de parcours.
- L'accès administrateur aux échéanciers sera ajouté avec celui de `PaymentPolicy` (Lot 6B-3).
