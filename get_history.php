<?php
session_start();
require_once 'configue.php';

// Vérifier si l'utilisateur est connecté et est RH
if (!isset($_SESSION['users']) || !isset($_SESSION['users']['type_user']) || $_SESSION['users']['type_user'] !== 'RH') {
    header('HTTP/1.1 403 Forbidden');
    echo json_encode(['error' => 'Accès non autorisé']);
    exit();
}

// Vérifier si l'ID est fourni
if (!isset($_GET['id'])) {
    header('HTTP/1.1 400 Bad Request');
    echo json_encode(['error' => 'ID non fourni']);
    exit();
}

try {
    // Récupérer le matricule de l'employé
    $stmt = $pdo->prepare("SELECT matricule FROM users WHERE id = ? AND type_user = 'employée'");
    $stmt->execute([$_GET['id']]);
    $matricule = $stmt->fetchColumn();

    if (!$matricule) {
        throw new Exception("Employé non trouvé");
    }

    // Récupérer l'historique des congés
    $stmt = $pdo->prepare("
        SELECT 
            c.*,
            CASE 
                WHEN c.status = 'approuve' THEN 'success'
                WHEN c.status = 'refuse' THEN 'danger'
                WHEN c.status = 'en_attente' THEN 'warning'
                ELSE 'secondary'
            END as status_color,
            CASE 
                WHEN c.status = 'approuve' THEN 'Approuvé'
                WHEN c.status = 'refuse' THEN 'Refusé'
                WHEN c.status = 'en_attente' THEN 'En attente'
                ELSE c.status
            END as status_label
        FROM conge c 
        WHERE c.matricule = ? 
        ORDER BY c.datedemande DESC
    ");
    $stmt->execute([$matricule]);
    $conges = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Récupérer l'historique du solde
    $stmt = $pdo->prepare("
        SELECT 
            hs.*,
            CASE 
                WHEN hs.type_update = 'ajout' THEN 'success'
                WHEN hs.type_update = 'soustraction' THEN 'danger'
                ELSE 'info'
            END as type_color,
            CASE 
                WHEN hs.type_update = 'ajout' THEN 'Ajout'
                WHEN hs.type_update = 'soustraction' THEN 'Soustraction'
                ELSE hs.type_update
            END as type_label
        FROM historique_solde hs
        WHERE hs.id_user = ? 
        ORDER BY hs.date_update DESC
    ");
    $stmt->execute([$matricule]);
    $solde_history = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Retourner les données au format JSON
    header('Content-Type: application/json');
    echo json_encode([
        'conges' => $conges,
        'solde' => $solde_history
    ]);

} catch (Exception $e) {
    header('HTTP/1.1 500 Internal Server Error');
    echo json_encode(['error' => $e->getMessage()]);
} 