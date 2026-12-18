<?php
declare(strict_types=1);

// Lancer : php -S localhost:8000 -t public   (depuis le dossier du projet)
require __DIR__ . '/../vendor/autoload.php';

use Bungalows\Base;
use Bungalows\Devis;
use Bungalows\Dates;
use Bungalows\Sejour;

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

function erreursDemande(\PDO $db, array $devis, string $jour): array
{
    if (Dates::lire($devis['arrivee']) === null || Dates::lire($devis['depart']) === null) {
        return ['Les dates d’arrivée et de départ doivent être valides.'];
    }
    if (Dates::lire($jour) === null) {
        return ['La date du jour simulée est invalide.'];
    }

    $erreurs = [];
    $nuits = Dates::ecartJours($devis['arrivee'], $devis['depart']);
    if ($devis['arrivee'] < $jour) {
        $erreurs[] = 'La date d’arrivée ne peut pas être dans le passé.';
    }
    if ($nuits <= 0) {
        $erreurs[] = 'Le départ doit être après l’arrivée.';
    }
    if (!Devis::verifierAdulte($devis)) {
        $erreurs[] = 'Il faut au moins un adulte.';
    }
    if ($devis['enfants'] < 0) {
        $erreurs[] = 'Le nombre d’enfants ne peut pas être négatif.';
    }
    if (!Devis::verifierDureeSejour($nuits)) {
        $erreurs[] = 'Un séjour ne peut pas dépasser 30 nuits.';
    }

    $stmt = $db->prepare('SELECT capacite FROM bungalow WHERE id = :id');
    $stmt->execute(['id' => $devis['id_bungalow']]);
    $capacite = $stmt->fetchColumn();
    if ($capacite === false) {
        $erreurs[] = 'Bungalow inexistant.';
    } else {
        $placesOccupees = $devis['adultes'] + intdiv($devis['enfants'] + 1, 2);
        if (!Devis::verifiercapacite($placesOccupees, (int) $capacite)) {
            $erreurs[] = 'La capacité maximale du bungalow est dépassée.';
        }
    }

    if ($erreurs !== []) {
        return $erreurs;
    }

    $stmt = $db->prepare(
        "SELECT EXISTS (
            SELECT 1 FROM reservation
            WHERE id_bungalow = :id_reservation
              AND statut = 'CONFIRMEE'
              AND arrivee < :depart_reservation
              AND depart > :arrivee_reservation
            UNION ALL
            SELECT 1 FROM fermeture
            WHERE id_bungalow = :id_fermeture
              AND debut < :depart_fermeture
              AND fin > :arrivee_fermeture
        )"
    );
    $stmt->execute([
        'id_reservation' => $devis['id_bungalow'],
        'depart_reservation' => $devis['depart'],
        'arrivee_reservation' => $devis['arrivee'],
        'id_fermeture' => $devis['id_bungalow'],
        'depart_fermeture' => $devis['depart'],
        'arrivee_fermeture' => $devis['arrivee'],
    ]);
    if ((int) $stmt->fetchColumn() === 1) {
        $erreurs[] = 'Bungalow indisponible pour ces dates.';
    }
    if (!Sejour::estRespecte($devis['arrivee'], $devis['depart'])) {
        $erreurs[] = 'La durée minimale de séjour n’est pas respectée.';
    }

    return $erreurs;
}

