<?php
declare(strict_types=1);

namespace Bungalows;

use InvalidArgumentException;
use PDO;

final class Disponibilite
{
    public static function estLibre(
        PDO $db,
        int $idBungalow,
        string $arrivee,
        string $depart,
        ?int $ignorerReservation = null
    ): bool {
        $sql = <<<'SQL'
            SELECT COUNT(*)
            FROM (
                SELECT 1
                FROM reservation
                WHERE id_bungalow = :id_reservation
                  AND statut = 'CONFIRMEE'
                  AND arrivee < :depart_reservation
                  AND depart > :arrivee_reservation
                  AND (:ignorer IS NULL OR id <> :ignorer)
                UNION ALL
                SELECT 1
                FROM fermeture
                WHERE id_bungalow = :id_fermeture
                  AND debut < :depart_fermeture
                  AND fin > :arrivee_fermeture
            )
            SQL;
        $requete = $db->prepare($sql);
        $requete->execute([
            'id_reservation' => $idBungalow,
            'depart_reservation' => $depart,
            'arrivee_reservation' => $arrivee,
            'ignorer' => $ignorerReservation,
            'id_fermeture' => $idBungalow,
            'depart_fermeture' => $depart,
            'arrivee_fermeture' => $arrivee,
        ]);

        return (int) $requete->fetchColumn() === 0;
    }

    public static function prochaineArriveeLibre(PDO $db, int $idBungalow, string $debut, int $nuits): ?string
    {
        if (Dates::lire($debut) === null) {
            throw new InvalidArgumentException('La date de début de recherche est invalide.');
        }
        if ($nuits < 1 || $nuits > 30) {
            throw new InvalidArgumentException('Le nombre de nuits doit être compris entre 1 et 30.');
        }
        $requete = $db->prepare('SELECT 1 FROM bungalow WHERE id = :id');
        $requete->execute(['id' => $idBungalow]);
        if ($requete->fetchColumn() === false) {
            throw new InvalidArgumentException('Le bungalow demandé n’existe pas.');
        }

        for ($jour = 0; $jour <= 365; $jour++) {
            $arrivee = Dates::ajouter($debut, $jour);
            $depart = Dates::ajouter($arrivee, $nuits);
            if (self::estLibre($db, $idBungalow, $arrivee, $depart)) {
                return $arrivee;
            }
        }
        return null;
    }
}
