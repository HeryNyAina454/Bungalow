# Journal d'usage de l'IA individuel

**Nom et prénom :** ANDRIAFENOMANANA Hery Ny Aina
**Numéro étudiant :** ETU4156
**Binôme avec :** RATOVONDRAINY Davida Mamorisoa (ETU3944)

## Règle

L'usage d'un assistant IA est **autorisé, à condition de le déclarer** dans ce journal. Vous restez responsable du code livré : vous devez pouvoir l'expliquer et le modifier en séance.

À déclarer : chaque échange qui a influencé le code, les jeux d'essai, la table de décision, les notes ou les réponses aux questions. Une ligne par échange important (pas par message). Si vous n'avez pas utilisé d'IA, écrivez-le en une phrase dans la section « Journal ».

## Mode d'emploi

Copiez ce modèle sous le nom `journal-ia-ETU` suivi de **votre** numéro, par exemple `journal/journal-ia-ETU1234.md`. Chaque personne du binôme tient son propre fichier. Validez-le et poussez-le avec le reste (`git push`) : il fait partie du dépôt public.

## Journal

| N° | Heure | Outil et modèle | Demande (résumé en une phrase) | Réponse : gardée, modifiée ou rejetée | Vos modifications | Vérification faite (jeu d'essai, relecture) | Hash du commit |
|---|---|---|---|---|---|---|---|
| 1 | 18/12/2026 | Copilot SDK, modèle fourni par VS Code | Lire le sujet, implémenter ma partie A et livrer sur `Hery` issue de `dev` | Gardée et vérifiée contre le sujet | Implémentation de R1, R3–R7 et R13–R14; disponibilité intégrée pour utiliser le devis; tâches B laissées de côté | `php tests/run.php`, lint PHP et essais HTTP du devis et de l'annulation | `9fd3005`, `61aaba9`, `384ab65` |
| 2 | 18/12/2026 | Copilot SDK, modèle fourni par VS Code | Auditer complètement la partie A et vérifier les limites de dates, saisons et annulations | Gardée après correction d’un cas invalide | Refus des nombres d’occupants non entiers et gestion sûre des très grands nombres; tests de frontières ajoutés | Suite `php tests/run.php`, lint PHP et essais HTTP de refus/acceptation | `62ee058` |

## Bilan personnel (trois à cinq lignes)

1. Une première version du calcul saisonnier oubliait la haute saison de juillet à septembre; l'écart avec R5 a été repéré et corrigé avec le test du 16 juillet.
2. Les intervalles de séjour sont semi-ouverts : le départ n'est pas une nuit, donc départ et arrivée le même jour ne se chevauchent pas.
3. R14 dépend uniquement de la nuit d'arrivée : en haute saison, les seuils de pénalité sont doublés.

## Déclaration

- [ ] Ce journal est complet : tous les usages de l'IA qui ont influencé mon travail y figurent.
- [ ] Je peux expliquer l'ensemble du code livré.
