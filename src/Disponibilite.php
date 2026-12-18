<?php 
declare(strict_types=1);

namespace Bungalows; 

use InvalidArgumentException;
use PDO;

class Disponibilite {

    private PDO $db;

    public function __construct( PDO $db) {
        $this->db = $db;
    }

    public function estDisponible(int $idBungalow, string $arrivee, string $depart, ?int $idReservationAIgnorer= null) : bool {
        if ($this->aReservationEnConflit( $idBungalow, $arrivee, $depart, $idReservationAIgnorer)) {
            return false;
        }
        if ($this->aFermetureEnConflit($idBungalow,$arrivee,$depart)) {
            return false;
        }
        return true;
    }

    public function trouverProchaineDateLibre(
        int $idBungalow,
        int $nbNuits,
        string $dateDebut
    ): ?string {
        if ($idBungalow < 1 || $nbNuits < 1) {
            throw new InvalidArgumentException('Bungalow et nombre de nuits invalides.');
        }

        if (Dates::lire($dateDebut) === null) {
            throw new InvalidArgumentException('Date de recherche invalide.');
        }

        $derniereArrivee = Dates::ajouter($dateDebut, 365);
        $finRecherche = Dates::ajouter($derniereArrivee, $nbNuits);
        $sql = "SELECT arrivee AS debut, depart AS fin
                FROM reservation
                WHERE id_bungalow = :id_reservation
                  AND statut = 'CONFIRMEE'
                  AND depart > :debut_reservation
                  AND arrivee < :fin_reservation
                UNION ALL
                SELECT debut, fin
                FROM fermeture
                WHERE id_bungalow = :id_fermeture
                  AND fin > :debut_fermeture
                  AND debut < :fin_fermeture";
        $requete = $this->db->prepare($sql);
        $requete->execute([
            'id_reservation' => $idBungalow,
            'debut_reservation' => $dateDebut,
            'fin_reservation' => $finRecherche,
            'id_fermeture' => $idBungalow,
            'debut_fermeture' => $dateDebut,
            'fin_fermeture' => $finRecherche,
        ]);
        $periodesBloquees = $requete->fetchAll();

        for ($jour = 0; $jour <= 365; $jour++) {
            $arrivee = Dates::ajouter($dateDebut, $jour);
            $depart = Dates::ajouter($arrivee, $nbNuits);
            $estLibre = true;

            foreach ($periodesBloquees as $periode) {
                if ($arrivee < $periode['fin'] && $depart > $periode['debut']) {
                    $estLibre = false;
                    break;
                }
            }

            if ($estLibre) {
                return $arrivee;
            }
        }

        return null;
    }

     private function aReservationEnConflit(int $idBungalow,string $arrivee,string $depart,?int $idReservationAIgnorer): bool {
        $sql = "SELECT COUNT(*) FROM reservation
                WHERE id_bungalow = :id
                AND statut = 'CONFIRMEE'
                AND arrivee < :depart
                AND depart > :arrivee
                AND (:ignorer IS NULL OR id != :ignorer)";

        $stmt = $this->db->prepare($sql);

        $stmt->execute([
            ':id' => $idBungalow,
            ':depart' => $depart,
            ':arrivee' => $arrivee,
            ':ignorer' => $idReservationAIgnorer
        ]);

        return (int) $stmt->fetchColumn() > 0;
    }

    private function aFermetureEnConflit(int $idBungalow,string $arrivee,string $depart): bool {

        $sql = "SELECT COUNT(*) FROM fermeture WHERE id_bungalow = :id AND debut < :depart AND fin > :arrivee";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':id' => $idBungalow,
            ':depart' => $depart,
            ':arrivee' => $arrivee
        ]);

        return (int) $stmt->fetchColumn() > 0;
    }

}

    