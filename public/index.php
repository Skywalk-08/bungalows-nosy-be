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
use Bungalows\Annulation;
use Bungalows\ReservationSecurisee;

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
        'recherche' => [],
        'rechercheResultat' => null,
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
            'reservable' => true,
        ],
        'message' => $acceptable
            ? [
                'type' => 'ok',
                'texte' => 'Demande acceptable. Tarif calculé avec remises et taxe.'
            ]
            : null,
    ]);
});

Flight::route('POST /prochaine-date-libre', function (): void {
    $donnees = Flight::request()->data;
    $recherche = [
        'id_bungalow' => (int) $donnees->id_bungalow,
        'nuits' => (int) $donnees->nuits,
        'date_debut' => (string) $donnees->date_debut,
    ];

    $resultat = ['type' => 'erreur', 'texte' => 'Paramètres de recherche invalides.'];
    if ($recherche['id_bungalow'] > 0
        && $recherche['nuits'] > 0
        && Dates::lire($recherche['date_debut']) !== null
    ) {
        $db = Base::ouvrir();
        $bungalow = $db->prepare('SELECT 1 FROM bungalow WHERE id = :id');
        $bungalow->execute(['id' => $recherche['id_bungalow']]);

        if ($bungalow->fetchColumn() === false) {
            $resultat['texte'] = 'Bungalow introuvable.';
        } else {
            $dateLibre = (new Disponibilite($db))->trouverProchaineDateLibre(
                $recherche['id_bungalow'],
                $recherche['nuits'],
                $recherche['date_debut']
            );
            $resultat = $dateLibre === null
                ? ['type' => 'erreur', 'texte' => 'Aucune date libre dans l’année de recherche.']
                : ['type' => 'ok', 'texte' => "Première arrivée libre : $dateLibre."];
        }
    }

    page([
        'recherche' => $recherche,
        'rechercheResultat' => $resultat,
    ]);
});

Flight::route('POST /annuler/@id', function (string $id): void {
    $jour = jourDuFormulaire();
    $type = 'ok';
    if (!ctype_digit($id) || (int) $id < 1) {
        $type = 'erreur';
        $texte = 'Réservation inconnue.';
    } else {
        try {
            $montants = (new Annulation(Base::ouvrir()))->annuler((int) $id, $jour);
            $formatAr = static fn (int $montant): string =>
                number_format($montant, 0, ',', ' ') . ' Ar';
            $texte = 'Annulation enregistrée. Pénalité : '
                . $formatAr($montants['penalite'])
                . '; remboursement : ' . $formatAr($montants['remboursement'])
                . '; reste dû : ' . $formatAr($montants['reste_du']) . '.';
        } catch (\DomainException $e) {
            $type = 'erreur';
            $texte = $e->getMessage();
        }
    }

    page(['jour' => $jour, 'message' => ['type' => $type, 'texte' => $texte]]);
});

Flight::route('POST /reserver', function (): void {
    $saisie = demande();
    $jour = jourDuFormulaire();
    $db = Base::ouvrir();
    try {
        $reservation = new ReservationSecurisee($db);
        $resultat = $reservation->reserver($saisie, $jour);

        if (!$resultat['ok']) {
            page([
                'saisie' => $saisie,
                'jour' => $jour,
                'resultat' => [
                    'erreurs' => $resultat['erreurs'],
                    'lignes' => [],
                    'detail' => [],
                    'reservable' => false
                ],
                'message' => [
                    'type' => 'erreur',
                    'texte' => implode(' ', $resultat['erreurs'])
                ]
            ]);

            return;
        }

        page([
            'saisie' => [],
            'jour' => $jour,
            'resultat' => null,
            'message' => [
                'type' => 'ok',
                'texte' => 'Réservation confirmée ! Numéro : '
                    . $resultat['id']
                    . '. Montant net : '
                    . number_format($resultat['net'], 0, ',', ' ')
                    . ' Ar. Taxe  : '
                    . number_format($resultat['taxe'], 0, ',', ' ')
                    . ' Ar. Acompte versé : '
                    . number_format($resultat['verse'], 0, ',', ' ')
                    . ' Ar.'
            ]
        ]);

    } catch (Throwable $e) {

        page([
            'saisie' => $saisie,
            'jour' => $jour,
            'resultat' => null,
            'message' => [
                'type' => 'erreur',
                'texte' => 'Impossible de réaliser la réservation : '
                    . $e->getMessage()
            ]
        ]);
    }
});


Flight::start();
