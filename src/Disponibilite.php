<?php 
declare(strict_types=1);

namespace Bungalows; 

use PDO;
use Base;
use Dates;

class Disponibilite {

    private $db;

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

    