# Journal d'usage de l'IA individuel

**Nom et prénom :** ANDRIAFENOMANANA Hery Ny Aina
**Numéro étudiant :** ETU4156
**Binôme avec :** RATOVONDRAINY Davida Mamorisoa (ETU3944)

## Journal

| N° | Heure | Outil et modèle | Demande (résumé en une phrase) | Réponse : gardée, modifiée ou rejetée | Vos modifications | Vérification faite (jeu d'essai, relecture) | Hash du commit |
|---|---|---|---|---|---|---|---|
| 1 | 13h51 | Copilot SDK, modèle fourni par VS Code | Implémenter la validation des dates, adultes et capacité (R1, R3, R4) | Gardée puis ajustée après vérification | J'ai choisi le périmètre A; l'assistant a produit l'implémentation et les tests | Cas de dates invalides, dates passées et capacité; `php tests/run.php` | `9fd3005` |
| 2 | 13h51 | Copilot SDK, modèle fourni par VS Code | Implémenter les saisons, majorations de week-end et séjour minimal (R5–R7) | Modifiée après vérification des bornes saisonnières | J'ai demandé la couverture de R5–R7; l'assistant a corrigé la haute saison de juillet à septembre | Prix du 4 février, 5 février et 16 juillet; tests des bornes | `61aaba9` |
| 3 | 13h52 | Copilot SDK, modèle fourni par VS Code | Implémenter l'annulation et les seuils haute saison (R13–R14) | Gardée puis vérifiée | L'assistant a écrit les règles et les tests; j'ai précisé que les intégrations vers `dev` et `main` seraient faites par moi | Pénalités hors saison et haute saison, remboursements et refus | `384ab65` |
| 4 | 14h49 | Copilot SDK, modèle fourni par VS Code | Auditer la partie A et renforcer les cas limites de validation et d'annulation | Gardée après correction | Revue des cas non entiers et ajout de tests de frontières | `php tests/run.php`, lint PHP et essais HTTP du devis | `62ee058` |
| 5 | 14h57 | Copilot SDK, modèle fourni par VS Code | Mettre les deux journaux au format des modèles fournis et demander une répartition 40 % / 60 % | Format gardé; pourcentage non retenu, car il n'est pas mesuré | J'ai fourni les modèles et demandé leur mise en forme; les contributions sont décrites par tâches plutôt que par un pourcentage inventé | Comparaison des champs et des journaux aux commits; relectures croisées signalées comme en attente | À renseigner après le commit |

## Bilan personnel

1. L'assistant a généré une grande partie du code et des tests de la partie A; j'ai défini le périmètre et les consignes de livraison.
2. Les vérifications effectuées couvrent les bornes de saisons, la capacité et les paliers d'annulation.
3. À confirmer par moi : je peux expliquer les règles R1, R3–R7 et R13–R14 sans l'assistant.

## Déclaration

- [ ] Ce journal est complet : tous les usages de l'IA qui ont influencé mon travail y figurent.
- [ ] Je peux expliquer l'ensemble du code livré.
