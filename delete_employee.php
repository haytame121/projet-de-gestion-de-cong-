<?php
session_start();
require_once 'configue.php';

// Vérifier si l'utilisateur est connecté et est RH
if (!isset($_SESSION['users']) || $_SESSION['users']['type_user'] !== 'RH') {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Accès non autorisé']);
    exit();
}

// Vérifier si la requête est en POST et contient les données nécessaires
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['action']) || $_POST['action'] !== 'delete_employee' || !isset($_POST['id'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Requête invalide']);
    exit();
}

try {
    // Supprimer directement l'employé
    $stmt = $pdo->prepare("DELETE FROM users WHERE id = ? AND type_user = 'employe'");
    $stmt->execute([$_POST['id']]);

    if ($stmt->rowCount() === 0) {
        throw new Exception("Employé non trouvé ou erreur lors de la suppression");
    }

    // Renvoyer une réponse de succès
    echo json_encode([
        'success' => true, 
        'message' => 'Employé supprimé avec succès'
    ]);

} catch (Exception $e) {
    // Renvoyer une réponse d'erreur
    http_response_code(500);
    echo json_encode([
        'success' => false, 
        'message' => $e->getMessage()
    ]);
} 