<?php
declare(strict_types=1);

namespace Bungalows;

final class Remise
{
    public static function longueDuree(string $arrivee, string $depart): int
    {
        $nbJours = Dates::ecartJours($arrivee, $depart);
        if ($nbJours >= 14) {
            return 15;
        } elseif ($nbJours >= 7) {
            return 10;
        } else {
            return 0;
        }
    }

    public static function estHauteSaison(string $date): bool
    {
        $dateValide = Dates::lire($date);
        if ($dateValide === null) {
            return false;
        }

        $mois = (int) $dateValide->format('n');
        $jour = (int) $dateValide->format('j');

        return ($mois === 7 && $jour >= 15)
            || $mois === 8
            || ($mois === 9 && $jour <= 15)
            || ($mois === 12 && $jour >= 15)
            || ($mois === 1 && $jour <= 5);
    }

    public static function fidelite(string $nomClient, string $arrivee, string $depart, string $jour): int
    {
        foreach (Dates::nuits($arrivee, $depart) as $nuit) {
            if (self::estHauteSaison($nuit)) {
                return 0;
            }
        }

        $nomClient = trim($nomClient);

        $db = Base::ouvrir();
        $query = $db->prepare(
            "SELECT COUNT(*)
             FROM reservation
             WHERE LOWER(TRIM(nom_client)) = LOWER(:nom_client)
               AND statut = 'CONFIRMEE'"
        );
        $query->execute(['nom_client' => $nomClient]);
        $count = (int) $query->fetchColumn();

        if ($count >= 5) {
            return 8;
        } elseif ($count >= 2) {
            return 5;
        }

        return 0;
    }

    public static function pourcentage(string $nomClient, string $arrivee, string $depart, string $jour): int
    {
        return max(
            self::longueDuree($arrivee, $depart),
            self::fidelite($nomClient, $arrivee, $depart, $jour)
        );
    }

    public static function montant(string $nomClient, string $arrivee, string $depart, string $jour, int $prixTotal): int
    {
        $pourcentage = self::pourcentage($nomClient, $arrivee, $depart, $jour);
        return (int) round($prixTotal * ($pourcentage / 100));
    }

    public static function calculerTaxe(int $idReservation, string $arrivee, string $depart): int
    {
        $db = Base::ouvrir();
        $stmt = $db->prepare('
            SELECT adultes FROM reservation WHERE id = :id
        ');
        $stmt->execute(['id' => $idReservation]);
        $nbrAdultes = (int) $stmt->fetchColumn();

        $nbNuits = Dates::Nuits($arrivee, $depart);
        $nbrNuits = count($nbNuits);
        $taxeParNuit = 2000;
        if ($nbrNuits > 7) {
            return (int) round(7 * $taxeParNuit * $nbrAdultes);
        }
        return (int) round($nbrNuits * $taxeParNuit * $nbrAdultes);
    }

    public static function calculerAcompte(int $net, string $arrivee, string $jour): int
    {
        $dateArrivee = Dates::lire($arrivee);
        $dateJour = Dates::lire($jour);
        if ($net < 0 || $dateArrivee === null || $dateJour === null || $dateArrivee < $dateJour) {
            throw new \InvalidArgumentException('Le net et les dates de calcul de l’acompte doivent être valides.');
        }

        $joursAvantArrivee = Dates::ecartJours($jour, $arrivee);
        if ($joursAvantArrivee < 7) {
            return $net;
        }

        $milliers = intdiv($net, 10000) * 3
            + intdiv(($net % 10000) * 3 + 9999, 10000);

        return min($net, $milliers * 1000);
    }
}
