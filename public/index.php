<?php
declare(strict_types=1);

// Lancer : php -S localhost:8000 -t public   (depuis le dossier du projet)
require __DIR__ . '/../vendor/autoload.php';

use Bungalows\Base;
use Bungalows\CalculateurDevis;
use Bungalows\ServiceReservation;
use Bungalows\ValidateurDemande;

Flight::set('flight.views.path', __DIR__ . '/../app/views');

/**
 * Affiche la page. Variables transmises à la vue (toutes facultatives) :
 *   saisie    : tableau des champs du formulaire, pour les réafficher
 *   resultat  : ['erreurs' => [textes], 'lignes' => [[libellé, valeur], ...],
 *                'detail' => [[nuit, prix], ...], 'reservable' => true|false]
 *   message   : ['type' => 'ok' | 'erreur', 'texte' => '...']
 */
function page(array $extra = []): void
{
    $db = Base::ouvrir();
    Flight::render('accueil', $extra + [
        'bungalows' => $db->query('SELECT * FROM bungalow ORDER BY id')->fetchAll(),
        'reservations' => $db->query('SELECT r.*, b.nom AS bungalow FROM reservation r JOIN bungalow b ON b.id = r.id_bungalow ORDER BY r.arrivee, r.id')->fetchAll(),
        'jour' => jourDuFormulaire(),
        'saisie' => [],
        'resultat' => null,
        'message' => null,
    ]);
}

/** Lit les champs du formulaire de demande de séjour. */
function demande(): array
{
    $d = Flight::request()->data;
    return [
        'id_bungalow' => filter_var($d->id_bungalow, FILTER_VALIDATE_INT) ?: 0,
        'nom_client' => trim((string) $d->nom_client),
        'email' => trim((string) $d->email),
        'arrivee' => (string) $d->arrivee,
        'depart' => (string) $d->depart,
        'adultes' => filter_var($d->adultes, FILTER_VALIDATE_INT),
        'enfants' => filter_var($d->enfants, FILTER_VALIDATE_INT),
    ];
}

/** Date du jour du formulaire (simulation). Par défaut : la vraie date du jour. */
function jourDuFormulaire(): string
{
    $jour = (string) (Flight::request()->data->jour ?: Flight::request()->query->jour);
    return $jour !== '' ? $jour : date('Y-m-d');
}

/** @return list<array{0:string,1:string|int}> */
function lignesDevis(array $devis): array
{
    return [
        ['Nombre de nuits', (string) $devis['nuits']],
        ['Sous-total', $devis['sous_total']],
    ];
}

Flight::route('GET /', fn () => page());

Flight::route('POST /devis', function (): void {
    $saisie = demande();
    $jour = jourDuFormulaire();
    $db = Base::ouvrir();
    $validation = ValidateurDemande::valider($db, $saisie, $jour);
    $erreurs = $validation['erreurs'];
    $devis = null;
    if ($erreurs === []) {
        $erreurs = ServiceReservation::erreursDisponibiliteEtDuree($db, $saisie);
        if ($erreurs === []) {
            $devis = CalculateurDevis::calculer($saisie, $validation['bungalow']);
        }
    }

    page([
        'saisie' => $saisie,
        'jour' => $jour,
        'resultat' => [
            'erreurs' => $erreurs,
            'lignes' => $devis === null ? [] : lignesDevis($devis),
            'detail' => $devis['detail'] ?? [],
            'reservable' => false,
        ],
    ]);
});

Flight::route('POST /annuler/@id', function (string $id): void {
    $resultat = ServiceReservation::annuler(Base::ouvrir(), (int) $id, jourDuFormulaire());
    if ($resultat['erreurs'] !== []) {
        page(['message' => ['type' => 'erreur', 'texte' => implode(' ', $resultat['erreurs'])]]);
        return;
    }

    page([
        'message' => ['type' => 'ok', 'texte' => 'Réservation annulée.'],
        'resultat' => [
            'erreurs' => [],
            'lignes' => [
                ['Pénalité', $resultat['penalite']],
                ['Remboursement', $resultat['remboursement']],
                ['Reste dû', $resultat['reste_du']],
            ],
        ],
    ]);
});

Flight::start();
