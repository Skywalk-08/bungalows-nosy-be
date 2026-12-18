<?php
declare(strict_types=1);

namespace Bungalows;

use DomainException;
use InvalidArgumentException;
use PDO;

class Annulation
{
    public function __construct(private PDO $db)
    {
    }

    public function annuler(int $id, string $jour): array
    {
        if ($id < 1) {
            throw new DomainException('Réservation inconnue.');
        }

        if (Dates::lire($jour) === null) {
            throw new DomainException('Date invalide.');
        }

        $requete = $this->db->prepare('SELECT * FROM reservation WHERE id = :id');
        $requete->execute(['id' => $id]);
        $reservation = $requete->fetch();

        if ($reservation === false) {
            throw new DomainException('Réservation inconnue.');
        }

        if ($reservation['statut'] !== 'CONFIRMEE') {
            throw new DomainException('Cette réservation est déjà annulée.');
        }

        if (Dates::lire($reservation['arrivee']) === null
            || Dates::lire($reservation['depart']) === null
        ) {
            throw new DomainException('Les dates de la réservation sont invalides.');
        }

        if (!$this->peutAnnuler($jour, $reservation['depart'])) {
            throw new DomainException(
                'Le séjour est terminé : cette réservation ne peut plus être annulée.'
            );
        }

        $penalite = $this->calculerPenalite(
            (int) $reservation['net'],
            $jour,
            $reservation['arrivee']
        );
        $remboursement = max(0, (int) $reservation['verse'] - $penalite);
        $resteDu = max(0, $penalite - (int) $reservation['verse']);

        $miseAJour = $this->db->prepare(
            "UPDATE reservation
             SET statut = 'ANNULEE',
                 penalite = :penalite,
                 remboursement = :remboursement,
                 annulee_le = :annulee_le
             WHERE id = :id AND statut = 'CONFIRMEE' AND depart > :jour"
        );
        $miseAJour->execute([
            'penalite' => $penalite,
            'remboursement' => $remboursement,
            'annulee_le' => $jour,
            'id' => $id,
            'jour' => $jour,
        ]);

        if ($miseAJour->rowCount() !== 1) {
            throw new DomainException(
                'La réservation a changé. Rechargez la page et réessayez.'
            );
        }

        return [
            'penalite' => $penalite,
            'remboursement' => $remboursement,
            'reste_du' => $resteDu,
        ];
    }

    public function calculerDelai(
        string $jour,
        string $arrivee
    ): int {
        if (Dates::lire($jour) === null ||
            Dates::lire($arrivee) === null) {
            throw new InvalidArgumentException(
                "Date invalide."
            );
        }

        return Dates::ecartJours($jour, $arrivee);
    }

    public function peutAnnuler(string $jour, string $depart): bool
    {
        if (Dates::lire($jour) === null || Dates::lire($depart) === null) {
            throw new InvalidArgumentException('Date invalide.');
        }

        return $jour < $depart;
    }

    public function estHauteSaison(string $date): bool
    {
        $dateObj = Dates::lire($date);
        if ($dateObj === null) {
            throw new InvalidArgumentException('Date invalide.');
        }

        $jour = $dateObj->format('m-d');

        return $jour >= '07-15' && $jour <= '09-15'
            || $jour >= '12-15'
            || $jour <= '01-05';
    }

    public function calculerTauxPenalite(string $jour, string $arrivee): int
    {
        $joursAvant = $this->calculerDelai($jour, $arrivee);

        if ($this->estHauteSaison($arrivee)) {
            if ($joursAvant >= 28) {
                return 0;
            }
            if ($joursAvant >= 14) {
                return 30;
            }
            if ($joursAvant >= 4) {
                return 70;
            }

            return 100;
        }

        if ($joursAvant >= 14) {
            return 0;
        }
        if ($joursAvant >= 7) {
            return 30;
        }
        if ($joursAvant >= 2) {
            return 70;
        }

        return 100;
    }

    public function calculerPenalite(int $net, string $jour, string $arrivee): int
    {
        if ($net < 0) {
            throw new InvalidArgumentException('Le net ne peut pas être négatif.');
        }

        $taux = $this->calculerTauxPenalite($jour, $arrivee);

        return intdiv($net * $taux + 50, 100);
    }
}