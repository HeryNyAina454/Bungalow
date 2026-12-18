# Bungalows de Nosy Be

Simulateur de réservation du TP Flight PHP. Le cahier des charges et les jeux d'essai sont décrits dans `tp-etudiant.md`.

## Démarrage

```bash
composer install
php -S localhost:8000 -t public    # puis ouvrir http://localhost:8000
```

La base SQLite `data/bungalows.sqlite` est créée au premier appel, à partir de `schema.sql` et `seed.sql`.
Pour repartir de zéro : supprimer ce fichier.

## Tests

```bash
php tests/run.php
```

## Contenu

| Fichier | Rôle |
|---|---|
| `public/index.php` | Routes Flight pour le devis et l'annulation |
| `app/views/accueil.php` | Page unique |
| `src/Base.php` | Connexion SQLite |
| `src/Dates.php` | Petits outils de dates |
| `src/ValidateurDemande.php` | Validation des dates et des occupants |
| `src/ReglesSejour.php` | Saisons, prix des nuits et durée minimale |
| `src/Disponibilite.php` | Vérification SQL des réservations et fermetures |
| `src/CalculateurDevis.php` | Prix des nuits et sous-total saisonnier |
| `src/ServiceReservation.php` | Annulation logique et calcul de pénalité |
| `schema.sql`, `seed.sql` | Tables et données de démonstration |
| `NOTES.md` | Notes du binôme, à compléter |
| `journal/` | Journaux individuels du binôme |

## Dépôt public

Le projet est hébergé sur un dépôt public (GitHub ou GitLab.com), un par binôme. Le dossier `journal/` y est envoyé avec le code, un journal par personne : poussez après chaque commit (`git push`), étiquettes comprises (`git push --tags`). La marche à suivre est dans `tp-etudiant.md`, section 1.3.
