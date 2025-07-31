<?php
session_start();
require_once 'configue.php';

// Vérifier si l'utilisateur est connecté
if (!isset($_SESSION['users'])) {
    http_response_code(403);
    echo json_encode(['error' => 'Accès non autorisé']);
    exit();
}

// Vérifier si l'ID du congé est fourni
if (!isset($_GET['id'])) {
    http_response_code(400);
    echo json_encode(['error' => 'ID du congé non fourni']);
    exit();
}

try {
    // Récupérer les détails du congé
    $stmt = $pdo->prepare("
        SELECT c.*, u.nom, u.prenom, u.matricule,
               DATEDIFF(c.date_fin, c.date_debut) + 1 as duree_totale
        FROM conge c 
        JOIN users u ON c.matricule = u.matricule 
        WHERE c.idconge = ?
    ");
    $stmt->execute([$_GET['id']]);
    $conge = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$conge) {
        http_response_code(404);
        echo json_encode(['error' => 'Congé non trouvé']);
        exit();
    }

    // Renvoyer les détails en JSON
    echo json_encode($conge);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Erreur lors de la récupération des détails']);
} 