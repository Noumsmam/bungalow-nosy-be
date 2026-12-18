# Notes du binôme

**Binôme :** RASOLONDRAIBE MAMINIAINA Nomen'Ny Avo et RABEFARIHY Rova Andrianina Lucas
**Groupe / classe :** B / grande salle 

## Répartition du travail

| Niveau | Personne A | Personne B |
|---|---|---|
| 1 | R1-R3-R4 | R2 |
| 2 | | |
| 3 | | |

## Architecture choisie

Classes créées dans `src/` et rôle de chacune (une ligne par classe).
Devis.php : Verfification pour un devis pour le niveau 1
Disponibilite.php : Verification des reservations pour le niveau 1

## Cas limites repérés (au moins 5)

| N° | Exigence | Cas limite | Décision prise | Comment vérifié |
|---|---|---|---|---|
| 1 | R3 | enfant de 12 ans  | garder une personne car le formulaire n exige pas l age des enfant  | |
| 2 | | | | |
| 3 | | | | |

## Table de décision de l'annulation

| Jours avant l'arrivée | Hors haute saison | Haute saison |
|---|---|---|
| | | |

## Réponses aux questions

1. La condition unique est la date de depart, il faut comparer la date de depart et la date d arrive des sejout
2. Il faut accepter une arrive pour un jour depart car un client ne pars pas la nuit. Dans la vie reel l exemple est que un client pars a midi et le nouveau client arrive l apres midi mais la chambre dois etre evacuer par l ancien locataire

## Bogue le plus instructif

Cinq lignes : le symptôme, la cause, la correction.
