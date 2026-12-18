<?php
declare(strict_types=1);

// Lancer : php -S localhost:8000 -t public   (depuis le dossier du projet)
require __DIR__ . '/../vendor/autoload.php';

use Bungalows\Base;
use Bungalows\Disponibilite;
use Bungalows\Dates;
use Bungalows\TarificationSaison;
use Bungalows\ValidationDemande;
use Bungalows\Tarification;
use Bungalows\NbSejours;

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

    $validation = ValidationDemande::validerDemande(
        $saisie,
        $bungalow,
        $jour
    );

    $erreurs = $validation['erreurs'];
    $lignes = [];
    $detail = [];

    if ($validation['valide']) {
        $disponibilite = new Disponibilite($db);

        if (!$disponibilite->estDisponible(
            $saisie['id_bungalow'],
            $saisie['arrivee'],
            $saisie['depart']
        )) {
            $erreurs[] = 'Le bungalow est indisponible pour ces dates.';
        }
        $nuits = Dates::nuits(
            $saisie['arrivee'],
            $saisie['depart']
        );

        $tarificationSaison = new TarificationSaison();

        if (!$tarificationSaison->verifierDureeMinimale($nuits)) {
            $dureeMinimale = $tarificationSaison->calculerDureeMinimale($nuits);

            $erreurs[] = "Le séjour doit durer au moins $dureeMinimale nuit(s).";
        }

        if (empty($erreurs)) {
            $sousTotal = 0;

            foreach ($nuits as $nuit) {

                $prix = $tarificationSaison->calculerPrixNuit(
                    (int) $bungalow['prix_base'],
                    $nuit
                );

                $detail[] = [$nuit, $prix];
                $sousTotal += $prix;
            }

            $tarification = new Tarification($db);
            $remiseDuree = $tarification->calculerRemiseDuree(count($nuits));
            $hauteSaison = false;
            foreach ($nuits as $nuit) {
                if ($tarificationSaison->estHauteSaison($nuit)) {
                    $hauteSaison = true;
                    break;
                }
            }
            $nombreSejours = new NbSejours($db);

            $nbSejours = $nombreSejours->compterSejoursTermines($saisie['email'],$saisie['nom_client'],$jour);
            $remiseFidelite = $tarification->calculerRemiseFidelite($nbSejours,$hauteSaison);
            $remiseChoisie = $tarification->choisirRemise($remiseDuree,$remiseFidelite);

            $pourcentage = $remiseChoisie['pourcentage'];
            $montantRemise = (int) round($sousTotal * $pourcentage / 100);

            $net = $sousTotal - $montantRemise;

            $taxe = $tarification->calculerTaxe($saisie['adultes'],count($nuits));

            $acompte = $tarification->calculerAccompte($net,$saisie['arrivee'],$jour);

            $reste = $net - $acompte + $taxe;

            $lignes = [
                ['Nombre de nuits', count($nuits) . ' nuits'],
                ['Sous-total des nuitées', $sousTotal . ' Ar'],
                [
                    'Remise (' . $remiseChoisie['type'] . ') : ' . $pourcentage . '%',
                    '-' . $montantRemise . ' Ar'
                ],
                ['Montant net après remise', $net . ' Ar'],
                ['Taxe ', $taxe . ' Ar'],
                ['Acompte à payer en ligne', $acompte . ' Ar'],
                ['Reste à payer sur place', $reste . ' Ar'],
            ];
        }
    }

    $acceptable = $validation['valide'] && empty($erreurs);

    page([
        'saisie' => $saisie,
        'jour' => $jour,
        'resultat' => [
            'erreurs' => $erreurs,
            'lignes' => $lignes,
            'detail' => $detail,
            'reservable' => false,
        ],
        'message' => $acceptable
            ? [
                'type' => 'ok',
                'texte' => 'Demande acceptable. Tarif calculé avec remises et taxe.'
            ]
            : null,
    ]);
});

// À AJOUTER PAR VOUS (voir tp-etudiant.md) :
//   POST /reserver       enregistre la réservation
//   POST /annuler/@id    annule une réservation

Flight::start();
