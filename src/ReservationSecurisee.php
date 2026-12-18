<?php
declare(strict_types=1);

namespace Bungalows;

use PDO;
use Throwable;

class ReservationSecurisee
{
    private PDO $db;
    private bool $transactionOuverte = false;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function reserver(array $saisie, string $jour): array
    {
        try {
            $this->db->exec('BEGIN');
            $this->transactionOuverte = true;
            $bungalow = $this->recupererBungalow($saisie['id_bungalow']);
            if ($bungalow === false) { return $this->refuser(['Bungalow introuvable.']);}

            $erreurs = ValidationDemande::validerDemande($saisie, $bungalow, $jour)['erreurs'];

            if (!empty($erreurs)) {return $this->refuser($erreurs);}

            $disponibilite = new Disponibilite($this->db);
            $erreurs = $disponibilite->estDisponible($saisie['id_bungalow'],$saisie['arrivee'],$saisie['depart'])
                        ? [] : ['Le bungalow est indisponible pour ces dates.'];

            if (!empty($erreurs)) {return $this->refuser($erreurs);}

            $nuits = Dates::nuits($saisie['arrivee'],$saisie['depart']);

            $erreurs = $this->verifierDureeMinimale($nuits);

            if (!empty($erreurs)) {
                return $this->refuser($erreurs);
            }

            $devis = $this->calculerDevis($saisie,$bungalow,$nuits,$jour);
            $idReservation = $this->enregistrerReservation($saisie,$jour,$devis);

            $this->db->exec('COMMIT');
            $this->transactionOuverte = false;

            return [
                'ok' => true,
                'id' => $idReservation,
                'net' => $devis['net'],
                'taxe' => $devis['taxe'],
                'verse' => $devis['acompte']
            ];

        } catch (Throwable $e) {
            $this->annulerTransaction();
            throw $e;
        }
    }


    private function recupererBungalow(int $idBungalow): array|false
    {
        $requete = $this->db->prepare('SELECT * FROM bungalow WHERE id = :id');
        $requete->execute(['id' => $idBungalow]);
        return $requete->fetch();
    }

    //redondance de code avec la fonction de la route /devis
    private function verifierDureeMinimale(array $nuits): array{
        $tarificationSaison = new TarificationSaison();
        if (!$tarificationSaison->verifierDureeMinimale($nuits)) {
            $dureeMinimale = $tarificationSaison->calculerDureeMinimale($nuits);
            return [    "Le séjour doit durer au moins $dureeMinimale nuit(s)."];
        }
        return [];
    }

    //redondance de code avec la fonction de la route /devis
    private function calculerDevis(array $saisie, array $bungalow, array $nuits, string $jour): array {
        $tarificationSaison = new TarificationSaison();
        $sousTotal = 0;
        foreach ($nuits as $nuit) {
            $prix = $tarificationSaison->calculerPrixNuit((int) $bungalow['prix_base'],$nuit);
            $sousTotal += $prix;
        }
        $tarification = new Tarification($this->db);
        $remiseDuree = $tarification->calculerRemiseDuree(count($nuits));
        $hauteSaison = false;
        foreach ($nuits as $nuit) {
            if ($tarificationSaison->estHauteSaison($nuit)) {
                $hauteSaison = true;
                break;
            }
        }
        $nombreSejours = new NbSejours($this->db);
        $nbSejours = $nombreSejours->compterSejoursTermines($saisie['email'],$saisie['nom_client'],$jour);
        $remiseFidelite = $tarification->calculerRemiseFidelite($nbSejours, $hauteSaison);
        $remiseChoisie = $tarification->choisirRemise($remiseDuree,$remiseFidelite);

        $montantRemise = (int) round( $sousTotal * $remiseChoisie['pourcentage'] / 100);
        $net = $sousTotal - $montantRemise;
        $taxe = $tarification->calculerTaxe($saisie['adultes'], count($nuits));
        $acompte = $tarification->calculerAccompte($net, $saisie['arrivee'], $jour);

        return [
            'sous_total' => $sousTotal,
            'remise' => $montantRemise,
            'net' => $net,
            'taxe' => $taxe,
            'acompte' => $acompte
        ];
    }

    private function enregistrerReservation(array $saisie, string $jour, array $devis): int {
        $sql = "INSERT INTO reservation (id_bungalow, nom_client, email, arrivee, depart, adultes, enfants, statut, net, taxe, verse, cree_le) 
                VALUES (:id_bungalow, :nom_client, :email, :arrivee, :depart, :adultes, :enfants, 'CONFIRMEE', :net, :taxe, :verse, :cree_le)";
        $insertion = $this->db->prepare($sql);

        $insertion->execute(['id_bungalow' => $saisie['id_bungalow'], 'nom_client' => $saisie['nom_client'], 
            'email' => $saisie['email'], 'arrivee' => $saisie['arrivee'], 'depart' => $saisie['depart'], 
            'adultes' => $saisie['adultes'], 'enfants' => $saisie['enfants'], 'net' => $devis['net'], 
            'taxe' => $devis['taxe'], 'verse' => $devis['acompte'], 'cree_le' => $jour]);

        return (int) $this->db->lastInsertId();
    }

    private function refuser(array $erreurs): array{
        $this->annulerTransaction();
        return [
            'ok' => false,
            'erreurs' => $erreurs
        ];
    }

    private function annulerTransaction(): void{
        if ($this->transactionOuverte) {
            $this->db->exec('ROLLBACK');
            $this->transactionOuverte = false;
        }
    }
}