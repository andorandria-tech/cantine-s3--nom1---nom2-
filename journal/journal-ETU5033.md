# Journal de travail : ETU5033

- **Nom et prénom** : Randriamampiadanirina Ando Nantenaina
- **Numéro d'étudiant** : ETU5033
- **Rôle dans le binôme** : A
- **Dépôt** : https://github.com
- **Binôme** : RAVELOJAONA Narovana Andrandraina Francio (ETU5110)

## Journal des tâches

Une ligne par tâche (ou par correction importante).

| Date | Tâche | Hash du commit | Jeux d'essai vérifiés (numéros) | Relecture croisée (qui a relu, remarque) |
|---|---|---|---|---|
| 2026-12-18 | T1 : Route `POST /reserver` et enregistrement initial | `d69a4d7` | Test d'insertion valide avec montant 0 | Relu par B (ETU5110) : lecture des champs et redirection OK |
| 2026-12-18 | T4 : Relecture niveau 1, jeux d'essai et réponses `NOTES.md` | `695784b` | N1-01 à N1-24 | Relecture de T2/T3 (ETU5033) (ETU5110) : vérification de l'ordre R1→R4 et de la capacité 120 couverts |
| 2026-12-18 | T6 : Route `POST /annuler/@id` et règle R8 (`src/Annulation.php`) | `<hash_T6>` | N2-10 à N2-19 | Relu par B (ETU5110) et A (ETU5033): vérification des taux 100 %, 50 %, 0 % et des refus R8 |
| 2026-12-18 | T7 : Relecture croisée niveau 2 et vérification calcul du prix | `9c8362c` | N2-01 à N2-09 | Relecture de T5 (ETU5110) et A  (ETU5033) : vérification de `calculerMontant()` (R5, R6, R7 avec `intdiv`) |
| 2026-12-18 | T8 : Journaux individuels, tag `niveau-2` et vérification dépôt | `<hash_T8>` | Tous les cas N1 et N2 | Vérification finale du dépôt public, des tags et de `NOTES.md` |

## Difficultés rencontrées

- **Conflits Git lors des travaux simultanés** : en modifiant `public/index.php` et `NOTES.md` en parallèle avec mon binôme, `git pull` bloquait la fusion. Nous avons résolu cela en utilisant `git stash` avant `git pull`, puis `git stash pop` pour fusionner nos ajouts proprement.
- **Confusion entre deux dossiers locaux** : un dossier décompressé (`cantine-tp-s3`) coexistait avec le dépôt cloné (`cantine-s3--nom1---nom2-`). Nous avons rapatrié les fichiers modifiés dans le dépôt cloné et installé les dépendances avec `composer install`.
- **Validation des dates inexistantes** : PHP décale automatiquement une date comme `2026-02-30` vers mars ; il a fallu comparer le résultat reformaté (`$dt->format('Y-m-d') === $dateStr`) pour la rejeter en R2.

## Apprentissages

- J'ai compris pourquoi les calculs financiers doivent impérativement être faits en nombres entiers avec `intdiv` plutôt qu'en flottants, afin d'éviter les erreurs d'arrondi binaire.
- J'ai appris à structurer le travail collaboratif sur Git avec des commits atomiques par tâche, des tags de livraison (`niveau-1`, `niveau-2`) et la relecture croisée du code du binôme.
