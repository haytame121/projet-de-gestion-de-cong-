<?php
session_start();
require_once 'configue.php';

// Vérifier si l'utilisateur est connecté et est RH
if (!isset($_SESSION['users']) || $_SESSION['users']['type_user'] !== 'RH') {
    http_response_code(403);
    echo json_encode(['error' => 'Accès non autorisé']);
    exit();
}

// Vérifier si l'ID est fourni
if (!isset($_GET['id'])) {
    http_response_code(400);
    echo json_encode(['error' => 'ID non fourni']);
    exit();
}

try {
    // Récupérer les informations de l'employé
    $stmt = $pdo->prepare("
        SELECT id, matricule, nom, prenom, email, poste, 
               DATE_FORMAT(date_embauche, '%Y-%m-%d') as date_embauche, 
               solde
        FROM users 
        WHERE id = ? AND type_user = 'employe'
    ");
    $stmt->execute([$_GET['id']]);
    $employe = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$employe) {
        http_response_code(404);
        echo json_encode(['error' => 'Employé non trouvé']);
        exit();
    }

    // Renvoyer les données en JSON
    header('Content-Type: application/json');
    echo json_encode($employe);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Erreur lors de la récupération des données']);
} 