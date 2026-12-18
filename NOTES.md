# Notes du binôme

**Binôme :** ANDRIAMAMPIHANTONA Manantenasoa Hiraina (A) et RABELAZA Aldine Windy Adriane (B)
**Groupe / classe :** (A : groupe A) (B : groupe B)

## Répartition du travail

| Niveau | Personne A | Personne B |
|---|---|---|
| 1 | Validation de la demande (R1, R3, R4) | Disponibilité (R2) |
| 2 | Saisons, week-end, séjour minimal (R5 à R7) | Remises, taxe, acompte (R8 à R12) |
| 3 | Annulation (R13, R14) | Réservation sûre (R9, R15) |

## Architecture choisie

Classes créées dans `src/` et rôle de chacune (une ligne par classe).

## Cas limites repérés (au moins 5)

| N° | Exigence | Cas limite | Décision prise | Comment vérifié |
|---|---|---|---|---|
| 1 | R2 – Disponibilité | Deux réservations se chevauchent d'une seule nuit | Refuser la deuxième réservation | Réservation du 10 au 14 janvier, puis du 13 au 15 janvier |
| 2 | R2 – Disponibilité | Un client part le même jour qu'un autre arrive | Autoriser la réservation, car le jour du départ n'est pas une nuit occupée | Réservation du 10 au 14 janvier, puis du 14 au 16 janvier |


## Table de décision de l'annulation

| Jours avant l'arrivée | Hors haute saison | Haute saison |
|---|---|---|
| | | |

## Réponses aux questions

1. deux séjours se chevauchent si `arrivée1 < départ2` et `départ1 > arrivée2`.
2. parce que le premier client libère le bungalow le matin et le suivant arrive ensuite. Ils ne partagent aucune nuit.

## Bogue le plus instructif

Cinq lignes : le symptôme, la cause, la correction.
