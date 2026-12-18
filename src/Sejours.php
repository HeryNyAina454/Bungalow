<?php
declare(strict_types=1);

namespace Bungalows;

use PDO;
use Throwable;

final class Sejours
{
    public static function devis(PDO $db, array $demande, string $jour, ?int $ignorer = null): array
    {
        $validation = Validation::verifier($db, $demande, $jour);
        $erreurs = $validation['erreurs'];
        $bungalow = $validation['bungalow'];

        if ($erreurs === []) {
            $nuits = Dates::nuits($demande['arrivee'], $demande['depart']);
            $minimum = Tarification::dureeMinimale($nuits);
            if (count($nuits) < $minimum) {
                $erreurs[] = "La durée minimale pour ces dates est de {$minimum} nuit(s).";
            }
            if (!Disponibilite::estLibre(
                $db,
                (int) $bungalow['id'],
                $demande['arrivee'],
                $demande['depart'],
                $ignorer
            )) {
                $erreurs[] = 'Le bungalow est indisponible pour ces dates.';
            }
        }

        if ($erreurs !== []) {
            return ['erreurs' => $erreurs, 'lignes' => [], 'detail' => [], 'reservable' => false];
        }

        $calcul = Tarification::calculer($db, $demande, $bungalow, $jour);
        return [
            'erreurs' => [],
            'lignes' => [
                ['Nombre de nuits', (string) $calcul['nuits']],
                ['Sous-total', $calcul['sous_total']],
                ['Remise', $calcul['type_remise'] . ' (' . $calcul['pourcentage_remise'] . ' %)'],
                ['Montant de la remise', $calcul['remise']],
                ['Net', $calcul['net']],
                ['Taxe de séjour (à payer sur place)', $calcul['taxe']],
                ['Total', $calcul['total']],
                ['Acompte à verser en ligne', $calcul['acompte']],
            ],
            'detail' => $calcul['detail'],
            'reservable' => true,
            'calcul' => $calcul,
        ];
    }

    public static function reserver(PDO $db, array $demande, string $jour): array
    {
        $ouverte = false;
        try {
            $db->exec('BEGIN IMMEDIATE');
            $ouverte = true;
            $resultat = self::devis($db, $demande, $jour);
            if (!$resultat['reservable']) {
                $db->exec('ROLLBACK');
                $ouverte = false;
                return $resultat;
            }

            $calcul = $resultat['calcul'];
            $requete = $db->prepare(
                "INSERT INTO reservation
                    (id_bungalow, nom_client, email, arrivee, depart, adultes, enfants,
                     statut, net, taxe, verse, cree_le)
                 VALUES
                    (:id_bungalow, :nom_client, :email, :arrivee, :depart, :adultes, :enfants,
                     'CONFIRMEE', :net, :taxe, :verse, :cree_le)"
            );
            $requete->execute([
                'id_bungalow' => $demande['id_bungalow'],
                'nom_client' => $demande['nom_client'],
                'email' => trim($demande['email']),
                'arrivee' => $demande['arrivee'],
                'depart' => $demande['depart'],
                'adultes' => $demande['adultes'],
                'enfants' => $demande['enfants'],
                'net' => $calcul['net'],
                'taxe' => $calcul['taxe'],
                'verse' => $calcul['acompte'],
                'cree_le' => $jour,
            ]);
            $id = (int) $db->lastInsertId();
            $db->exec('COMMIT');
            $ouverte = false;
            $resultat['reservation_id'] = $id;
            $resultat['reservable'] = false;
            return $resultat;
        } catch (Throwable $erreur) {
            if ($ouverte) {
                $db->exec('ROLLBACK');
            }
            throw $erreur;
        }
    }

    public static function annuler(PDO $db, int $id, string $jour): array
    {
        if (Dates::lire($jour) === null) {
            return ['ok' => false, 'message' => 'La date d’annulation est invalide.'];
        }

        $ouverte = false;
        try {
            $db->exec('BEGIN IMMEDIATE');
            $ouverte = true;
            $requete = $db->prepare('SELECT * FROM reservation WHERE id = :id');
            $requete->execute(['id' => $id]);
            $reservation = $requete->fetch();
            if (!$reservation) {
                $db->exec('ROLLBACK');
                $ouverte = false;
                return ['ok' => false, 'message' => 'Cette réservation est inconnue.'];
            }
            if ($reservation['statut'] === 'ANNULEE') {
                $db->exec('ROLLBACK');
                $ouverte = false;
                return ['ok' => false, 'message' => 'Cette réservation est déjà annulée.'];
            }
            if ($jour >= $reservation['depart']) {
                $db->exec('ROLLBACK');
                $ouverte = false;
                return ['ok' => false, 'message' => 'Un séjour terminé ne peut pas être annulé.'];
            }

            $joursAvant = Dates::ecartJours($jour, $reservation['arrivee']);
            $hauteSaison = Tarification::coefficientSaison($reservation['arrivee']) === 150;
            if ($hauteSaison) {
                $pourcentage = $joursAvant >= 28 ? 0 : ($joursAvant >= 14 ? 30 : ($joursAvant >= 4 ? 70 : 100));
            } else {
                $pourcentage = $joursAvant >= 14 ? 0 : ($joursAvant >= 7 ? 30 : ($joursAvant >= 2 ? 70 : 100));
            }
            $penalite = intdiv((int) $reservation['net'] * $pourcentage + 50, 100);
            $remboursement = max(0, (int) $reservation['verse'] - $penalite);
            $resteDu = max(0, $penalite - (int) $reservation['verse']);

            $miseAJour = $db->prepare(
                "UPDATE reservation
                 SET statut = 'ANNULEE', penalite = :penalite,
                     remboursement = :remboursement, annulee_le = :annulee_le
                 WHERE id = :id"
            );
            $miseAJour->execute([
                'penalite' => $penalite,
                'remboursement' => $remboursement,
                'annulee_le' => $jour,
                'id' => $id,
            ]);
            $db->exec('COMMIT');
            $ouverte = false;

            return [
                'ok' => true,
                'message' => "Réservation annulée. Pénalité : {$penalite} Ar; remboursement : {$remboursement} Ar; reste dû : {$resteDu} Ar.",
            ];
        } catch (Throwable $erreur) {
            if ($ouverte) {
                $db->exec('ROLLBACK');
            }
            throw $erreur;
        }
    }
}
