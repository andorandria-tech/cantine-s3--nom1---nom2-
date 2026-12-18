<?php

declare(strict_types=1);

namespace App;

use DateTimeImmutable;
use PDO;

class Annulation
{
    /**
     * Applique la règle R8 pour annuler une réservation.
     * Retourne ['succes'|'erreur', 'Message à afficher'].
     */
    public static function annuler(PDO $pdo, string $idStr, string $dateJourStr): array
    {
        // 1. Vérifier que l'identifiant est un entier valide et existe en base
        if (!ctype_digit($idStr)) {
            return ['erreur', 'R8 : Numéro de réservation inconnu.'];
        }
        $id = (int) $idStr;

        $stmt = $pdo->prepare('SELECT * FROM reservations WHERE id = :id');
        $stmt->execute([':id' => $id]);
        $reservation = $stmt->fetch();

        if ($reservation === false) {
            return ['erreur', 'R8 : Numéro de réservation inconnu.'];
        }

        // 2. Vérifier que la réservation n'est pas déjà annulée
        if ($reservation['statut'] === 'annulee') {
            return ['erreur', 'R8 : Cette réservation est déjà annulée.'];
        }

        // 3. Valider la date du jour fournie
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateJourStr)) {
            return ['erreur', 'R8 : Date du jour invalide.'];
        }
        $dtJour = DateTimeImmutable::createFromFormat('!Y-m-d', $dateJourStr);
        if ($dtJour === false || $dtJour->format('Y-m-d') !== $dateJourStr) {
            return ['erreur', 'R8 : Date du jour invalide.'];
        }

        // 4. Calculer l'écart en jours entre date_jour et date_debut
        $dtDebut = DateTimeImmutable::createFromFormat('!Y-m-d', $reservation['date_debut']);
        $ecart = (int) $dtJour->diff($dtDebut)->format('%r%a');

        if ($ecart < 0) {
            return ['erreur', 'R8 : Impossible d\'annuler une réservation déjà commencée.'];
        }

        // 5. Calculer le pourcentage et le montant du remboursement (division entière)
        $pourcentage = 0;
        if ($ecart >= 7) {
            $pourcentage = 100;
        } elseif ($ecart >= 3) {
            $pourcentage = 50;
        }

        $montant = (int) $reservation['montant'];
        $remboursement = intdiv($montant * $pourcentage, 100);

        // 6. Mettre à jour la réservation (statut = 'annulee', date_annulation, remboursement)
        $update = $pdo->prepare(
            'UPDATE reservations
             SET statut = :statut, date_annulation = :date_annulation, remboursement = :remboursement
             WHERE id = :id'
        );
        $update->execute([
            ':statut'          => 'annulee',
            ':date_annulation' => $dateJourStr,
            ':remboursement'   => $remboursement,
            ':id'              => $id,
        ]);

        $rembFormate = number_format($remboursement, 0, '', ' ') . ' Ar';
        return [
            'succes',
            "Réservation n° {$id} annulée. Remboursement : {$rembFormate} ({$pourcentage} %)."
        ];
    }
}