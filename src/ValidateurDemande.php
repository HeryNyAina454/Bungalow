<?php
declare(strict_types=1);

namespace Bungalows;

use PDO;

final class ValidateurDemande
{
    /**
     * @return array{erreurs: list<string>, bungalow: array<string, mixed>|null}
     */
    public static function valider(PDO $db, array $demande, string $jour): array
    {
        $arrivee = (string) ($demande['arrivee'] ?? '');
        $depart = (string) ($demande['depart'] ?? '');

        if (Dates::lire($arrivee) === null || Dates::lire($depart) === null) {
            return ['erreurs' => ['Les dates doivent être de vraies dates au format AAAA-MM-JJ.'], 'bungalow' => null];
        }
        if (Dates::lire($jour) === null) {
            return ['erreurs' => ['La date du jour (simulation) est invalide.'], 'bungalow' => null];
        }

        $erreurs = [];
        $adultes = (int) ($demande['adultes'] ?? 0);
        $enfants = (int) ($demande['enfants'] ?? 0);

        if ($arrivee < $jour) {
            $erreurs[] = "L'arrivée ne peut pas être dans le passé.";
        }
        if ($depart <= $arrivee) {
            $erreurs[] = 'Le départ doit être strictement après l’arrivée.';
        } else {
            $nuits = Dates::ecartJours($arrivee, $depart);
            if ($nuits > 30) {
                $erreurs[] = 'Un séjour ne peut pas dépasser 30 nuits.';
            }
        }
        if ($adultes < 1) {
            $erreurs[] = 'Le séjour doit comprendre au moins un adulte.';
        }
        if ($enfants < 0 || $adultes < 0) {
            $erreurs[] = 'Le nombre de personnes ne peut pas être négatif.';
        }

        $requete = $db->prepare('SELECT id, nom, capacite, prix_base FROM bungalow WHERE id = ?');
        $requete->execute([(int) ($demande['id_bungalow'] ?? 0)]);
        $bungalow = $requete->fetch();
        if ($bungalow === false) {
            $erreurs[] = 'Le bungalow demandé n’existe pas.';
            return ['erreurs' => $erreurs, 'bungalow' => null];
        }

        if ($adultes >= 0 && $enfants >= 0) {
            $places = $adultes + intdiv($enfants + 1, 2);
            if ($places > (int) $bungalow['capacite']) {
                $erreurs[] = 'La capacité du bungalow est dépassée.';
            }
        }

        return ['erreurs' => $erreurs, 'bungalow' => $bungalow];
    }
}
