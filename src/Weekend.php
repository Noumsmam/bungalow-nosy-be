<?php
    declare(strict_types=1);
    namespace Bungalows;

    final class Weekend {
        public static function getPourcentage(string $date): int
    {
        $jour = (int) Dates::lire($date)->format('N'); // 1 = lundi ... 7 = dimanche
        if ($jour === 5 || $jour === 6) {
            return 120;
        }
        return 100;
    }
    }
?>