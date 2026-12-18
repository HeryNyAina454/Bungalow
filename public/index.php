<?php
declare(strict_types=1);

// Lancer : php -S localhost:8000 -t public   (depuis le dossier du projet)
require __DIR__ . '/../vendor/autoload.php';

use Bungalows\Base;
use Bungalows\Disponibilite;
use Bungalows\Sejours;
use Bungalows\Dates;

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
        'recherche_libre' => null,
        'prochaine_arrivee' => null,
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
    page([
        'saisie' => $saisie,
        'jour' => $jour,
        'resultat' => Sejours::devis(Base::ouvrir(), $saisie, $jour),
    ]);
});

Flight::route('POST /reserver', function (): void {
    $saisie = demande();
    $jour = jourDuFormulaire();
    $resultat = Sejours::reserver(Base::ouvrir(), $saisie, $jour);
    if (isset($resultat['reservation_id'])) {
        page([
            'saisie' => $saisie,
            'jour' => $jour,
            'resultat' => $resultat,
            'message' => ['type' => 'ok', 'texte' => 'Réservation confirmée. Acompte enregistré comme versé.'],
        ]);
        return;
    }

    page([
        'saisie' => $saisie,
        'jour' => $jour,
        'resultat' => $resultat,
        'message' => ['type' => 'erreur', 'texte' => 'La réservation n’a pas été enregistrée.'],
    ]);
});

Flight::route('POST /annuler/@id', function (string $id): void {
    $jour = jourDuFormulaire();
    $annulation = Sejours::annuler(Base::ouvrir(), (int) $id, $jour);
    page([
        'jour' => $jour,
        'message' => [
            'type' => $annulation['ok'] ? 'ok' : 'erreur',
            'texte' => $annulation['message'],
        ],
    ]);
});

Flight::route('POST /libre', function (): void {
    $donnees = Flight::request()->data;
    $recherche = [
        'id_bungalow' => (int) $donnees->id_bungalow,
        'nuits' => (int) $donnees->nuits,
        'debut' => (string) $donnees->debut,
    ];
    if (Dates::lire($recherche['debut']) === null) {
        $prochaineArrivee = ['erreur' => 'La date de début de recherche est invalide.'];
    } elseif ($recherche['nuits'] < 1 || $recherche['nuits'] > 30) {
        $prochaineArrivee = ['erreur' => 'Le nombre de nuits doit être compris entre 1 et 30.'];
    } else {
        try {
            $dateLibre = Disponibilite::prochaineArriveeLibre(
                Base::ouvrir(),
                $recherche['id_bungalow'],
                $recherche['debut'],
                $recherche['nuits']
            );
            $prochaineArrivee = ['date' => $dateLibre];
        } catch (InvalidArgumentException $erreur) {
            $prochaineArrivee = ['erreur' => $erreur->getMessage()];
        }
    }
    page([
        'recherche_libre' => $recherche,
        'prochaine_arrivee' => $prochaineArrivee,
    ]);
});

Flight::start();