function calculerResultat(PDO $db, array $devis, string $jour): array
{
    $stmt = $db->prepare('SELECT prix_base FROM bungalow WHERE id = :id');
    $stmt->execute(['id' => $devis['id_bungalow']]);
    $prixBase = $stmt->fetchColumn();
    if ($prixBase === false) {
        throw new RuntimeException('Le bungalow demandé n’existe pas.');
    }

    $tarif = Devis::calculerMontant(
        (int) $prixBase,
        $devis['email'],
        $devis['arrivee'],
        $devis['depart'],
        $devis['adultes'],
        $jour
    );

    return [
        'erreurs' => [],
        'lignes' => [
            ['Nombre de nuits', (string) $tarif['nuits']],
            ['Sous-total', $tarif['sous_total']],
            [
                'Remise (' . $tarif['remise_type'] . ', ' . $tarif['remise_pourcentage'] . ' %)',
                $tarif['remise'],
            ],
            ['Net', $tarif['net']],
            ['Taxe de séjour (à payer sur place)', $tarif['taxe']],
            ['Total', $tarif['total']],
            ['Acompte à verser', $tarif['acompte']],
        ],
        'detail' => $tarif['detail'],
        'tarif' => $tarif,
        'reservable' => true,
    ];
}

function verifierDevis(): void
{
    $db = Base::ouvrir();
    $devis = demande();
    $jour = jourDuFormulaire();
    $erreurs = erreursDemande($db, $devis, $jour);
    $resultat = [
        'erreurs' => $erreurs,
        'lignes' => [],
        'detail' => [],
        'reservable' => false,
    ];
    if ($erreurs === []) {
        $resultat = calculerResultat($db, $devis, $jour);
    }

    page(['resultat' => $resultat, 'saisie' => $devis, 'jour' => $jour]);
}

function reserver(): void
{
    $db = Base::ouvrir();
    $devis = demande();
    $jour = jourDuFormulaire();
    $resultat = null;
    $message = null;
    $transactionOuverte = false;

    try {
        $db->exec('BEGIN IMMEDIATE');
        $transactionOuverte = true;
        $erreurs = erreursDemande($db, $devis, $jour);

        if ($erreurs !== []) {
            $db->exec('ROLLBACK');
            $transactionOuverte = false;
            $resultat = [
                'erreurs' => $erreurs,
                'lignes' => [],
                'detail' => [],
                'reservable' => false,
            ];
        } else {
            $resultat = calculerResultat($db, $devis, $jour);
            $tarif = $resultat['tarif'];

            $stmt = $db->prepare(
                "INSERT INTO reservation
                    (id_bungalow, nom_client, email, arrivee, depart, adultes, enfants,
                     statut, net, taxe, verse, cree_le)
                 VALUES
                    (:id_bungalow, :nom_client, :email, :arrivee, :depart, :adultes, :enfants,
                     'CONFIRMEE', :net, :taxe, :verse, :cree_le)"
            );
            $stmt->execute([
                'id_bungalow' => $devis['id_bungalow'],
                'nom_client' => $devis['nom_client'],
                'email' => $devis['email'],
                'arrivee' => $devis['arrivee'],
                'depart' => $devis['depart'],
                'adultes' => $devis['adultes'],
                'enfants' => $devis['enfants'],
                'net' => $tarif['net'],
                'taxe' => $tarif['taxe'],
                'verse' => $tarif['acompte'],
                'cree_le' => $jour,
            ]);

            $db->exec('COMMIT');
            $transactionOuverte = false;
            $message = [
                'type' => 'ok',
                'texte' => 'Réservation enregistrée. L’acompte a été comptabilisé comme versé.',
            ];
        }
    } catch (\Throwable $e) {
        if ($transactionOuverte) {
            $db->exec('ROLLBACK');
        }
        error_log($e->getMessage());
        $message = [
            'type' => 'erreur',
            'texte' => 'La réservation n’a pas pu être enregistrée.',
        ];
    }

    page([
        'resultat' => $resultat,
        'message' => $message,
        'saisie' => $devis,
        'jour' => $jour,
    ]);
}

Flight::route('GET /', fn () => page());


// À AJOUTER PAR VOUS (voir tp-etudiant.md) :
//   POST /devis          calcule et affiche le devis, ou les refus
Flight::route('POST /devis' , fn () => verifierDevis());
Flight::route('POST /reserver', fn () => reserver());
//   POST /annuler/@id    annule une réservation

Flight::start();
