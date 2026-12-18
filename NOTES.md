# Notes du binôme

**Binôme :** RATOVONDRAINY Davida Mamorisoa (B, ETU3944) et ANDRIAFENOMANANA Hery Ny Aina (A, ETU4156)
**Groupe / classe :** P18

## Répartition du travail

| Niveau | Personne A | Personne B |
|---|---|---|
| 1 | Validation R1, R3, R4 | Disponibilité R2 |
| 2 | Saisons, week-end, durée minimale R5-R7 | Remises, taxe, acompte R8-R12 |
| 3 | Annulation R13-R14 | Réservation sûre R9, R15 |

## Architecture choisie

| Classe | Rôle |
|---|---|
| `Base` | Ouvre les connexions SQLite |
| `Dates` | Valide et manipule les dates et nuits |
| `Disponibilite` | Compte les réservations/fermetures en conflit dans une requête; trouve aussi la prochaine arrivée libre |
| `Validation` | Valide les dates, les occupants, la capacité et l'existence du bungalow |
| `Tarification` | Calcule saison, minimum de séjour, prix de nuit, remises, taxe et acompte |
| `Sejours` | Assemble les contrôles du devis, réserve sous `BEGIN IMMEDIATE` et annule logiquement |

Les routes gardent la gestion HTTP dans `public/index.php`; les règles métier sont dans `src/`. L'annulation conserve l'enregistrement et remplit pénalité, remboursement et date; le reste dû est calculé à partir de la pénalité et du versement.

L'implémentation se limite à la partie A; la vérification de disponibilité est intégrée pour que le devis puisse respecter les demandes occupées. Les remises, la taxe, l'acompte et la réservation transactionnelle restent les tâches de la personne B.

## Cas limites repérés

| N° | Exigence | Cas limite | Décision prise | Comment vérifié |
|---|---|---|---|---|
| 1 | R1-R2 | Départ et arrivée le même jour | Pas de chevauchement : les bornes de fin sont exclusives | Tests Janvier (16 → 18) et bord de fermeture |
| 2 | R1 | 30 février ou date au format non canonique | Rejeter les dates qui ne sont pas de vraies dates `AAAA-MM-JJ` | `tests/regles.php` |
| 3 | R3 | Un enfant dans un bungalow de deux places | Une demi-place est arrondie vers le haut | Test capacité Ylang 2 adultes + 1 enfant |
| 4 | R7 | Séjour qui touche la haute saison ou Noël au jour près | Chaque nuit est testée; Noël prime avec 5 nuits minimum | Jeux d'essai documentés et tests de tarifs |
| 5 | R9-R10 | Client fidèle et remise de durée concurrente | Une seule remise; la plus forte gagne, durée en cas d'égalité | Devis de 7 nuits et test Faly |
| 6 | R11 | Séjour de plus de 7 nuits | Taxe limitée aux 7 premières nuits, enfants exclus | Devis F : 2 adultes × 2 000 × 7 = 28 000 Ar |
| 7 | R12 | Arrivée dans moins de 7 jours | Acompte égal au net, sinon 30 % arrondis au millier supérieur | Devis G du sujet et tests des montants |
| 8 | R14 | Haute saison déterminée par une nuit après l'arrivée | Les seuils doublés dépendent uniquement de la nuit d'arrivée | Annulation testée le 28 juillet pour une arrivée le 10 août |
| 9 | R15 | Deux connexions contrôlent avant d'insérer | `BEGIN IMMEDIATE` sérialise la vérification et l'insertion | `php concurrence.php` |

## Table de décision de l'annulation

| Jours avant l'arrivée | Hors haute saison | Haute saison |
|---|---|---|
| 14 jours ou plus / 28 ou plus | 0 % | 0 % |
| 7 à 13 / 14 à 27 | 30 % | 30 % |
| 2 à 6 / 4 à 13 | 70 % | 70 % |
| 0 à 1, arrivée dépassée / 0 à 3, arrivée dépassée | 100 % | 100 % |

## Réponses aux questions

1. Deux séjours [début1, fin1) et [début2, fin2) se chevauchent si et seulement si `début1 < fin2` **et** `début2 < fin1`. Les dates de départ sont exclusives.
2. Le bungalow peut être nettoyé après le départ du matin et remis au client qui arrive l'après-midi : aucune nuit n'est louée deux fois.
3. En C, la fidélité est applicable mais une remise de durée plus forte la remplace (elles ne se cumulent pas). En E, une nuit de haute saison rend la fidélité non applicable; elle n'entre donc pas dans la comparaison.
4. La taxe est plafonnée aux sept premières nuits : `2 adultes × 2 000 Ar × min(7, 14) = 28 000 Ar`.
5. Pour une arrivée le 14 juillet, 13 jours avant donne le palier 7-13 (30 %). Pour une arrivée en haute saison le 15 juillet, les seuils doublent : 13 jours tombe dans le palier 4-13 (70 %). Seule la nuit d'arrivée fixe la saison.
6. Une suppression effacerait notamment l'historique du séjour (client, bungalow et dates) et la trace financière (net, acompte, pénalité et remboursement), utiles à la gérante et au suivi de fidélité.
7. Sans verrou, A et B lisent toutes deux « libre », puis A insère et B insère : doublon. `BEGIN IMMEDIATE` obtient le verrou d'écriture avant le contrôle; B ne peut donc pas valider son état périmé et, après le commit de A, son nouveau contrôle constate l'occupation.

## Bogue le plus instructif

Après une réservation réussie, la page affichait encore le bouton de réservation. La réponse du devis gardait `reservable = true`, ce qui rendait l'action à nouveau visible. Le résultat est maintenant marqué non réservable après le `COMMIT`; le test de double réservation confirme aussi le refus côté serveur.

## Question bonus

Le déclencheur protège la base contre un `INSERT` direct concurrent avec un séjour confirmé déjà enregistré, mais ne remplace pas `BEGIN IMMEDIATE`: il ne couvre pas toute la séquence de validation (capacité, dates, fermeture et calcul du devis) et ne garantit pas que le devis et l'insertion reposent sur le même état. Il constitue une défense supplémentaire.

## Captures d'écran

- `captures/devis.png` : devis affichant les montants et le détail des nuits.
- `captures/refus.png` : refus d'indisponibilité.
- `captures/reservation.png` : confirmation et acompte enregistré.
- `captures/annulation.png` : pénalité, remboursement et reste dû après annulation.
