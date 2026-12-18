<?php
declare(strict_types=1);

use Bungalows\Base;
use Bungalows\CalculateurDevis;
use Bungalows\Dates;
use Bungalows\Disponibilite;
use Bungalows\ReglesSejour;
use Bungalows\ServiceReservation;
use Bungalows\ValidateurDemande;

spl_autoload_register(static function (string $class): void {
    $prefix = 'Bungalows\\';
    if (str_starts_with($class, $prefix)) {
        require dirname(__DIR__) . '/src/' . substr($class, strlen($prefix)) . '.php';
    }
});

function verifier(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

$db = Base::enMemoire();
$db->exec("INSERT INTO bungalow (id, nom, capacite, prix_base) VALUES
    (1, 'Ylang', 2, 120000), (2, 'Vanille', 4, 180000), (3, 'Baobab', 6, 250000)");
$db->exec("INSERT INTO fermeture (id_bungalow, debut, fin) VALUES (2, '2027-03-01', '2027-03-08')");
$db->exec("INSERT INTO reservation
    (id_bungalow, nom_client, email, arrivee, depart, adultes, enfants, net, taxe, verse, cree_le)
    VALUES (1, 'Rasoa', 'rasoa@exemple.mg', '2027-01-14', '2027-01-16', 2, 0, 100000, 8000, 30000, '2026-12-01')");

$invalid = ValidateurDemande::valider($db, [
    'id_bungalow' => 1, 'arrivee' => '2027-02-30', 'depart' => '2027-03-02',
    'adultes' => 0, 'enfants' => 5,
], '2026-12-18');
verifier(count($invalid['erreurs']) === 1, 'Une date invalide doit produire le refus unique.');

$capacity = ValidateurDemande::valider($db, [
    'id_bungalow' => 2, 'arrivee' => '2027-02-10', 'depart' => '2027-02-13',
    'adultes' => 2, 'enfants' => 5,
], '2026-12-18');
verifier(in_array('La capacité du bungalow est dépassée.', $capacity['erreurs'], true), 'La capacité doit arrondir les enfants vers le haut par paires.');
$capacityOk = ValidateurDemande::valider($db, [
    'id_bungalow' => 2, 'arrivee' => '2027-02-10', 'depart' => '2027-02-13',
    'adultes' => 2, 'enfants' => 4,
], '2026-12-18');
verifier($capacityOk['erreurs'] === [], 'Deux adultes et quatre enfants occupent les quatre places.');
$capacityMixed = ValidateurDemande::valider($db, [
    'id_bungalow' => 1, 'arrivee' => '2027-02-10', 'depart' => '2027-02-13',
    'adultes' => 0, 'enfants' => 1,
], '2026-12-18');
verifier(
    in_array('Le séjour doit comprendre au moins un adulte.', $capacityMixed['erreurs'], true),
    'Un séjour sans adulte doit être refusé.'
);
$past = ValidateurDemande::valider($db, [
    'id_bungalow' => 1, 'arrivee' => '2026-12-17', 'depart' => '2026-12-20',
    'adultes' => 2, 'enfants' => 0,
], '2026-12-18');
verifier(in_array("L'arrivée ne peut pas être dans le passé.", $past['erreurs'], true), 'Une arrivée passée doit être refusée.');
$tooLong = ValidateurDemande::valider($db, [
    'id_bungalow' => 1, 'arrivee' => '2027-02-01', 'depart' => '2027-03-04',
    'adultes' => 2, 'enfants' => 0,
], '2026-12-18');
verifier(in_array('Un séjour ne peut pas dépasser 30 nuits.', $tooLong['erreurs'], true), 'Un séjour de 31 nuits doit être refusé.');

verifier(!Disponibilite::estLibre($db, 1, '2027-01-13', '2027-01-15'), 'Une nuit commune doit bloquer.');
verifier(Disponibilite::estLibre($db, 1, '2027-01-16', '2027-01-18'), 'Un départ le jour de l’arrivée suivante ne bloque pas.');
verifier(!Disponibilite::estLibre($db, 2, '2027-02-27', '2027-03-02'), 'Une fermeture doit bloquer ses nuits.');

verifier(ReglesSejour::prixNuit(180000, '2027-02-04') === 180000, 'Une nuit basse en semaine conserve le tarif de base.');
verifier(ReglesSejour::prixNuit(180000, '2027-02-05') === 216000, 'Une nuit basse le vendredi reçoit la majoration de week-end.');
verifier(ReglesSejour::prixNuit(180000, '2027-07-16') === 324000, 'Une nuit haute le vendredi multiplie les coefficients.');
verifier(ReglesSejour::nombreMinimalDeNuits('2027-12-24', '2027-12-27') === 5, 'La période de Noël exige cinq nuits.');
verifier(ReglesSejour::nombreMinimalDeNuits('2027-07-14', '2027-07-16') === 3, 'Une nuit haute impose trois nuits.');
verifier(ReglesSejour::nombreMinimalDeNuits('2027-12-20', '2027-12-23') === 3, 'Une arrivée haute hors de la période de Noël accepte trois nuits.');

$devis = CalculateurDevis::calculer([
    'arrivee' => '2027-02-04', 'depart' => '2027-02-07',
], ['prix_base' => 180000]);
verifier(
    $devis['nuits'] === 3 && $devis['sous_total'] === 612000,
    'Les prix des trois nuits doivent donner un sous-total de 612 000 Ar.'
);

$cancelDb = Base::enMemoire();
$cancelDb->exec("INSERT INTO bungalow (id, nom, capacite, prix_base) VALUES (1, 'Ylang', 2, 120000)");
$cancelDb->exec("INSERT INTO reservation
    (id, id_bungalow, nom_client, email, arrivee, depart, adultes, enfants, net, taxe, verse, cree_le)
    VALUES (1, 1, 'Rakoto', 'rakoto@exemple.mg', '2027-01-10', '2027-01-14', 2, 0, 456000, 16000, 137000, '2026-12-18')");
$annulation = ServiceReservation::annuler($cancelDb, 1, '2027-01-03');
verifier($annulation['penalite'] === 136800 && $annulation['remboursement'] === 200 && $annulation['reste_du'] === 0, 'La pénalité à sept jours doit être de 30 %.');
verifier(Disponibilite::estLibre($cancelDb, 1, '2027-01-10', '2027-01-14'), 'Une réservation annulée ne bloque plus.');

$highDb = Base::enMemoire();
$highDb->exec("INSERT INTO bungalow (id, nom, capacite, prix_base) VALUES (1, 'Vanille', 4, 180000)");
$highDb->exec("INSERT INTO reservation
    (id, id_bungalow, nom_client, email, arrivee, depart, adultes, enfants, net, taxe, verse, cree_le)
    VALUES (1, 1, 'Client', 'client@exemple.mg', '2027-08-10', '2027-08-15', 2, 0, 1458000, 20000, 438000, '2026-12-18')");
$highCancellation = ServiceReservation::annuler($highDb, 1, '2027-07-28');
verifier($highCancellation['penalite'] === 1020600, 'Une arrivée haute saison annulée 13 jours avant doit coûter 70 %.');
verifier(Dates::ecartJours('2027-07-28', '2027-08-10') === 13, 'L’écart de jours est correctement calculé.');

$casAnnulation = [
    ['2027-01-10', '2027-01-14', '2026-12-27', 0],
    ['2027-01-10', '2027-01-14', '2027-01-03', 30],
    ['2027-01-10', '2027-01-14', '2027-01-05', 70],
    ['2027-01-10', '2027-01-14', '2027-01-09', 100],
    ['2027-08-10', '2027-08-15', '2027-07-13', 0],
    ['2027-08-10', '2027-08-15', '2027-07-24', 30],
    ['2027-08-10', '2027-08-15', '2027-07-28', 70],
    ['2027-08-10', '2027-08-15', '2027-08-06', 70],
    ['2027-08-10', '2027-08-15', '2027-08-07', 100],
];
foreach ($casAnnulation as [$arrivee, $depart, $jourAnnulation, $pourcentage]) {
    $annulationDb = Base::enMemoire();
    $annulationDb->exec("INSERT INTO bungalow (id, nom, capacite, prix_base) VALUES (1, 'Ylang', 2, 120000)");
    $insert = $annulationDb->prepare(
        'INSERT INTO reservation
         (id, id_bungalow, nom_client, email, arrivee, depart, adultes, enfants, net, taxe, verse, cree_le)
         VALUES (1, 1, ?, ?, ?, ?, 2, 0, 1000000, 0, 100000, ?)'
    );
    $insert->execute(['Client', 'client@exemple.mg', $arrivee, $depart, '2026-12-18']);
    $resultat = ServiceReservation::annuler($annulationDb, 1, $jourAnnulation);
    verifier(
        $resultat['penalite'] === $pourcentage * 10000,
        "Le palier d'annulation à {$pourcentage} % doit être appliqué pour {$jourAnnulation}."
    );
}

echo "OK — tests de validation, saisons, devis, disponibilité et annulation.\n";
