<?php
declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use Bungalows\Base;
use Bungalows\Disponibilite;
use Bungalows\Sejours;

function verifier(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

function demande(array $champs = []): array
{
    return $champs + [
        'id_bungalow' => 2,
        'nom_client' => 'Client de test',
        'email' => 'inconnu@exemple.mg',
        'arrivee' => '2027-02-04',
        'depart' => '2027-02-07',
        'adultes' => 2,
        'enfants' => 0,
    ];
}

$db = Base::enMemoire();
$db->exec(file_get_contents(__DIR__ . '/../seed.sql'));

verifier(!Disponibilite::estLibre($db, 1, '2027-01-13', '2027-01-15'), 'Une nuit commune doit bloquer.');
verifier(Disponibilite::estLibre($db, 1, '2027-01-16', '2027-01-18'), 'Départ et arrivée le même jour doivent être permis.');
verifier(
    Disponibilite::estLibre($db, 1, '2027-01-10', '2027-01-14', 3),
    'La disponibilité doit pouvoir ignorer une réservation précise.'
);
verifier(!Disponibilite::estLibre($db, 2, '2027-03-02', '2027-03-04'), 'Une fermeture doit bloquer.');
verifier(Disponibilite::estLibre($db, 2, '2027-02-27', '2027-03-01'), 'Un départ le jour de la fermeture doit être permis.');
verifier(
    Disponibilite::prochaineArriveeLibre($db, 2, '2027-02-27', 3) === '2027-03-08',
    'La recherche doit sauter la fermeture et trouver la première période libre.'
);

$dateInvalide = Sejours::devis($db, demande(['arrivee' => '2027-02-30']), '2026-12-18');
verifier(count($dateInvalide['erreurs']) === 1, 'Une date invalide doit produire le refus seul.');
$departInvalide = Sejours::devis($db, demande(['arrivee' => '2027-02-04', 'depart' => '2027-02-04']), '2026-12-18');
verifier(in_array('Le départ doit être strictement après l’arrivée.', $departInvalide['erreurs'], true), 'Un départ égal à l’arrivée doit être refusé.');
$sejourLong = Sejours::devis($db, demande(['arrivee' => '2027-02-04', 'depart' => '2027-03-07']), '2026-12-18');
verifier(in_array('Un séjour ne peut pas dépasser 30 nuits.', $sejourLong['erreurs'], true), 'Un séjour de plus de 30 nuits doit être refusé.');
$arriveePasse = Sejours::devis($db, demande(['arrivee' => '2026-12-17', 'depart' => '2026-12-20']), '2026-12-18');
verifier(in_array("L'arrivée ne peut pas être dans le passé.", $arriveePasse['erreurs'], true), 'Une arrivée passée doit être refusée.');
$capacite = Sejours::devis($db, demande(['id_bungalow' => 1, 'enfants' => 1]), '2026-12-18');
verifier(in_array('La capacité du bungalow est dépassée.', $capacite['erreurs'], true), 'La demi-place enfant doit être arrondie vers le haut.');
$capaciteJuste = Sejours::devis($db, demande(['enfants' => 4]), '2026-12-18');
verifier($capaciteJuste['reservable'], 'Deux enfants doivent occuper une place chacun dans un bungalow de quatre places.');
$adulteAbsent = Sejours::devis($db, demande(['adultes' => 0, 'enfants' => 1]), '2026-12-18');
verifier(in_array('Le séjour doit comprendre au moins un adulte.', $adulteAbsent['erreurs'], true), 'Au moins un adulte est obligatoire.');
$bungalowInconnu = Sejours::devis($db, demande(['id_bungalow' => 999]), '2026-12-18');
verifier(!$bungalowInconnu['reservable'], 'Un bungalow inexistant doit être refusé.');
$noelCourt = Sejours::devis($db, demande([
    'arrivee' => '2027-12-24',
    'depart' => '2027-12-27',
]), '2026-12-18');
verifier(!$noelCourt['reservable'], 'Noël doit imposer au moins cinq nuits.');
$hauteSaisonCourte = Sejours::devis($db, demande([
    'arrivee' => '2027-07-14',
    'depart' => '2027-07-16',
]), '2026-12-18');
verifier(!$hauteSaisonCourte['reservable'], 'Une nuit de haute saison doit imposer trois nuits minimum.');

$devisA = Sejours::devis($db, demande(), '2026-12-18');
verifier($devisA['reservable'], 'Le séjour de trois nuits doit être réservable.');
verifier($devisA['calcul']['sous_total'] === 612000, 'Le détail des nuits/week-ends est incorrect.');
verifier($devisA['calcul']['taxe'] === 12000 && $devisA['calcul']['acompte'] === 184000, 'Taxe ou acompte incorrect.');

$devisB = Sejours::devis($db, demande([
    'arrivee' => '2027-02-08',
    'depart' => '2027-02-15',
]), '2026-12-18');
verifier($devisB['calcul']['remise'] === 133200 && $devisB['calcul']['net'] === 1198800, 'La remise de durée est incorrecte.');
$devisC = Sejours::devis($db, demande([
    'arrivee' => '2027-02-08',
    'depart' => '2027-02-15',
    'email' => 'faly@exemple.mg',
]), '2026-12-18');
verifier($devisC['calcul']['type_remise'] === 'longue durée', 'La remise de durée doit remplacer une remise de fidélité moins forte.');

$devisFidelite = Sejours::devis($db, demande([
    'arrivee' => '2027-02-08',
    'depart' => '2027-02-13',
    'email' => ' FALY@EXEMPLE.MG ',
    'adultes' => 3,
    'enfants' => 1,
]), '2026-12-18');
verifier($devisFidelite['calcul']['pourcentage_remise'] === 8, 'La fidélité doit ignorer la casse et les espaces.');
verifier($devisFidelite['calcul']['taxe'] === 30000, 'La taxe doit compter les adultes uniquement.');
$devisRakoto = Sejours::devis($db, demande([
    'arrivee' => '2027-02-08',
    'depart' => '2027-02-13',
    'email' => ' RAKOTO@EXEMPLE.MG ',
]), '2026-12-18');
verifier($devisRakoto['calcul']['pourcentage_remise'] === 5, 'Deux séjours terminés doivent ouvrir droit à 5 % de fidélité.');
$devisHauteSaison = Sejours::devis($db, demande([
    'arrivee' => '2027-07-13',
    'depart' => '2027-07-18',
    'email' => 'faly@exemple.mg',
]), '2026-12-18');
verifier($devisHauteSaison['calcul']['pourcentage_remise'] === 0, 'La fidélité ne s’applique pas si une nuit est en haute saison.');

$annulationDb = Base::enMemoire();
$annulationDb->exec(file_get_contents(__DIR__ . '/../seed.sql'));
$annulation = Sejours::annuler($annulationDb, 3, '2027-01-03');
verifier($annulation['ok'] && str_contains($annulation['message'], '136800 Ar'), 'La pénalité hors haute saison est incorrecte.');
verifier(Disponibilite::estLibre($annulationDb, 1, '2027-01-10', '2027-01-14'), 'Une réservation annulée ne doit plus bloquer.');
$annulationDouble = Sejours::annuler($annulationDb, 3, '2027-01-03');
verifier(!$annulationDouble['ok'], 'Une deuxième annulation doit être refusée.');

$reservationDb = Base::enMemoire();
$reservationDb->exec(file_get_contents(__DIR__ . '/../seed.sql'));
$nouvelle = demande(['arrivee' => '2027-02-10', 'depart' => '2027-02-13']);
$premiere = Sejours::reserver($reservationDb, $nouvelle, '2026-12-18');
$seconde = Sejours::reserver($reservationDb, $nouvelle, '2026-12-18');
verifier(isset($premiere['reservation_id']) && !$seconde['reservable'], 'La deuxième réservation identique doit être refusée.');

$devisF = Sejours::devis($db, demande([
    'id_bungalow' => 3,
    'arrivee' => '2027-03-01',
    'depart' => '2027-03-15',
]), '2026-12-18');
verifier(
    $devisF['calcul']['sous_total'] === 3700000
    && $devisF['calcul']['remise'] === 555000
    && $devisF['calcul']['taxe'] === 28000
    && $devisF['calcul']['acompte'] === 944000,
    'Le séjour de 14 nuits doit appliquer les plafonds de taxe et les arrondis attendus.'
);
$devisUrgent = Sejours::devis($db, demande([
    'id_bungalow' => 3,
    'arrivee' => '2027-03-01',
    'depart' => '2027-03-11',
]), '2027-02-26');
verifier($devisUrgent['calcul']['acompte'] === $devisUrgent['calcul']['net'], 'À moins de sept jours, le net entier est dû.');
$devisNouvelAn = Sejours::devis($db, demande([
    'arrivee' => '2027-12-28',
    'depart' => '2028-01-03',
    'enfants' => 2,
]), '2026-12-18');
verifier(
    $devisNouvelAn['calcul']['sous_total'] === 1728000
    && $devisNouvelAn['calcul']['taxe'] === 24000
    && $devisNouvelAn['calcul']['acompte'] === 519000,
    'Le calcul des nuits de fin d’année ou l’exonération des enfants est incorrect.'
);

$hauteSaisonDb = Base::enMemoire();
$hauteSaisonDb->exec(file_get_contents(__DIR__ . '/../seed.sql'));
$reservationHaute = Sejours::reserver($hauteSaisonDb, demande([
    'arrivee' => '2027-08-10',
    'depart' => '2027-08-15',
]), '2026-12-18');
verifier($reservationHaute['calcul']['net'] === 1458000, 'Le tarif de haute saison est incorrect.');
$annulationHaute = Sejours::annuler(
    $hauteSaisonDb,
    $reservationHaute['reservation_id'],
    '2027-07-28'
);
verifier(str_contains($annulationHaute['message'], '1020600 Ar'), 'Les seuils doublés de haute saison sont incorrects.');

$sejourRecree = Sejours::reserver(
    $annulationDb,
    demande([
        'id_bungalow' => 1,
        'arrivee' => '2027-01-10',
        'depart' => '2027-01-14',
        'email' => 'nouveau@exemple.mg',
    ]),
    '2027-01-03'
);
verifier(isset($sejourRecree['reservation_id']), 'Un séjour annulé doit pouvoir être réservé à nouveau.');

echo "Tous les tests des règles métier sont réussis.\n";
