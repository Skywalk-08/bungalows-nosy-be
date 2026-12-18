# Journal de bord individuel

**Nom et prénom :** RABELAZA Aldine Windy Adriane
**Numéro étudiant :** ETU3901
**Binôme avec :** ANDRIAMANPIHANTONA Manantenasoa Hiraina  (ETU4365)

## Journal

| N° | Date et heure | Niveau | Tâche réalisée | Hash du commit | Jeu d'essai vérifié | Remarque |
|---|---|---|---|---|---|---|
| 0 | 18/12 11:56 | 1 | Disponibilité bungalow (R2) | `6bde4f6` | Ylang entre 2027-01-10 à 2027-01-14 |  |
| 1 | 18/12 12:21 | 2 | Classe NombreSejour | `ca2f3ba` | | |
| 2 | 18/12 12:29 | 2 | Calcul de la remise pour une longue durée (R8) | `e9a09f4` | | |
| 3 | 18/12 12:47 | 2 | Calcul de la remise pour les clients fidels (R9) | `7765c32` | R8 : un sejour de 7 nuits -> remise 10%, R9 : client de 5 sejours hors haute saison -> remise 8% | |
| 4 | 18/12 13:02 | 2 | Choix de remise - pas de cumuls de remise (R10) | `0d8758d` | une remise de longue durée de 8% et une remise de fidélité de 10% -> retenu 10% | |
| 5 | 18/12 13:11 | 2 | Calcul de la taxe (R11) | `3f78224` | un séjour de 14 jours pour 2 adultes, attendu:28000 Ar, obtenu:28000 Ar | |
| 6 | 18/12 13:28 | 2 | Calcul de l'accompte (R12) | `8d58f0e` | un net a payer de 612000 Ar pour une arrivée le 2027-02-04, attendu : 184000Ar, obtenu : 184000 Ar | |
| 7 | 18/12 14:14 | 2 | route complete du devis | `6ada94e` | vanille 4pl, 07-02-2027, 3 nuits, 2 adultes -> sous-total: 540000Ar, 0 remise, taxe : 12000Ar, accompte à payer : 162000Ar  | les jeux de données dans l'énoncé ne sont pas très claires |
| 8 | 18/12 15:18 | 3 | Classe Réservation | `48f8dea` |   | redondance de code , mauvaise conception |
| 9 | 18/12 15:52 | 3 | route /reserver | `f871835` | demande pour Vanille 4pl pour Randria Faly,08-02-2027->13-02-2027,3 adultes 1 enfant | |

## Relectures croisées

À la fin de chaque niveau, relisez le code de votre binôme et notez ici une remarque.

| Niveau | Hash relu | Remarque faite à l'autre | Suite donnée (hash) |
|---|---|---|---|
| 1 | | | |
| 2 | `b77dabc` | Utilisation de DateImmutable alors que le projet donné possède déjà une classe Dates.php pour gérer les dates | `8b7c399` |
| 3 | | | |

## Étiquettes de fin de niveau posées par moi

| Niveau | Étiquette Git | Hash |
|---|---|---|
| 1 | `niveau-1` | `6bde4f6` |
| 2 | `niveau-2` | `6ada94e` |
| 3 | `niveau-3` | `f871835` |
