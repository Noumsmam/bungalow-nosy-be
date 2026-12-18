<?php
declare(strict_types=1);

namespace Bungalows;

final class Disponibilite
{
    public static function estDisponible(array $reservations, int $idBungalow, string $arrivee, string $depart): bool
    {
        foreach ($reservations as $r) {
            if ($r['id_bungalow'] === $idBungalow && Dates::ecartJours($arrivee, $r['depart']) < 0 && Dates::ecartJours($depart, $r['arrivee']) > 0) {
                return false;
            }
        }
        return true;
    }
}
