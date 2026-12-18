<?php
declare(strict_types=1);

namespace Bungalows;

use InvalidArgumentException;

final class TarificationSaison
{
    private function coefficientPourJour(string $jour): int
    {
        if (
            $jour >= '07-15' && $jour <= '09-15'
            || $jour >= '12-15'
            || $jour <= '01-05'
        ) {
            return 150;
        }

        if (
            $jour >= '05-01' && $jour <= '07-14'
            || $jour >= '09-16' && $jour <= '11-30'
        ) {
            return 120;
        }

        return 100;
    }

    public function getCoefficientSaison(string $date): int
    {
        $dateObj = Dates::lire($date);
        if ($dateObj === null) {
            throw new InvalidArgumentException("Date invalide : $date");
        }

        return $this->coefficientPourJour($dateObj->format('m-d'));
    }

    public function estHauteSaison(string $date): bool
    {
        return $this->getCoefficientSaison($date) === 150;
    }

    public function getCoefficientWeekEnd(string $date): int
    {
        $dateObj = Dates::lire($date);
        if ($dateObj === null) {
            throw new InvalidArgumentException("Date invalide : $date");
        }

        $jourSemaine = (int) $dateObj->format('N');

        return \in_array($jourSemaine, [5, 6], true) ? 120 : 100;
    }

    public function calculerPrixNuit(int $prixBase, string $date): int
    {
        if ($prixBase < 0) {
            throw new InvalidArgumentException('Le prix de base ne peut pas être négatif.');
        }

        $dateObj = Dates::lire($date);
        if ($dateObj === null) {
            throw new InvalidArgumentException("Date invalide : $date");
        }

        $saison = $this->coefficientPourJour($dateObj->format('m-d'));
        $jourSemaine = (int) $dateObj->format('N');
        $weekEnd = \in_array($jourSemaine, [5, 6], true) ? 120 : 100;

        return intdiv($prixBase * $saison * $weekEnd + 5000, 10000);
    }

    public function calculerDureeMinimale(array $nuits): int
    {
        if ($nuits === []) {
            throw new InvalidArgumentException('Le séjour doit contenir au moins une nuit.');
        }

        $hauteSaison = false;

        foreach ($nuits as $nuit) {
            $dateObj = Dates::lire($nuit);
            if ($dateObj === null) {
                throw new InvalidArgumentException("Date invalide : $nuit");
            }

            $jour = $dateObj->format('m-d');
            if ($jour >= '12-24' || $jour <= '01-01') {
                return 5;
            }

            if ($this->coefficientPourJour($jour) === 150) {
                $hauteSaison = true;
            }
        }

        return $hauteSaison ? 3 : 1;
    }

    public function verifierDureeMinimale(array $nuits): bool
    {
        return \count($nuits) >= $this->calculerDureeMinimale($nuits);
    }
}