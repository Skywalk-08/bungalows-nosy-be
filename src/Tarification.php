<?php 
declare(strict_types=1);

namespace Bungalows;

use PDO;
use Base;
use Bungalows\Dates;

class Tarification {

    private $db;

    public function __construct( PDO $db) {
        $this->db = $db;
    }

    public function calculerRemiseDuree(int $nbNuits): int {
        if($nbNuits >= 7 && $nbNuits < 14){
            return 10;
        }elseif($nbNuits >= 14){
            return 15;
        }    
        return 0;
    }

    public function calculerRemiseFidelite(int $nbSejours, bool $hauteSaison): int {
        if ($hauteSaison) {
            return 0;
        }

        if ($nbSejours >= 5) {
            return 8;
        }

        if ($nbSejours >= 2) {
            return 5;
        }

        return 0;
    }

    public function choisirRemise(int $remiseDuree,int $remiseFidelite): array {

        if ($remiseDuree >= $remiseFidelite) {
            return [
                'type' => $remiseDuree > 0 ? 'longue durée' : 'aucune',
                'pourcentage' => $remiseDuree
            ];
        }

        return [
            'type' => 'fidélité',
            'pourcentage' => $remiseFidelite
        ];
    }

    public function calculerTaxe(int $adultes, int $nbNuits): int{
        $nuitsTaxables = min($nbNuits, 7);
        return 2000 * $adultes * $nuitsTaxables;
    }

    public function calculerAccompte(int $net, string $arrivee, string $jour): int{
        $joursAvantArrivee = Dates::ecartJours($jour, $arrivee);
        if ($joursAvantArrivee < 7) {
            return $net;
        } 
        $accompte = $net * 0.3;
        return min($net, (int) (ceil($accompte / 1000) * 1000));
    }
}