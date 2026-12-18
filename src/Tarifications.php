<?php 

namespace Bungalows;

use PDO;
class Tarifications {

    private $db;

    public function __construct(PDO $db) {
        $this->db = $db;
    }

    public function calculerRemiseDuree(int $nbNuits){
        if($nbNuits >= 7 && $nbNuits < 14){
            return 10;
        }elseif($nbNuits >= 14){
            return 15;
        }    
    }
    
    public function calculerRemiseFidelite(){}
    public function choisirRemise(){}
    public function calculerTaxe(){}
    public function calculerAccompte(){

    }
}