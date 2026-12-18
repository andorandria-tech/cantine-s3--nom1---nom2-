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

// T1 : Traitement du formulaire de réservation (enregistrement avec montant = 0).
Flight::route('POST /reserver', function () {
    $pdo  = Database::connexion();
    $data = Flight::request()->data->getData();

    $client    = trim((string) ($data['client'] ?? ''));
    $menu      = trim((string) ($data['menu'] ?? ''));
    $couverts  = trim((string) ($data['couverts'] ?? ''));
    $dateDebut = trim((string) ($data['date_debut'] ?? ''));
    $dateFin   = trim((string) ($data['date_fin'] ?? ''));
    $dateJour  = trim((string) ($data['date_jour'] ?? '2026-03-02'));

    $stmt = $pdo->prepare(
        'INSERT INTO reservations (client, menu, couverts, date_debut, date_fin, montant, statut, date_reservation)
         VALUES (:client, :menu, :couverts, :date_debut, :date_fin, 0, :statut, :date_reservation)'
    );

    $stmt->execute([
        ':client'           => $client,
        ':menu'             => $menu,
        ':couverts'         => (int) $couverts,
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
