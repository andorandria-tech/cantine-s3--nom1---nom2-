<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use App\Database;

Flight::set('flight.views.path', __DIR__ . '/../views');

function afficherAccueil(
    PDO $pdo,
    ?string $message = null,
    string $type = 'succes',
    array $saisie = [],
    string $dateJour = '2026-03-02'
): void {
    Flight::render('accueil', [
        'reservations' => $pdo->query('SELECT * FROM reservations ORDER BY date_debut, id')->fetchAll(),
        'menus'        => $pdo->query('SELECT code, libelle, prix FROM menus ORDER BY prix')->fetchAll(),
        'message'      => $message,
        'type'         => $type,
        'saisie'       => $saisie,
        'dateJour'     => $dateJour,
    ]);
}

// T5 : Calcul du montant selon R5 (base + majoration), R6 (remise), R7 (arrondi centaine sup.)
function calculerMontant(int $prixCouvert, int $couverts, int $nbJours, int $ecartJours): int
{
    $repas = $couverts * $nbJours;
    $montant = $repas * $prixCouvert;

    // R5 : Majoration express de 10 % si écart de 2 à 4 jours
    if ($ecartJours >= 2 && $ecartJours <= 4) {
        $montant += intdiv($montant * 10, 100);
    }

    // R6 : Remise grand groupe de 10 % si repas >= 100
    if ($repas >= 100) {
        $montant -= intdiv($montant * 10, 100);
    }

    // R7 : Arrondi à la centaine d'Ariary supérieure
    $reste = $montant % 100;
    if ($reste > 0) {
        $montant += (100 - $reste);
    }

    return $montant;
}

// Page d'accueil : formulaire de réservation et liste des réservations.
Flight::route('GET /', function () {
    $pdo = Database::connexion();
    afficherAccueil($pdo);
});

