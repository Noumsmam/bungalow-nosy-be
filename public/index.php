<?php
declare(strict_types=1);

// Lancer : php -S localhost:8000 -t public   (depuis le dossier du projet)
require __DIR__ . '/../vendor/autoload.php';

use Bungalows\Base;
use Bungalows\Devis;
use Bungalows\Disponibilite;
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
    ]);
}

/** Lit les champs du formulaire de demande de séjour. */
function demande(): array
{
    $d = Flight::request()->data;
    $db = Base::ouvrir();

    return [
        'id_bungalow' => (int) $d->id_bungalow,
        'nom_client' => trim((string) $d->nom_client),
        'email' => trim((string) $d->email),
        'arrivee' => (string) $d->arrivee,
        'depart' => (string) $d->depart,
        'adultes' => (int) $d->adultes,
        'enfants' => (int) $d->enfants,
    ];
}

/** Date du jour du formulaire (simulation). Par défaut : la vraie date du jour. */
function jourDuFormulaire(): string
{
    $jour = (string) (Flight::request()->data->jour ?: Flight::request()->query->jour);
    return $jour !== '' ? $jour : date('Y-m-d');
}

function verifierDevis(): void {
    $message = [];
    $db = Base::ouvrir();
    $devis = demande();
    $reserv =  $db->query('SELECT r.*, b.nom AS bungalow FROM reservation r JOIN bungalow b ON b.id = r.id_bungalow ORDER BY r.arrivee, r.id')->fetchAll();
    $nbPers = $devis['adultes'] + $devis['enfants'];
    $stmtBung = $db->prepare('SELECT capacite FROM bungalow WHERE id = ?');
    $stmtBung->execute([$devis['id_bungalow']]);
    $cap = (int) $stmtBung->fetchColumn();
    if(Disponibilite::estDisponible($reserv,$devis['id_bungalow'],$devis['arrivee'],$devis['depart']) == false) {
        $message[] = "Bungalow indisponible";
    }
    if(Devis::verifierAdulte($devis) == false){
        $message[] = "Il faut au mois un adulte dans durant le sejour";
    }
    if(Devis::verifiercapacite($nbPers,$cap)==false){
        $message[] = "Capacite maximum depassee";
    } 
    if(Devis::verifierDureeSejour(Dates::ecartJours($devis['depart'],$devis['arrivee']))) {
        $message[] = "Duree maximal d un sejour est dde 30 j";
    }
    else {
        $message[] = "demande acceptable";
    }

    if (!empty($message)) {
        Flight::render(
            'erreurs', ['message' => $message]
        );
    }
    else {
        Flight::redirect('/');
    }
}
//partie fonction ajouter 

Flight::route('GET /', fn () => page());


// À AJOUTER PAR VOUS (voir tp-etudiant.md) :
//   POST /devis          calcule et affiche le devis, ou les refus
Flight::route('POST /devis' , fn () => verifierDevis());
//   POST /reserver       enregistre la réservation
//   POST /annuler/@id    annule une réservation

Flight::start();
