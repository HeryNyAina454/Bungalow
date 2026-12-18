<?php
declare(strict_types=1);

namespace Bungalows;

use PDO;

final class Tarification
{
    public static function coefficientSaison(string $date): int
    {
        $moisJour = substr($date, 5);
        if (($moisJour >= '07-15' && $moisJour <= '09-15')
            || $moisJour >= '12-15'
            || $moisJour <= '01-05') {
            return 150;
        }
        if (($moisJour >= '05-01' && $moisJour <= '07-14')
            || ($moisJour >= '09-16' && $moisJour <= '11-30')) {
            return 120;
        }
        return 100;
    }

    public static function dureeMinimale(array $nuits): int
    {
        $hauteSaison = false;
        foreach ($nuits as $nuit) {
            $moisJour = substr($nuit, 5);
            if (($moisJour >= '12-24') || ($moisJour <= '01-01')) {
                return 5;
            }
            if (self::coefficientSaison($nuit) === 150) {
                $hauteSaison = true;
            }
        }
        return $hauteSaison ? 3 : 1;
    }

    public static function calculer(PDO $db, array $demande, array $bungalow, string $jour): array
    {
        $nuits = Dates::nuits($demande['arrivee'], $demande['depart']);
        $detail = [];
        $sousTotal = 0;
        $hauteSaison = false;
        foreach ($nuits as $nuit) {
            $saison = self::coefficientSaison($nuit);
            $hauteSaison = $hauteSaison || $saison === 150;
            $weekEnd = in_array(Dates::lire($nuit)->format('N'), ['5', '6'], true) ? 120 : 100;
            $prix = intdiv(((int) $bungalow['prix_base'] * $saison * $weekEnd) + 5000, 10000);
            $detail[] = [$nuit, $prix];
            $sousTotal += $prix;
        }

        $nuitsTotal = count($nuits);
        $remiseDuree = $nuitsTotal >= 14 ? 15 : ($nuitsTotal >= 7 ? 10 : 0);
        $remiseFidelite = 0;
        if (!$hauteSaison) {
            $email = strtolower(trim((string) $demande['email']));
            $requete = $db->prepare(
                "SELECT COUNT(*) FROM reservation
                 WHERE statut = 'CONFIRMEE'
                   AND depart <= :jour
                   AND LOWER(TRIM(email)) = :email"
            );
            $requete->execute(['jour' => $jour, 'email' => $email]);
            $sejoursTermines = (int) $requete->fetchColumn();
            $remiseFidelite = $sejoursTermines >= 5 ? 8 : ($sejoursTermines >= 2 ? 5 : 0);
        }

        if ($remiseDuree >= $remiseFidelite && $remiseDuree > 0) {
            $pourcentageRemise = $remiseDuree;
            $typeRemise = 'longue durée';
        } elseif ($remiseFidelite > 0) {
            $pourcentageRemise = $remiseFidelite;
            $typeRemise = 'fidélité';
        } else {
            $pourcentageRemise = 0;
            $typeRemise = 'aucune';
        }
        $montantRemise = intdiv($sousTotal * $pourcentageRemise + 50, 100);
        $net = $sousTotal - $montantRemise;
        $taxe = (int) $demande['adultes'] * 2000 * min(7, $nuitsTotal);
        $total = $net + $taxe;
        $acompte = Dates::ecartJours($jour, $demande['arrivee']) < 7
            ? $net
            : min($net, intdiv($net * 30 + 99999, 100000) * 1000);

        return [
            'nuits' => $nuitsTotal,
            'sous_total' => $sousTotal,
            'pourcentage_remise' => $pourcentageRemise,
            'type_remise' => $typeRemise,
            'remise' => $montantRemise,
            'net' => $net,
            'taxe' => $taxe,
            'total' => $total,
            'acompte' => $acompte,
            'detail' => $detail,
        ];
    }
}
