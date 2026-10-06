# Décision 0031 — Fractionné, pénalité de retard, répartition des frais (Lot 6B-1)

Date : 2026-09-30 — Statut : PROPOSÉE (chiffres à valider par le fondateur)

## Ce que les Tomes fixent
- Tome III 1.6 : loyer réglable en 2 ou 3 versements, pénalité « configurable ».
- Tome II 7.3 : frais de dossier 2 000 FCFA et rédaction du bail 5 000 FCFA, répartis 50/50.
- Tome I 7.3 : tout frais est affiché en clair avant paiement.

## Ce que les Tomes ne fixent PAS (propositions, dans `config/payments.php`)
| Paramètre | Valeur proposée | Pourquoi |
|---|---|---|
| Intervalle entre versements | 10 jours | 3 versements tiennent dans un mois de loyer |
| Délai de grâce | 3 jours | Aligné sur la tolérance des rappels SMS (3 jours avant échéance) |
| Pénalité | 2 % du versement en retard, UNE seule fois | Dissuasive sans être punitive ; jamais cumulative |
| Arrondi | Au-dessus, au multiple de 5 FCFA | Reste payable via CinetPay |

Règle de transparence : le taux, le délai de grâce et le montant maximal de pénalité doivent être affichés
au locataire AVANT qu'il choisisse le nombre de versements (Tome I 7.3).

## Règles de calcul
- Somme des versements = total EXACT ; chaque versement multiple de 5 ; reliquat réparti sur les premiers versements.
- Pénalité due dès le lendemain du dernier jour de grâce (calcul sur dates, heure ignorée), montant unique.
- Frais 50/50 : si le total ne se coupe pas exactement, le locataire paie la part la plus faible.
- Arithmétique entière uniquement (aucun flottant sur des montants).

## Hors périmètre de ce lot (Lot 6B-2)
Stockage de l'échéancier, branchement sur le bail, choix du nombre de versements à l'API, remise des clés
seulement après réception de 100 % du montant, pénalité appliquée par tâche planifiée.
