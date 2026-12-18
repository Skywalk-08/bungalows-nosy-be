<?php
declare(strict_types=1);

namespace Bungalows;

final class ValidationDemande
{
    /**
     * Vérifie que les dates sont valides.
     * R1 : dates réelles, arrivée >= jour actuel et départ > arrivée.
     */
    public static function verifierDates(
        string $arrivee,
        string $depart,
        string $jour
    ): array {
        $dateArrivee = Dates::lire($arrivee);
        $dateDepart = Dates::lire($depart);
        $dateJour = Dates::lire($jour);

        if ($dateArrivee === null || $dateDepart === null || $dateJour === null) {
            return ['Dates invalides.'];
        }

        if ($arrivee < $jour) {
            return ["La date d'arrivée ne peut pas être dans le passé."];
        }

        if ($depart <= $arrivee) {
            return ["La date de départ doit être après la date d'arrivée."];
        }

        return [];
    }

    /**
     * Vérifie que le nombre de personnes respecte la capacité du bungalow.
     * R3 : un enfant compte pour une demi-place.
     */
    public static function verifierCapacite(
        int $adultes,
        int $enfants,
        int $capacite
    ): array {
        $placesNecessaires = $adultes + (int) ceil($enfants / 2);

        if ($placesNecessaires > $capacite) {
            return ["La capacité du bungalow est dépassée."];
        }

        return [];
    }

    /**
     * Vérifie le nombre minimum d'adultes et la durée maximale.
     * R4 : au moins un adulte et maximum 30 nuits.
     */
    public static function verifierDureeEtAdultes(
        int $nombreNuits,
        int $adultes
    ): array {
        $erreurs = [];

        if ($adultes < 1) {
            $erreurs[] = "Au moins un adulte est obligatoire.";
        }

        if ($nombreNuits > 30) {
            $erreurs[] = "Le séjour ne peut pas dépasser 30 nuits.";
        }

        return $erreurs;
    }

    /**
     * Regroupe les validations de la demande.
     */
    public static function validerDemande(
        array $saisie,
        array $bungalow,
        string $jour
    ): array {
        $erreurs = [];

        $arrivee = (string) ($saisie['arrivee'] ?? '');
        $depart = (string) ($saisie['depart'] ?? '');
        $adultes = (int) ($saisie['adultes'] ?? 0);
        $enfants = (int) ($saisie['enfants'] ?? 0);
        $capacite = (int) ($bungalow['capacite'] ?? 0);

        // 1. Vérifier les dates.
        $erreurs = self::verifierDates($arrivee, $depart, $jour);

        // Si les dates sont invalides, on arrête les autres validations.
        if (!empty($erreurs)) {
            return [
                'valide' => false,
                'erreurs' => $erreurs
            ];
        }

        // 2. Calculer le nombre de nuits.
        $nombreNuits = Dates::ecartJours($arrivee, $depart);

        // 3. Vérifier les adultes et la durée maximale.
        $erreurs = array_merge(
            $erreurs,
            self::verifierDureeEtAdultes($nombreNuits, $adultes)
        );

        // 4. Vérifier la capacité.
        $erreurs = array_merge(
            $erreurs,
            self::verifierCapacite($adultes, $enfants, $capacite)
        );

        return [
            'valide' => empty($erreurs),
            'erreurs' => $erreurs,
            'nombre_nuits' => $nombreNuits
        ];
    }
}