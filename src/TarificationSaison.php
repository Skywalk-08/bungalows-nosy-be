<?php

namespace Bungalows;

use DateTimeImmutable;
use InvalidArgumentException;

class TarificationSaison
{
    /**
     * Convertit une date au format AAAA-MM-JJ
     * en objet DateTimeImmutable.
     */
    private function convertirDate(string $date): DateTimeImmutable
    {
        $dateObj = DateTimeImmutable::createFromFormat('!Y-m-d', $date);

        if ($dateObj === false || $dateObj->format('Y-m-d') !== $date) {
            throw new InvalidArgumentException("Date invalide : $date");
        }

        return $dateObj;
    }

    private function coefficientPourJour(string $jour): int
    {
        if (
            $jour >= '07-15' && $jour <= '09-15' ||
            $jour >= '12-15' ||
            $jour <= '01-05'
        ) {
            return 150;
        }

        if (
            $jour >= '05-01' && $jour <= '07-14' ||
            $jour >= '09-16' && $jour <= '11-30'
        ) {
            return 120;
        }

        return 100;
    }

    /**
     * R5 : Retourne le coefficient de saison.
     */
    public function getCoefficientSaison(string $date): int
    {
        $jour = $this->convertirDate($date)->format('m-d');

        return $this->coefficientPourJour($jour);
    }

    /**
     * R5 : Vérifie si une date appartient à la haute saison.
     */
    public function estHauteSaison(string $date): bool
    {
        return $this->getCoefficientSaison($date) === 150;
    }

    /**
     * R6 : Retourne le coefficient du week-end.
     */
    public function getCoefficientWeekEnd(string $date): int
    {
        $jourSemaine = (int) $this->convertirDate($date)->format('N');

        return \in_array($jourSemaine, [5, 6], true) ? 120 : 100;
    }

    /**
     * R6 : Calcule le prix d'une nuit.
     *
     * Prix = base × saison × week-end / 10 000
     */
    public function calculerPrixNuit(int $prixBase, string $date): int
    {
        if ($prixBase < 0) {
            throw new InvalidArgumentException("Le prix de base doit être positif ou nul.");
        }

        $dateObj = $this->convertirDate($date);
        $saison = $this->coefficientPourJour($dateObj->format('m-d'));
        $jourSemaine = (int) $dateObj->format('N');
        $weekEnd = \in_array($jourSemaine, [5, 6], true) ? 120 : 100;

        return intdiv($prixBase * $saison * $weekEnd + 5000, 10000);
    }

    /**
     * R7 : Détermine la durée minimale d'un séjour.
     *
     * 5 nuits : période du 24 décembre au 1er janvier inclus.
     * 3 nuits : au moins une nuit en haute saison.
     * 1 nuit : autres périodes.
     *
     * $nuits : tableau de dates au format AAAA-MM-JJ.
     */
    public function calculerDureeMinimale(array $nuits): int
    {
        if (empty($nuits)) {
            throw new InvalidArgumentException("Le séjour doit contenir au moins une nuit.");
        }

        $contientHauteSaison = false;

        foreach ($nuits as $nuit) {
            $jour = $this->convertirDate($nuit)->format('m-d');
            if ($jour >= '12-24' || $jour <= '01-01') {
                return 5;
            }

            if ($this->coefficientPourJour($jour) === 150) {
                $contientHauteSaison = true;
            }
        }

        return $contientHauteSaison ? 3 : 1;
    }

    /**
     * R7 : Vérifie si le séjour respecte la durée minimale.
     */
    public function verifierDureeMinimale(array $nuits): bool
    {
        return \count($nuits) >= $this->calculerDureeMinimale($nuits);
    }
}