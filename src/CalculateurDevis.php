<?php
declare(strict_types=1);

namespace Bungalows;

final class CalculateurDevis
{
    /** @return array{nuits:int, sous_total:int, detail:list<array{0:string,1:int}>} */
    public static function calculer(array $demande, array $bungalow): array
    {
        $detail = [];
        $sousTotal = 0;
        foreach (Dates::nuits($demande['arrivee'], $demande['depart']) as $nuit) {
            $prix = ReglesSejour::prixNuit((int) $bungalow['prix_base'], $nuit);
            $detail[] = [$nuit, $prix];
            $sousTotal += $prix;
        }

        return [
            'nuits' => count($detail),
            'sous_total' => $sousTotal,
            'detail' => $detail,
        ];
    }
}
