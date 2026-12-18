# Journal de bord individuel

**Nom et prénom :** RATOVONDRAINY Davida Mamorisoa
**Numéro étudiant :** ETU3944
**Binôme avec :**  ANDRIAFENOMANANA Hery Ny Aina (ETU4156)

## Mode d'emploi

1. Copiez ce modèle sous le nom `journal-ETU` suivi de **votre** numéro, par exemple `journal/journal-ETU1234.md`. Chaque personne du binôme tient **son propre** journal : deux fichiers, aucun conflit à la fusion.
2. Remplissez-le **au fil du travail**, une ligne par commit important (au moins un par tâche, et un par relecture croisée).
3. Le hash s'obtient avec `git log --oneline` : recopiez les 7 premiers caractères du commit qui contient le travail décrit. Il n'est connu qu'après le commit : ajoutez-le au journal, puis validez le journal dans le commit suivant.
4. Validez et poussez le fichier avec le reste (`git push`) : il fait partie du dépôt public.

Messages de commit : une phrase courte en français, à l'infinitif ou au nom. Exemple : `Ajout du contrôle de capacité`.

## Journal

| N° | Date et heure | Niveau | Tâche réalisée | Hash du commit | Jeu d'essai vérifié | Remarque |
|---|---|---|---|---|---|---|
| 1 | 18/12/2026 13h56 | 1 | Disponibilité et validation des demandes (R1-R4) | `42484a1` | Tests de chevauchement, fermeture, dates et capacité; refus HTTP du 30 février | Bornes exclusives vérifiées |
| 2 | 18/12/2026 13h56 | 2 | Calcul du devis, saisons, remises, taxe et acompte (R5-R12) | `42484a1` | Jeux A, B, C, D, F, G et H | Montants comparés aux résultats attendus |
| 3 | 18/12/2026 13h56 | 3 | Réservation transactionnelle et annulation (R13-R15) | `42484a1` | Annulation normale/haute saison et `php concurrence.php` | `BEGIN IMMEDIATE` testé avec deux connexions |
| 4 | 18/12/2026 13h57 | Bonus | Tests, notes, déclencheur SQL et captures | `686e24a` | `php tests/regles.php`, `php tests/declencheur.php` | Quatre captures ajoutées dans `captures/` |
| 5 | 18/12/2026 14h43 | Journaux | Correction des colonnes du journal IA | `9f432aa` | Ligne du tableau vérifiée à 8 colonnes | Alignement rétabli avec les en-têtes |

## Relectures croisées

À la fin de chaque niveau, relisez le code de votre binôme et notez ici une remarque.

| Niveau | Hash relu | Remarque faite à l'autre | Suite donnée (hash) |
|---|---|---|---|
| 1 | À compléter | Relecture croisée avec Hery à effectuer | |
| 2 | À compléter | Relecture croisée avec Hery à effectuer | |
| 3 | À compléter | Relecture croisée avec Hery à effectuer | |

## Étiquettes de fin de niveau posées par moi

| Niveau | Étiquette Git | Hash |
|---|---|---|
| 1 | `niveau-1` | `42484a1` |
| 2 | `niveau-2` | `686e24a` |
| 3 | `niveau-3` | `686e24a` |
