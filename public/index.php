<?php
declare(strict_types=1);

// Lancer : php -S localhost:8000 -t public   (depuis le dossier du projet)
require __DIR__ . '/../vendor/autoload.php';

use Bungalows\Base;
use Bungalows\ValidationDemande;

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

Flight::route('GET /', fn () => page());

Flight::route('POST /devis', function (): void {
    $saisie = demande();
    $jour = jourDuFormulaire();
    $db = Base::ouvrir();

    $requete = $db->prepare('SELECT * FROM bungalow WHERE id = :id');
    $requete->execute(['id' => $saisie['id_bungalow']]);
    $bungalow = $requete->fetch();

    if ($bungalow === false) {
        page([
            'saisie' => $saisie,
            'jour' => $jour,
            'resultat' => [
                'erreurs' => ['Bungalow introuvable.'],
                'lignes' => [],
                'detail' => [],
                'reservable' => false,
            ],
        ]);
        return;
    }

    $validation = ValidationDemande::validerDemande($saisie, $bungalow, $jour);
    $erreurs = $validation['erreurs'];

    if ($validation['valide']) {
        $disponibilite = $db->prepare(
            "SELECT
                (SELECT COUNT(*) FROM reservation
                 WHERE id_bungalow = :reservation_bungalow
                   AND statut = 'CONFIRMEE'
                   AND arrivee < :reservation_depart
                   AND depart > :reservation_arrivee)
                +
                (SELECT COUNT(*) FROM fermeture
                 WHERE id_bungalow = :fermeture_bungalow
                   AND debut < :fermeture_depart
                   AND fin > :fermeture_arrivee) AS conflits"
        );
        $disponibilite->execute([
            'reservation_bungalow' => $saisie['id_bungalow'],
            'reservation_depart' => $saisie['depart'],
            'reservation_arrivee' => $saisie['arrivee'],
            'fermeture_bungalow' => $saisie['id_bungalow'],
            'fermeture_depart' => $saisie['depart'],
            'fermeture_arrivee' => $saisie['arrivee'],
        ]);

        if ((int) $disponibilite->fetchColumn() > 0) {
            $erreurs[] = 'Le bungalow est indisponible pour ces dates.';
        }
    }

    $acceptable = $validation['valide'] && empty($erreurs);
    page([
        'saisie' => $saisie,
        'jour' => $jour,
        'resultat' => [
            'erreurs' => $erreurs,
            'lignes' => [],
            'detail' => [],
            'reservable' => false,
        ],
        'message' => $acceptable
            ? ['type' => 'ok', 'texte' => 'Demande acceptable.']
            : null,
    ]);
});

// À AJOUTER PAR VOUS (voir tp-etudiant.md) :
//   POST /reserver       enregistre la réservation
//   POST /annuler/@id    annule une réservation

Flight::start();
