<?php
declare(strict_types=1);

namespace Bungalows;

use PDO;

final class Disponibilite
{
    public static function estLibre(PDO $db, int $idBungalow, string $arrivee, string $depart, ?int $ignorerId = null): bool
    {
        $requete = $db->prepare(
            "SELECT
                (SELECT COUNT(*) FROM reservation
                 WHERE id_bungalow = ? AND statut = 'CONFIRMEE'
                   AND arrivee < ? AND depart > ? AND (? IS NULL OR id <> ?))
                +
                (SELECT COUNT(*) FROM fermeture
                 WHERE id_bungalow = ? AND debut < ? AND fin > ?) AS conflits"
        );
        $requete->execute([
            $idBungalow, $depart, $arrivee, $ignorerId, $ignorerId,
            $idBungalow, $depart, $arrivee,
        ]);
        return (int) $requete->fetchColumn() === 0;
    }
}
