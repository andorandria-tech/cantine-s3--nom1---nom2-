# Journal IA : ETU5033

- **Nom et prénom** : Randriamampiadanirina Ando Nantenaina
- **Numéro d'étudiant** : ETU5033

## Usages de l'IA

Une ligne par demande.

| N° | Date | Outil | Demande (résumé) | Réponse : gardée, modifiée ou rejetée (pourquoi) | Vérification faite | Hash du commit |
|---|---|---|---|---|---|---|
| 1 | 2026-12-18 | Gemini | Structure de la route `POST /reserver` avec Flight PHP et PDO (T1) | Gardée et adaptée aux variables de `views/accueil.php` | Test d'ajout d'une réservation sur `localhost:8000` | `d69a4d7` |
| 2 | 2026-12-18 | Gemini | Aide sur la validation des dates `AAAA-MM-JJ` et relecture des règles R1-R4 (T4) | Modifiée : correction de la capacité max à 120 et du délai à 2 jours | Passage des 24 jeux d'essai `N1-01` à `N1-24` | `695784b` |
| 3 | 2026-12-18 | Gemini | Implémentation de la route `POST /annuler/@id` et calcul du remboursement R8 avec `intdiv` (T6) | Gardée dans `src/Annulation.php` | Tests sur `localhost:8000` et via `curl` (`N2-10` à `N2-19`) | `<hash_T6>` |
| 4 | 2026-12-18 | Gemini | Résolution de conflits Git (`git stash`, `git pull`, `git tag`) et relecture de `NOTES.md` (T7-T8) | Gardée et adaptée aux réponses de mon binôme | Vérification de l'historique Git et des tags sur GitHub | `<hash_T8>` |

## Bilan personnel

- **Une réponse de l'IA que j'ai trouvée fausse ou incomplète, et comment je l'ai vu** : Au début, l'IA avait ajouté un repère pour les contrôles R1-R2 alors que je devais faire uniquement la tâche T1 (enregistrement simple avec montant à 0). Elle m'avait aussi proposé un code à mettre dans `public/index.php` que j'avais d'abord collé par erreur dans `views/accueil.php`, ce qui a provoqué une erreur PHP à l'affichage ; j'ai vu le problème grâce au message d'erreur dans le terminal et j'ai restauré la vue.
- **Une partie de mon code que je sais expliquer sans l'aide de l'IA** : Je comprends le fonctionnement général de la route `POST /reserver` et `POST /annuler/@id` dans `public/index.php` : comment on récupère les champs envoyés par le formulaire avec `Flight::request()->data`, comment on exécute une requête préparée (`prepare` et `execute`) pour enregistrer ou modifier la réservation en base SQLite, et comment `afficherAccueil` recharge la page avec un message vert ou rouge.