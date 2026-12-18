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

// Page d'accueil : formulaire de réservation et liste des réservations.
Flight::route('GET /', function () {
    $pdo = Database::connexion();
    afficherAccueil($pdo);
});

// T1 + T3 : Traitement du formulaire de réservation avec vérification R3 (délai) et R4 (disponibilité).
Flight::route('POST /reserver', function () {
    $pdo  = Database::connexion();
    $data = Flight::request()->data->getData();

    $client      = trim((string) ($data['client'] ?? ''));
    $menu        = trim((string) ($data['menu'] ?? ''));
    $couverts    = (int) ($data['couverts'] ?? 0);
    $dateDebut   = trim((string) ($data['date_debut'] ?? ''));
    $dateFin     = trim((string) ($data['date_fin'] ?? ''));
    $dateJour    = trim((string) ($data['date_jour'] ?? '2026-03-02'));

    // --- R3 : Vérification du délai de réservation ---
    // On calcule le nombre de jours entre $dateJour et $dateDebut
    $dtJour  = DateTimeImmutable::createFromFormat('Y-m-d', $dateJour);
    $dtDebut = DateTimeImmutable::createFromFormat('Y-m-d', $dateDebut);
    $dtFin   = DateTimeImmutable::createFromFormat('Y-m-d', $dateFin);

    if (!$dtJour || !$dtDebut || !$dtFin || $dtFin < $dtDebut) {
        afficherAccueil($pdo, 'Dates invalides.', 'erreur', $data, $dateJour);
        return;
    }

    // Délai minimal (ex: au moins 1 jour d'avance par rapport à $dateJour -> ajustez >= 1 ou >= 2 selon ENONCE.md)
    $delaiJours = (int) $dtJour->diff($dtDebut)->format('%r%a');
    if ($delaiJours < 1) {
        afficherAccueil(
            $pdo,
            'R3 : Le délai de réservation n\'est pas respecté (réservation trop tardive).',
            'erreur',
            $data,
            $dateJour
        );
        return;
    }

    // --- R4 : Vérification de la disponibilité (capacité maximale par jour) ---
    // Capacité max de la cantine (ajustez la valeur exacte selon ENONCE.md, ex: 30 ou 50 couverts)
    $capaciteMax = 50;

    // On vérifie jour par jour entre $dtDebut et $dtFin qu'on ne dépasse pas $capaciteMax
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

    // --- Enregistrement si R3 et R4 sont valides ---
    $stmt = $pdo->prepare(
        'INSERT INTO reservations (client, menu, couverts, date_debut, date_fin, montant, statut, date_reservation)
         VALUES (:client, :menu, :couverts, :date_debut, :date_fin, 0, :statut, :date_reservation)'
    );

    $stmt->execute([
        ':client'           => $client,
        ':menu'             => $menu,
        ':couverts'         => $couverts,
        ':date_debut'       => $dateDebut,
        ':date_fin'         => $dateFin,
        ':statut'           => 'confirmee',
        ':date_reservation' => $dateJour,
    ]);

    afficherAccueil(
        $pdo,
        'Réservation enregistrée avec succès.',
        'succes',
        [],
        $dateJour
    );
});

Flight::start();
