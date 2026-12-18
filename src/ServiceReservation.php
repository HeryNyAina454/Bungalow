<?php
declare(strict_types=1);

namespace Bungalows;

use PDO;

final class ServiceReservation
{
    /** @return array{erreurs:list<string>, penalite?:int, remboursement?:int, reste_du?:int} */
    public static function annuler(PDO $db, int $id, string $jour): array
    {
        if (Dates::lire($jour) === null) {
            return ['erreurs' => ['La date d’annulation est invalide.']];
        }
        $requete = $db->prepare('SELECT * FROM reservation WHERE id = ?');
        $requete->execute([$id]);
        $reservation = $requete->fetch();
        if ($reservation === false) {
            return ['erreurs' => ['Réservation inconnue.']];
        }
        if ($reservation['statut'] !== 'CONFIRMEE') {
            return ['erreurs' => ['Cette réservation est déjà annulée.']];
        }
        if ($jour >= $reservation['depart']) {
            return ['erreurs' => ['Un séjour terminé ne peut pas être annulé.']];
        }

        $joursAvant = Dates::ecartJours($jour, $reservation['arrivee']);
        $hauteSaison = ReglesSejour::estHauteSaison($reservation['arrivee']);
        $pourcentage = $joursAvant < 0 ? 100 : match (true) {
            $hauteSaison && $joursAvant >= 28 => 0,
            $hauteSaison && $joursAvant >= 14 => 30,
            $hauteSaison && $joursAvant >= 4 => 70,
            !$hauteSaison && $joursAvant >= 14 => 0,
            !$hauteSaison && $joursAvant >= 7 => 30,
            !$hauteSaison && $joursAvant >= 2 => 70,
            default => 100,
        };
        $penalite = intdiv((int) $reservation['net'] * $pourcentage + 50, 100);
        $remboursement = max(0, (int) $reservation['verse'] - $penalite);
        $resteDu = max(0, $penalite - (int) $reservation['verse']);

        $update = $db->prepare(
            "UPDATE reservation
             SET statut = 'ANNULEE', penalite = ?, remboursement = ?, annulee_le = ?
             WHERE id = ? AND statut = 'CONFIRMEE'"
        );
        $update->execute([$penalite, $remboursement, $jour, $id]);
        if ($update->rowCount() !== 1) {
            return ['erreurs' => ['La réservation n’a pas pu être annulée.']];
        }
        return ['erreurs' => [], 'penalite' => $penalite, 'remboursement' => $remboursement, 'reste_du' => $resteDu];
    }

    /** @return list<string> */
    public static function erreursDisponibiliteEtDuree(PDO $db, array $demande): array
    {
        $erreurs = [];
        if (!Disponibilite::estLibre(
            $db,
            (int) $demande['id_bungalow'],
            (string) $demande['arrivee'],
            (string) $demande['depart']
        )) {
            $erreurs[] = 'Le bungalow n’est pas disponible pour ces dates.';
        }
        $minimum = ReglesSejour::nombreMinimalDeNuits($demande['arrivee'], $demande['depart']);
        $nombre = Dates::ecartJours($demande['arrivee'], $demande['depart']);
        if ($nombre < $minimum) {
            $erreurs[] = "Ce séjour nécessite au moins {$minimum} nuit(s).";
        }
        return $erreurs;
    }
}
