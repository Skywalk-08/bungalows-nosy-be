<?php

namespace Bungalows;

use PDO;

class NbSejours {
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function compterSejoursTermines( string $email, string $nomClient, string $jour): int {
        $sql = "SELECT COUNT(*) FROM reservation WHERE LOWER(TRIM(email)) = LOWER(TRIM(:email)) AND nom_client = :nomClient AND statut = 'CONFIRMEE' AND depart <= :jour";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':nomClient' => $nomClient,
            ':email' => $email,
            ':jour' => $jour
        ]);

        return (int) $stmt->fetchColumn();
    }
}