// Traitement du formulaire de réservation (R1 à R7)
Flight::route('POST /reserver', function () {
    $pdo  = Database::connexion();
    $data = Flight::request()->data->getData();

    $client      = trim((string) ($data['client'] ?? ''));
    $menu        = trim((string) ($data['menu'] ?? ''));
    $couvertsStr = trim((string) ($data['couverts'] ?? ''));
    $dateDebut   = trim((string) ($data['date_debut'] ?? ''));
    $dateFin     = trim((string) ($data['date_fin'] ?? ''));
    $dateJour    = trim((string) ($data['date_jour'] ?? '2026-03-02'));

    // --- R1 : Saisies correctes ---
    $longueurClient = mb_strlen($client);
    if ($longueurClient < 1 || $longueurClient > 40) {
        afficherAccueil($pdo, 'R1 : Le nom du client doit contenir entre 1 et 40 caractères.', 'erreur', $data, $dateJour);
        return;
    }

    if (!ctype_digit($couvertsStr)) {
        afficherAccueil($pdo, 'R1 : Le nombre de couverts doit être un entier positif.', 'erreur', $data, $dateJour);
        return;
    }
    $couverts = (int) $couvertsStr;
    if ($couverts < 1 || $couverts > 50) {
        afficherAccueil($pdo, 'R1 : Le nombre de couverts par jour doit être compris entre 1 et 50.', 'erreur', $data, $dateJour);
        return;
    }

    $stmtMenu = $pdo->prepare('SELECT prix FROM menus WHERE code = :code');
    $stmtMenu->execute([':code' => $menu]);
    $prixCouvert = $stmtMenu->fetchColumn();
    if ($prixCouvert === false) {
        afficherAccueil($pdo, 'R1 : Menu inconnu.', 'erreur', $data, $dateJour);
        return;
    }

    // --- R2 : Dates correctes ---
    $dtJour  = DateTimeImmutable::createFromFormat('!Y-m-d', $dateJour);
    $dtDebut = DateTimeImmutable::createFromFormat('!Y-m-d', $dateDebut);
    $dtFin   = DateTimeImmutable::createFromFormat('!Y-m-d', $dateFin);

    if (
        !$dtJour || $dtJour->format('Y-m-d') !== $dateJour ||
        !$dtDebut || $dtDebut->format('Y-m-d') !== $dateDebut ||
        !$dtFin || $dtFin->format('Y-m-d') !== $dateFin
    ) {
        afficherAccueil($pdo, 'R2 : Les dates doivent être valides au format AAAA-MM-JJ.', 'erreur', $data, $dateJour);
        return;
    }

    if ($dtFin < $dtDebut) {
        afficherAccueil($pdo, 'R2 : La date de fin ne peut pas être avant la date de début.', 'erreur', $data, $dateJour);
        return;
    }

    $nbJours = (int) $dtDebut->diff($dtFin)->format('%a') + 1;
    if ($nbJours > 5) {
        afficherAccueil($pdo, 'R2 : La durée de réservation ne peut pas dépasser 5 jours.', 'erreur', $data, $dateJour);
        return;
    }

    // --- R3 : Délai de préparation (au moins 2 jours après la date du jour) ---
    $ecartJours = (int) $dtJour->diff($dtDebut)->format('%r%a');
    if ($ecartJours < 2) {
        afficherAccueil(
            $pdo,
            'R3 : Le premier jour doit tomber au moins 2 jours après la date du jour.',
            'erreur',
            $data,
            $dateJour
        );
        return;
    }

    // --- R4 : Disponibilité (max 120 couverts/jour) ---
    $capaciteMax = 120;
    $stmtDispo = $pdo->prepare(
        "SELECT COALESCE(SUM(couverts), 0)
         FROM reservations
         WHERE statut = 'confirmee'
           AND date_debut <= :jour
           AND date_fin >= :jour"
    );

    $jourCourant = $dtDebut;
    while ($jourCourant <= $dtFin) {
        $jourStr = $jourCourant->format('Y-m-d');
        $stmtDispo->execute([':jour' => $jourStr]);
        $couvertsDejaReserves = (int) $stmtDispo->fetchColumn();

        if (($couvertsDejaReserves + $couverts) > $capaciteMax) {
            $restant = max(0, $capaciteMax - $couvertsDejaReserves);
            afficherAccueil(
                $pdo,
                "R4 : Capacité dépassée le {$jourStr} (il ne reste que {$restant} couvert(s) disponible(s)).",
                'erreur',
                $data,
                $dateJour
            );
            return;
        }
        $jourCourant = $jourCourant->modify('+1 day');
    }

    // --- T5 : Calcul du montant (R5, R6, R7) ---
    $montant = calculerMontant((int) $prixCouvert, $couverts, $nbJours, $ecartJours);

    // Enregistrement en base avec le montant calculé
    $stmt = $pdo->prepare(
        'INSERT INTO reservations (client, menu, couverts, date_debut, date_fin, montant, statut, date_reservation)
         VALUES (:client, :menu, :couverts, :date_debut, :date_fin, :montant, :statut, :date_reservation)'
    );

    $stmt->execute([
        ':client'           => $client,
        ':menu'             => $menu,
        ':couverts'         => $couverts,
        ':date_debut'       => $dateDebut,
        ':date_fin'         => $dateFin,
        ':montant'          => $montant,
        ':statut'           => 'confirmee',
        ':date_reservation' => $dateJour,
    ]);

    $montantFormate = number_format($montant, 0, '', ' ');
    afficherAccueil(
        $pdo,
        "Réservation enregistrée avec succès — montant : {$montantFormate} Ar.",
        'succes',
        [],
        $dateJour
    );
});

// T6 : Annulation d'une réservation avec remboursement (R8)
Flight::route('POST /annuler/@id', function (string $id) {
    $pdo = Database::connexion();
    $data = Flight::request()->data->getData();
    $dateJour = trim((string) ($data['date_jour'] ?? '2026-03-02'));

    [$type, $message] = \App\Annulation::annuler($pdo, $id, $dateJour);
    afficherAccueil($pdo, $message, $type, [], $dateJour);
});

Flight::start();
