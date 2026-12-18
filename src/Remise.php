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

    public static function fidelite(string $email, string $arrivee, string $depart, string $jour): int
    {
        foreach (Dates::nuits($arrivee, $depart) as $nuit) {
            if (self::estHauteSaison($nuit)) {
                return 0;
            }
        }

        $db = Base::ouvrir();
        $query = $db->prepare(
            "SELECT COUNT(*)
             FROM reservation
             WHERE LOWER(TRIM(email)) = LOWER(TRIM(:email))
               AND statut = 'CONFIRMEE'
               AND depart <= :jour"
        );
        $query->execute(['email' => trim($email), 'jour' => $jour]);
        $count = (int) $query->fetchColumn();

        if ($count >= 5) {
            return 8;
        } elseif ($count >= 2) {
            return 5;
        }

        return 0;
    }

    public static function pourcentage(string $email, string $arrivee, string $depart, string $jour): int
    {
        return max(
            self::longueDuree($arrivee, $depart),
            self::fidelite($email, $arrivee, $depart, $jour)
        );
    }

    public static function montant(
        string $email,
        string $arrivee,
        string $depart,
        string $jour,
        int $prixTotal,
        ?int $pourcentage = null
    ): int
    {
        $pourcentage ??= self::pourcentage($email, $arrivee, $depart, $jour);
        return intdiv($prixTotal * $pourcentage + 50, 100);
    }

    public static function calculerTaxe(int $adultes, string $arrivee, string $depart): int
    {
        $nuitsTaxees = min(7, count(Dates::nuits($arrivee, $depart)));
        return $nuitsTaxees * 2000 * $adultes;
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
