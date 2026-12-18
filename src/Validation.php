<?php
declare(strict_types=1);

namespace Bungalows;

use PDO;

final class Validation
{
    public static function verifier(PDO $db, array $demande, string $jour): array
    {
        $arrivee = Dates::lire((string) ($demande['arrivee'] ?? ''));
        $depart = Dates::lire((string) ($demande['depart'] ?? ''));
        if ($arrivee === null || $depart === null) {
            return ['erreurs' => ['Les dates doivent être de vraies dates au format AAAA-MM-JJ.'], 'bungalow' => null];
        }
        if (Dates::lire($jour) === null) {
            return ['erreurs' => ['La date du jour (simulation) est invalide.'], 'bungalow' => null];
        }

        $erreurs = [];
        $dateArrivee = $arrivee->format('Y-m-d');
        $dateDepart = $depart->format('Y-m-d');
        if ($dateArrivee < $jour) {
            $erreurs[] = "L'arrivée ne peut pas être dans le passé.";
        }
        if ($dateDepart <= $dateArrivee) {
            $erreurs[] = 'Le départ doit être strictement après l’arrivée.';
        } elseif (Dates::ecartJours($dateArrivee, $dateDepart) > 30) {
            $erreurs[] = 'Un séjour ne peut pas dépasser 30 nuits.';
        }

        $adultes = (int) ($demande['adultes'] ?? 0);
        $enfants = (int) ($demande['enfants'] ?? 0);
        if ($adultes < 1) {
            $erreurs[] = 'Le séjour doit comprendre au moins un adulte.';
        }
        if ($enfants < 0) {
            $erreurs[] = 'Le nombre d’enfants ne peut pas être négatif.';
        }

        $requete = $db->prepare('SELECT * FROM bungalow WHERE id = :id');
        $requete->execute(['id' => (int) ($demande['id_bungalow'] ?? 0)]);
        $bungalow = $requete->fetch() ?: null;
        if ($bungalow === null) {
            $erreurs[] = 'Le bungalow demandé n’existe pas.';
        } elseif ($adultes >= 0 && $enfants >= 0) {
            $places = $adultes + intdiv($enfants + 1, 2);
            if ($places > (int) $bungalow['capacite']) {
                $erreurs[] = 'La capacité du bungalow est dépassée.';
            }
        }

        return ['erreurs' => $erreurs, 'bungalow' => $bungalow];
    }
}
