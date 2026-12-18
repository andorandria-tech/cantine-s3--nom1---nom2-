<?php
function calculerMontant(int $prixUnitaire, int $couverts, int $nbJours, int $ecartJours): int {
    // 1. Calcul des repas et du prix de base (R5)
    $repas = $couverts * $nbJours;
    $montant = $repas * $prixUnitaire;

    // 2. Majoration express de 10 % si l'écart est entre 2 et 4 jours (R5)
    if ($ecartJours >= 2 && $ecartJours <= 4) {
        $montant += intdiv($montant * 10, 100);
    }

    // 3. Remise grand groupe de 10 % si 100 repas ou plus (R6)
    if ($repas >= 100) {
        $montant -= intdiv($montant * 10, 100);
    }

    // 4. Arrondi à la centaine d'Ariary supérieure (R7)
    $reste = $montant % 100;
    if ($reste > 0) {
        $montant += (100 - $reste);
    }

    return $montant;
}

// Récupérer le prix unitaire du menu choisi depuis la base
$stmtMenu = $db->prepare('SELECT prix FROM menus WHERE code = ?');
$stmtMenu->execute([$menu]);
$prixUnitaire = (int) $stmtMenu->fetchColumn();

// Calculer l'écart (en jours) entre $dateJour et $dateDebut
// et $nbJours entre $dateDebut et $dateFin (inclus)
$dtJour = new DateTime($dateJour);
$dtDebut = new DateTime($dateDebut);
$dtFin = new DateTime($dateFin);

$ecartJours = (int) $dtJour->diff($dtDebut)->format('%r%a');
$nbJours = (int) $dtDebut->diff($dtFin)->format('%a') + 1;

// Calculer le montant final
$montant = calculerMontant($prixUnitaire, $couverts, $nbJours, $ecartJours);

// Enregistrer en base avec $montant au lieu de 0...
// Et afficher le message de succès incluant le montant :
$message = "Réservation confirmée — montant " . number_format($montant, 0, ',', ' ') . " Ar.";

