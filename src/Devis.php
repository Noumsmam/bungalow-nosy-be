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

        public static function verifierAdulte(array $demande):bool {
            $check = true;
            if($demande['adultes']<1) {
                $check = false;
            }
            return $check;
        }

        public static function verifierDureeSejour(int $ecart): bool{
            $check = true;
            if($ecart > 30) {
                $check = false;
            }
            return $check; 
        }

        /**
         * @return array{
         *   nuits: int,
         *   detail: array<array{0: string, 1: int}>,
         *   sous_total: int,
         *   remise_type: string,
         *   remise_pourcentage: int,
         *   remise: int,
         *   net: int,
         *   taxe: int,
         *   total: int,
         *   acompte: int
         * }
         */
        public static function calculerMontant(
            int $prixBase,
            string $email,
            string $arrivee,
            string $depart,
            int $adultes,
            string $jour
        ): array {
            $nuits = Dates::nuits($arrivee, $depart);
            $detail = [];
            $sousTotal = 0;

            foreach ($nuits as $nuit) {
                $saisonPourcentage = (int) round(Saison::coefficient($nuit) * 100);
                $weekendPourcentage = Weekend::getPourcentage($nuit);
                $prixNuit = intdiv(
                    $prixBase * $saisonPourcentage * $weekendPourcentage + 5000,
                    10000
                );
                $detail[] = [$nuit, $prixNuit];
                $sousTotal += $prixNuit;
            }

            $pourcentageRemise = Remise::pourcentage(
                $email,
                $arrivee,
                $depart,
                $jour
            );
            $pourcentageLongueDuree = Remise::longueDuree($arrivee, $depart);
            $typeRemise = $pourcentageRemise === 0
                ? 'aucune'
                : ($pourcentageRemise === $pourcentageLongueDuree ? 'longue durée' : 'fidélité');
            $remise = Remise::montant(
                $email,
                $arrivee,
                $depart,
                $jour,
                $sousTotal,
                $pourcentageRemise
            );
            $net = $sousTotal - $remise;
            $taxe = Remise::calculerTaxe($adultes, $arrivee, $depart);
            $total = $net + $taxe;
            $acompte = Remise::calculerAcompte($net, $arrivee, $jour);

            return [
                'nuits' => count($nuits),
                'detail' => $detail,
                'sous_total' => $sousTotal,
                'remise_type' => $typeRemise,
                'remise_pourcentage' => $pourcentageRemise,
                'remise' => $remise,
                'net' => $net,
                'taxe' => $taxe,
                'total' => $total,
                'acompte' => $acompte,
            ];
        }

    }
?>