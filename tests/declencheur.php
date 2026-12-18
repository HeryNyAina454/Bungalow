<?php
declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use Bungalows\Base;

$db = Base::enMemoire();
$db->exec("INSERT INTO bungalow (id, nom, capacite, prix_base) VALUES (1, 'Ylang', 2, 120000)");
$db->exec(file_get_contents(__DIR__ . '/../bonus-declencheur.sql'));
$colonnes = "(id_bungalow, nom_client, email, arrivee, depart, adultes, enfants, statut, net, taxe, verse, cree_le)";
$db->exec("INSERT INTO reservation {$colonnes}
    VALUES (1, 'Client A', 'a@exemple.mg', '2027-01-10', '2027-01-14', 2, 0, 'CONFIRMEE', 456000, 16000, 137000, '2026-12-18')");
$sql = "INSERT INTO reservation {$colonnes}
    VALUES (1, 'Client B', 'b@exemple.mg', '2027-01-13', '2027-01-15', 2, 0, 'CONFIRMEE', 100000, 4000, 30000, '2026-12-18')";

try {
    $db->exec($sql);
    throw new RuntimeException('Le déclencheur aurait dû refuser le chevauchement.');
} catch (PDOException $erreur) {
    if (stripos($erreur->getMessage(), 'CHEVAUCHEMENT') === false) {
        throw $erreur;
    }
    echo "Le déclencheur a refusé l'INSERT direct avec CHEVAUCHEMENT.\n";
}
