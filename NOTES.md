# Notes du binôme

**Binôme :** ANDRIAFENOMANANA Hery Ny Aina (A) et RATOVONDRAINY Davida Mamorisoa (B)
**Groupe / classe :** à compléter

## Répartition du travail

| Niveau | Personne A | Personne B |
|---|---|---|
| 1 | Validation R1, R3, R4 | Disponibilité R2 |
| 2 | Saisons, week-end et séjour minimal R5–R7 | Remises, taxe et acompte R8–R12 |
| 3 | Annulation R13–R14 | Réservation sûre R15 |

## Architecture choisie

- `ValidateurDemande` vérifie les dates, les occupants, la capacité et l'existence du bungalow.
- `ReglesSejour` calcule le coefficient saisonnier, le prix d'une nuit et le séjour minimal.
- `Disponibilite` vérifie en une requête SQL les réservations et fermetures qui chevauchent la demande.
- `CalculateurDevis` calcule les prix nuit par nuit et le sous-total.
- `ServiceReservation` calcule la pénalité et réalise l'annulation logique.
- `public/index.php` limite les routes à la lecture des formulaires et à l'affichage.

L'implémentation se limite à la partie A; la vérification de disponibilité est intégrée pour que le devis puisse respecter les demandes occupées. Les remises, la taxe, l'acompte et la réservation transactionnelle restent les tâches de la personne B.

## Cas limites repérés

| N° | Exigence | Cas limite | Décision prise | Comment vérifié |
|---|---|---|---|---|
| 1 | R1 | Une date comme le 30 février est normalisée par PHP | Comparer le format retourné à la saisie et refuser si différent | Test d'une arrivée au 30 février : un seul refus |
| 2 | R2 | Un départ et une arrivée le même jour | Les intervalles sont semi-ouverts : `arrivée < autre départ` et `départ > autre arrivée` | Essai Ylang du 16 janvier juste après le séjour du 14 au 16 |
| 3 | R3 | Un nombre impair d'enfants | Chaque paire d'enfants prend une place, arrondi supérieur | Test Vanille 2 adultes / 5 enfants refusé, 2 / 4 accepté |
| 4 | R5–R6 | Vendredi de haute saison | Multiplier les coefficients saison et week-end, puis arrondir en ariary | Vanille le vendredi 16 juillet : 324 000 Ar |
| 5 | R7 | Séjour avec une nuit de Noël ou une nuit haute saison | Le seuil de 5 nuits prime sur 3; sinon une nuit haute impose 3 | Tests de Noël et du 15 juillet |
| 6 | R13–R14 | Annulation 13 jours avant une arrivée haute saison | La plage haute saison utilise les seuils doublés : pénalité de 70 % | Test du séjour d'août annulé le 28 juillet |
| 7 | R13 | L'acompte est inférieur à la pénalité | Le remboursement et le reste dû sont chacun bornés à zéro | Cas de pénalité 319 200 Ar avec 137 000 Ar versés |

## Table de décision de l'annulation

| Jours avant l'arrivée | Hors haute saison | Haute saison |
|---|---:|---:|
| 14 ou plus | 0 % | 0 % à partir de 28 jours |
| 7 à 13 | 30 % | 30 % de 14 à 27 jours |
| 2 à 6 | 70 % | 70 % de 4 à 13 jours |
| 0 à 1 ou arrivée dépassée | 100 % | 100 % de 0 à 3 jours ou arrivée dépassée |

## Réponses aux questions

1. Deux séjours se chevauchent si `arrivée1 < départ2` **et** `départ1 > arrivée2`. Ces comparaisons strictes laissent partager le jour du départ, qui n'est pas une nuit.
2. Un client part le matin et un autre arrive l'après-midi du même jour. Le bungalow est occupé par deux séjours, mais pas par deux clients la même nuit; le personnel peut nettoyer entre les deux.
3. En C, la fidélité pourrait être calculée mais la remise de longue durée (10 %) est plus forte que la fidélité (8 %); R10 impose de retenir une seule remise. En E, une nuit haute saison rend la fidélité non applicable selon R9. Aucune remise ne s'applique.
4. La taxe est plafonnée aux sept premières nuits : `2 adultes × 2 000 Ar × 7 nuits = 28 000 Ar`.
5. Le 14 juillet est en saison moyenne, avec les seuils normaux : 13 jours donne 30 %. Le 15 juillet est le premier jour de haute saison; les seuils sont doublés, et 13 jours tombe dans la tranche 4–13 jours à 70 %.
6. `DELETE` ferait perdre le statut et les dates de la réservation, ainsi que les montants nets, versés, pénalisés et remboursés nécessaires à l'historique financier.
7. Sans verrou, A vérifie la disponibilité, B vérifie aussi la disponibilité, A insère, puis B insère : les deux voient une place libre. `BEGIN IMMEDIATE` prend le verrou d'écriture avant la vérification; B attend, puis voit la réservation de A et est refusé.

## Bogue le plus instructif

Le calcul initial de la haute saison couvrait Noël, mais oubliait la période du 15 juillet au 15 septembre. Les tarifs d'été et les seuils d'annulation étaient alors faux. Le calcul a été corrigé pour reconnaître les deux intervalles, puis vérifié avec le tarif du 16 juillet et l'annulation du séjour d'août.
