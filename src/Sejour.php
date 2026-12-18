<?php
declare(strict_types=1);

namespace Bungalows;

final class Sejour {
    private static function estFetes(string $date): bool
    {
        $mmjj = (int) substr($date, 5, 2) * 100 + (int) substr($date, 8, 2);
        return $mmjj >= 1224 || $mmjj <= 101;
    }

    public static function nuits(string $arrivee, string $depart): int
    {
        $minimum = 1;

        foreach (Dates::nuits($arrivee, $depart) as $nuit) {
            if (self::estFetes($nuit)) {
                return 5;
            }
            if (Saison::coefficient($nuit) === 1.5) {
                $minimum = 3;
            }
        }
        return $minimum;
    }

    public static function estRespecte(string $arrivee, string $depart): bool
    {
        $nbNuits = Dates::ecartJours($arrivee, $depart);
        return $nbNuits >= self::nuits($arrivee, $depart);
    }
}