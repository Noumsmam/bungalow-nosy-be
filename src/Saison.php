<?php
declare(strict_types=1);

namespace Bungalows;

final class Saison
{
    public static function coefficient(string $date): float
    {
        $mmjj = (int) substr($date, 5, 2) * 100 + (int) substr($date, 8, 2);

        if ($mmjj >= 715 && $mmjj <= 915) {
            return 1.5;
        }
        if ($mmjj >= 1215 || $mmjj <= 105) {
            return 1.5;
        }
        if ($mmjj >= 501 && $mmjj <= 714) {
            return 1.2;
        }
        if ($mmjj >= 916 && $mmjj <= 1130) {
            return 1.2;
        }
        return 1.0;
    }

    public static function total(string $arrivee, string $depart): float
    {
        $total = 0.0;
        foreach (Dates::nuits($arrivee, $depart) as $nuit) {
            $total += self::coefficient($nuit);
        }
        return $total;
    }
}