<?php
declare(strict_types=1);

namespace Bungalows;

final class ReglesSejour
{
    public static function coefficientSaison(string $nuit): int
    {
        $moisJour = substr($nuit, 5);
        if ($moisJour >= '07-15' && $moisJour <= '09-15') {
            return 150;
        }
        if ($moisJour >= '12-15' || $moisJour <= '01-05') {
            return 150;
        }
        if (($moisJour >= '05-01' && $moisJour <= '07-14')
            || ($moisJour >= '09-16' && $moisJour <= '11-30')) {
            return 120;
        }
        return 100;
    }

    public static function estHauteSaison(string $nuit): bool
    {
        return self::coefficientSaison($nuit) === 150;
    }

    public static function prixNuit(int $prixBase, string $nuit): int
    {
        $coefficientWeekEnd = in_array(Dates::lire($nuit)->format('N'), ['5', '6'], true) ? 120 : 100;
        $numerateur = $prixBase * self::coefficientSaison($nuit) * $coefficientWeekEnd;
        return intdiv($numerateur + 5000, 10000);
    }

    public static function nombreMinimalDeNuits(string $arrivee, string $depart): int
    {
        $minimum = 1;
        foreach (Dates::nuits($arrivee, $depart) as $nuit) {
            $moisJour = substr($nuit, 5);
            if ($moisJour >= '12-24' || $moisJour <= '01-01') {
                return 5;
            }
            if (self::estHauteSaison($nuit)) {
                $minimum = 3;
            }
        }
        return $minimum;
    }
}
