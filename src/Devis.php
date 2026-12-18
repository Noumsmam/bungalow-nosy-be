<?php
    declare(strict_types=1);
    namespace Bungalows;

    final class Devis {
        public static function verifierEnfant(int $age,int $ageRequis): bool {
            if($age < $ageRequis) {
                return true;
            }
            return false;
        }

        public static function verifiercapacite(int $nombrePersonne,int $cap): bool {
            if($nombrePersonne > $cap) {
                return false;
            }
            return true;
        } 

        public static function varifierAdulteSejour(int $ecart,array $demande):bool {
            $check = true;

            if($ecart >= 30) {
                if($demande['adultes']<1) {
                    $check = false;
                }
            }
            return $check;

        }
        
    }
?>