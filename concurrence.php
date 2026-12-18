<?php
declare(strict_types=1);

require __DIR__ . '/vendor/autoload.php';

use Bungalows\Disponibilite;
use Bungalows\Sejours;

$chemin = tempnam(sys_get_temp_dir(), 'bungalows-');
if ($chemin === false) {
    throw new RuntimeException('Impossible de créer le fichier SQLite temporaire.');
}

$ouvrir = static function () use ($chemin): PDO {
    $db = new PDO('sqlite:' . $chemin);
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $db->exec('PRAGMA foreign_keys = ON');
    $db->exec('PRAGMA busy_timeout = 0');
    return $db;
};

try {
    $premiere = $ouvrir();
    $premiere->exec(file_get_contents(__DIR__ . '/schema.sql'));
    $premiere->exec("INSERT INTO bungalow (id, nom, capacite, prix_base) VALUES (1, 'Ylang', 2, 120000)");
    $seconde = $ouvrir();
    $demande = [
        'id_bungalow' => 1,
        'nom_client' => 'Client de démonstration',
        'email' => 'concurrence@exemple.mg',
        'arrivee' => '2030-02-04',
        'depart' => '2030-02-06',
        'adultes' => 2,
        'enfants' => 0,
    ];

    $libreA = Disponibilite::estLibre($premiere, 1, $demande['arrivee'], $demande['depart']);
    $libreB = Disponibilite::estLibre($seconde, 1, $demande['arrivee'], $demande['depart']);
    if (!$libreA || !$libreB) {
        throw new RuntimeException('Le scénario sans verrou doit commencer avec deux vérifications libres.');
    }

    $insererSansVerrou = static function (PDO $db) use ($demande): void {
        $requete = $db->prepare(
            "INSERT INTO reservation
                (id_bungalow, nom_client, email, arrivee, depart, adultes, enfants,
                 statut, net, taxe, verse, cree_le)
             VALUES (1, :nom, :email, :arrivee, :depart, 2, 0,
                     'CONFIRMEE', 300000, 8000, 90000, '2030-01-01')"
        );
        $requete->execute([
            'nom' => $demande['nom_client'],
            'email' => $demande['email'],
            'arrivee' => $demande['arrivee'],
            'depart' => $demande['depart'],
        ]);
    };
    $insererSansVerrou($premiere);
    $insererSansVerrou($seconde);
    $doubles = (int) $premiere->query("SELECT COUNT(*) FROM reservation WHERE statut = 'CONFIRMEE'")->fetchColumn();
    echo $doubles === 2
        ? "Sans verrou : les deux vérifications passent et deux réservations se chevauchent.\n"
        : "ÉCHEC : le scénario sans verrou n'a pas créé de doublon.\n";

    $premiere->exec('DELETE FROM reservation');
    $premiere->exec('BEGIN IMMEDIATE');
    try {
        Sejours::reserver($seconde, $demande, '2030-01-01');
        echo "ÉCHEC : la seconde connexion a pu écrire pendant le verrou.\n";
    } catch (PDOException $erreur) {
        if (stripos($erreur->getMessage(), 'locked') === false) {
            throw $erreur;
        }
        echo "Avec BEGIN IMMEDIATE : la seconde écriture est bloquée pendant la première transaction.\n";
    }

    $insererSansVerrou($premiere);
    $premiere->exec('COMMIT');
    $resultat = Sejours::reserver($seconde, $demande, '2030-01-01');
    echo !$resultat['reservable']
        ? "Après le COMMIT : la seconde réservation est refusée car le bungalow est occupé.\n"
        : "ÉCHEC : la seconde réservation n'a pas été refusée.\n";
} finally {
    unset($premiere, $seconde);
    if (is_file($chemin)) {
        unlink($chemin);
    }
}
