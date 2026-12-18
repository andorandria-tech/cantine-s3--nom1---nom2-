# NOTES du binôme

## Le binôme

| | Nom et prénom | Numéro d'étudiant | Identifiant GitHub ou GitLab |
|---|---|---|---|
| Étudiant A | Randriamampiadanirina Ando Nantenaina | ETU5033 | andorandria-tech |
| Étudiant B | RAVELOJAONA Narovana Andrandraina Francio | ETU5110 | narovanatwain123-design |


Adresse du dépôt public : 
https://github.com/andorandria-tech/cantine-s3--nom1---nom2-.git
---

## Aide-mémoire

### Flight : lire un formulaire et réafficher la page

```php
Flight::route('POST /reserver', function () {
    $donnees = Flight::request()->data->getData();   // tableau : nom du champ => valeur
    $client = $donnees['client'] ?? '';              // '' si le champ est absent

    // ... contrôles, enregistrement ...

    Flight::render('accueil', [
        // mêmes clés que dans la route GET / : reservations, menus, message, type, saisie, dateJour
    ]);
});

Flight::route('POST /annuler/@id', function (string $id) {
    // $id vient de l'adresse : /annuler/6 donne '6'
});
```

### PDO : requête préparée

```php
$pdo = Database::connexion();

$stmt = $pdo->prepare('SELECT prix FROM menus WHERE code = :code');
$stmt->execute([':code' => $menu]);
$prix = $stmt->fetchColumn();        // false si aucune ligne

$stmt = $pdo->prepare('SELECT * FROM reservations WHERE id = :id');
$stmt->execute([':id' => $id]);
$ligne = $stmt->fetch();             // tableau, ou false si aucune ligne
```

- `INSERT` et `UPDATE` : même principe, avec `execute([...])`. `$pdo->lastInsertId()` donne le numéro créé.
- `SUM(colonne)` additionne, `COALESCE(SUM(colonne), 0)` donne 0 quand il n'y a aucune ligne.
- Les dates `AAAA-MM-JJ` se comparent comme du texte : `'2026-03-10' <= '2026-03-12'` est vrai, en PHP comme en SQL.

### Dates en PHP

```php
// Écart en jours entre deux dates (négatif si la seconde est avant la première)
$a = new DateTime('2026-03-02');
$b = new DateTime('2026-03-10');
$ecart = (int) $a->diff($b)->format('%r%a');      // 8

// Vérifier qu'une date existe vraiment
$d = DateTime::createFromFormat('!Y-m-d', $texte);
$valide = $d !== false && $d->format('Y-m-d') === $texte;   // 2026-02-30 : faux

// Passer au jour suivant
$jour = new DateTime('2026-03-10');
$jour->modify('+1 day');                           // 2026-03-11
```

### Argent : entiers seulement

```php
$dixPourCent = intdiv($montant * 10, 100);   // division entière : pas de virgule
```

Pour l'arrondi à la centaine supérieure, les résultats à obtenir sont : 4 950 → 5 000, 5 000 → 5 000, 5 001 → 5 100.
Cherchez une méthode avec `intdiv` ou avec `%` (le reste de la division), puis vérifiez-la sur ces trois valeurs.

---

## Nos décisions

(Écrivez ici les choix du binôme : où se trouve chaque règle, pourquoi, les difficultés.)

---

## Réponses aux questions de réflexion

### Niveau 1

1. Les contrôles du navigateur (`type="number"`, `type="date"`) peuvent être contournés très facilement (via l'inspecteur du navigateur ou en envoyant une requête HTTP directe avec `curl`). Il est donc indispensable de valider toutes les données côté serveur en PHP pour garantir la sécurité et l'intégrité de la base de données.
2. Cette règle est appliquée dans la requête SQL de vérification de disponibilité (R4) avec la condition `WHERE statut = 'confirmee'`. Si on l'oubliait, les couverts des réservations annulées resteraient comptés dans le total quotidien, et Mme Hanta verrait des refus « R4 » injustifiés alors que des places sont disponibles.
3. Vérifier les règles dans un ordre fixe permet de contrôler d'abord le format et la validité des saisies (R1, R2) avant d'effectuer des calculs de délai (R3) ou des requêtes en base (R4), tout en garantissant un comportement prévisible. Par exemple, si on saisit `0` couvert (viole R1) pour un début le jour même `2026-03-02` (viole R3), c'est l'erreur **R1** qui s'affiche car R1 est vérifiée en premier.


### Niveau 2

1. **Pourquoi garde-t-on l'argent en entiers (Ariary) plutôt qu'en nombres à virgule ?**
   Les nombres à virgule flottante (`float`) sont stockés en binaire par l'ordinateur, ce qui entraîne des imprécisions d'arrondi sur certains nombres décimaux. En PHP, l'expression `0.1 + 0.2 == 0.3` renvoie `false` (car `0.1 + 0.2` vaut en réalité `0.30000000000000004`). Utiliser uniquement des nombres entiers en Ariary avec la division entière (`intdiv`) garantit des calculs financiers exacts, sans perte ni centime fantôme.

2. **Pourquoi marquer la réservation « annulée » plutôt que de supprimer la ligne ?**
   Conserver la ligne avec `statut = 'annulee'` permet de garder un historique comptable et administratif complet. Si on supprimait la ligne, on perdrait notamment :
   - la **date d'annulation** (`date_annulation`), indispensable pour justifier le pourcentage de remboursement appliqué selon le délai ;
   - le **montant initial et le montant remboursé** (`montant` et `remboursement`), nécessaires pour la comptabilité de la cantine et les justificatifs client.

3. **Pourquoi passer la date du jour en paramètre plutôt que de lire l'horloge du serveur ?**
   Passer la date du jour en paramètre offre deux avantages majeurs pour les tests :
   - **Reproductibilité :** Les jeux d'essai (comme ceux fixés au `2026-03-02`) donnent toujours exactement le même résultat, quelle que soit la date réelle à laquelle on exécute le programme ou la correction.
   - **Simulation des délais :** On peut tester facilement tous les cas limites dans le temps (par exemple simuler le `2026-03-06` pour vérifier un remboursement à 50 % sur une réservation commençant le `2026-03-11`) sans avoir à modifier l'horloge système de l'ordinateur.

