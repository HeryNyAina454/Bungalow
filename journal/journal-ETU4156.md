# Journal de bord individuel

**Nom et prénom :** ANDRIAFENOMANANA Hery Ny Aina
**Numéro étudiant :** ETU4156
**Binôme avec :** RATOVONDRAINY Davida Mamorisoa (ETU3944)

## Journal

| N° | Date et heure | Niveau | Tâche réalisée | Hash du commit | Jeu d'essai vérifié | Remarque |
|---|---|---|---|---|---|---|
| 1 | 18/12 13h51 | 1 | Validation des dates, adultes et capacité (R1, R3, R4) | `9fd3005` | Date invalide, arrivée passée, adultes absents, capacité dépassée | Tests unitaires et cas de l'énoncé |
| 2 | 18/12 13h51 | 2 | Saisons, week-end et séjour minimal (R5–R7) | `61aaba9` | 4 février : 180 000 Ar; 5 février : 216 000 Ar; 16 juillet : 324 000 Ar | Prix calculé nuit par nuit |
| 3 | 18/12 13h52 | 3 | Annulation logique et pénalités (R13–R14) | `384ab65` | Annulation à 7 jours et à 13 jours en haute saison | Vérification des montants et du statut |
| 4 | 18/12 14h49 | 1, 3 | Renforcement des contrôles et tests des bornes | `62ee058` | Compte d'enfants invalide, saisons et paliers d'annulation | Rejet des entrées non entières |

## Relectures croisées

| Niveau | Hash relu | Remarque faite à l'autre | Suite donnée (hash) |
|---|---|---|---|
| 1 | `42484a1` | Relecture assistée : R2 utilise des bornes strictes et ne compte que les réservations confirmées. Les tests de chevauchement et de départ/arrivée le même jour passent. À transmettre à Davida. | Aucune correction demandée à ce stade |
| 2 | `42484a1` | Relecture assistée : les calculs R8–R12 utilisent des entiers; les tests de remises, taxe et acompte passent. À transmettre à Davida. | Aucune correction demandée à ce stade |
| 3 | `42484a1`, tests/documentation `686e24a` | Relecture assistée : l'annulation est logique et la réservation utilise `BEGIN IMMEDIATE`; les tests métier et de concurrence passent. À transmettre à Davida. | Aucune correction demandée à ce stade |

## Étiquettes de fin de niveau existantes

| Niveau | Étiquette Git | Hash du commit visé |
|---|---|---|
| 1 | `niveau-1-ETU4156` | `9fd3005` |
| 2 | `niveau-2-ETU4156` | `61aaba9` |
| 3 | `niveau-3-ETU4156` | `62ee058` |
