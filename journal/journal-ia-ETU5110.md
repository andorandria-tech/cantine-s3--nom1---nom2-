# Journal IA : ETU5110

- **Nom et prénom** : Ravelojaona Narovana Andrandraina Francio
- **Numéro d'étudiant** : ETU5110

## Usages de l'IA

Une ligne par demande.

| N° | Date | Outil | Demande (résumé) | Réponse : gardée, modifiée ou rejetée (pourquoi) | Vérification faite | Hash du commit |
|---|---|---|---|---|---|---|
| 1 | 2026-12-18 | Gemini | Résolution d'erreurs Git (`clone` bloqué, `composer.json` introuvable) et synchronisation avec le binôme. | **Gardée** : réorganisation des fichiers du kit à la racine du dépôt `cantine-s3--nom1---nom2-` et synchronisation via `fetch`/`reset`. | Exécution réussie de `composer install`, `php bin/init-db.php` et lancement sur `http://localhost:8000`. | `<hash_init>` |
| 2 | 2026-12-18 | Gemini | Aide à la démarche et au code PHP pour la tâche T3 (règles R3 délai et R4 disponibilité). | **Modifiée** : l'IA avait proposé initialement un délai de 1 jour et une capacité de 50 couverts ; nous avons corrigé à **2 jours** et **120 couverts/jour** selon `ENONCE.md`. | Tests manuels sur le formulaire avec les jeux d'essai `N1-15` à `N1-24` (refus R3/R4 et acceptation vérifiés). | `<hash_T3>` |
| 3 | 2026-12-18 | Gemini | Création de la fonction `calculerMontant()` pour T5 (R5 majoration, R6 remise, R7 arrondi) en entiers purs. | **Gardée et intégrée** dans `public/index.php` avec `intdiv()` et le modulo `% 100` pour l'arrondi à la centaine supérieure. | Vérification des montants calculés sur `http://localhost:8000` avec les jeux d'essai `N2-01` à `N2-09` (ex. `467 800 Ar` pour `N2-09`). | `<hash_T5>` |
| 4 | 2026-12-18 | Gemini | Aide à la rédaction des réponses de réflexion du niveau 2 (`NOTES.md`) et structuration des journaux. | **Modifiée** : reformulation et adaptation avec nos propres informations et nos numéros de jeux d'essai vérifiés. | Relecture croisée avec le binôme (`ETU5033`) et vérification du rendu Markdown sur GitHub. | `<hash_T7>` |

