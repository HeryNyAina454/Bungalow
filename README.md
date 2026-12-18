# Bungalows de Nosy Be

Simulateur de réservation de bungalows à Nosy Be, réalisé avec Flight PHP et SQLite.
Les règles de gestion du TP figurent dans `tp-etudiant.md`.

## Démarrage

```bash
composer install
php -S localhost:8000 -t public    # puis ouvrir http://localhost:8000
```

La base SQLite `data/bungalows.sqlite` est créée au premier appel, à partir de `schema.sql` et `seed.sql`.
Pour repartir de zéro : supprimer ce fichier.

## Vérifications

```bash
php tests/regles.php
php concurrence.php
php tests/declencheur.php
```

Le deuxième script démontre la course sans verrou, puis le refus avec `BEGIN IMMEDIATE`.
Le troisième vérifie directement le déclencheur SQL bonus.

## Contenu

| Fichier | Rôle |
|---|---|
| `public/index.php` | Routes Flight pour le devis, la réservation, l'annulation et les dates libres |
| `app/views/accueil.php` | Formulaire, devis et historique des réservations |
| `src/Disponibilite.php` | Chevauchements, fermetures et recherche d'arrivée libre |
| `src/Validation.php` | Validité des demandes et capacité |
| `src/Tarification.php` | Saisons, remises, taxe et acompte |
| `src/Sejours.php` | Devis, transactions de réservation et annulation |
| `src/Base.php`, `src/Dates.php` | Connexion SQLite et outils de dates |
| `schema.sql`, `seed.sql` | Tables et données de démonstration |
| `bonus-declencheur.sql` | Protection SQL contre les chevauchements |
| `concurrence.php` | Démonstration du verrouillage des réservations |
| `tests/` | Vérifications des règles métier et du déclencheur |
| `NOTES.md` | Répartition, cas limites et réponses au sujet |

## Dépôt public

Le projet est hébergé sur un dépôt public (GitHub ou GitLab.com), un par binôme. Le dossier `journal/` y est envoyé avec le code, un journal par personne : poussez après chaque commit (`git push`), étiquettes comprises (`git push --tags`). La marche à suivre est dans `tp-etudiant.md`, section 1.3.
