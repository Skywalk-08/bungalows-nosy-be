<?php

namespace Bungalows;

use PDO;

class NombreSejours
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function compterSejoursTermines( string $email, string $nomClient, string $jour): int {
        $sql = "SELECT COUNT(*)FROM reservationWHERE LOWER(TRIM(email)) = LOWER(TRIM(:email)) AND nom_client = :nomClientAND statut = 'CONFIRMEE'AND depart <= :jour";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':nomClient' => $nomClient,
            ':email' => $email,
            ':jour' => $jour
        ]);

        return (int) $stmt->fetchColumn();
    }
}