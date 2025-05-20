<?php
// RH_interface.php
session_start();
require 'configue.php';

// Fonction pour vérifier si un type de congé déduit du solde
function typeCongeDeduitSolde($type_conge) {
    $types_sans_deduction = [
        'Congé maladie',
        'Congé maternité',
        'Congé paternité',
        'Congé sans solde'
    ];
    return !in_array($type_conge, $types_sans_deduction);
}

// Vérification de la session
if (!isset($_SESSION['users']) || $_SESSION['users']['type_user'] != 'RH') {
    header('Location: login.php');
    exit;
}

$user = $_SESSION['users'];
$error = '';
$success = '';

// Traitement des actions sur les demandes
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $id = $_POST['id'];
        $action = $_POST['action'];
        
        // Démarrer une transaction
        $pdo->beginTransaction();
        
        // Récupérer les informations du congé avec verrouillage
        $stmt = $pdo->prepare("
            SELECT c.*, u.nom, u.prenom, u.matricule, u.poste, u.date_embauche, u.solde
            FROM conge c
            JOIN users u ON c.matricule = u.matricule
            WHERE c.idconge = ? FOR UPDATE
        ");
        $stmt->execute([$id]);
        $conge = $stmt->fetch();

        if (!$conge) {
            throw new Exception("Demande de congé non trouvée");
        }

        if ($action == 'refuser') {
            // Vérifier si le congé n'est pas déjà validé ou refusé
            if ($conge['status'] !== 'en_attente') {
                throw new Exception("Cette demande a déjà été traitée");
            }

            // Récupérer la justification
            $justification = isset($_POST['justification']) ? trim($_POST['justification']) : null;
            
            if (empty($justification)) {
                throw new Exception("Une justification est requise pour refuser une demande");
            }

            // Mettre à jour le statut du congé avec la justification
            $stmt = $pdo->prepare("
                UPDATE conge 
                SET status = 'refuse',
                    date_validation = NOW(),
                    nom_responsable = ?,
                    justification = ?
                WHERE idconge = ?
            ");
            $stmt->execute([$user['nom'], $justification, $id]);

        // Valider la transaction
        $pdo->commit();
            $success = "La demande a été refusée avec succès";
        }

    } catch (Exception $e) {
        // Annuler la transaction en cas d'erreur
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $error = $e->getMessage();
    }
}

// Récupérer toutes les demandes de congés avec les informations utilisateur
$stmt = $pdo->prepare("
    SELECT c.*, u.nom, u.prenom, u.poste,
           DATEDIFF(c.date_fin, c.date_debut) + 1 as duree_totale
    FROM conge c 
    JOIN users u ON c.matricule = u.matricule 
    ORDER BY 
        CASE 
            WHEN c.status = 'en_attente' THEN 1
            WHEN c.status = 'approuve' THEN 2
            WHEN c.status = 'refuse' THEN 3
            ELSE 4
        END,
        c.datedemande DESC
");
$stmt->execute();
$conges = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Interface RH - Gestion des Congés</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary-color: #1a4c8b;
            --primary-dark: #0f3b6f;
            --primary-light: #3371c3;
            --accent-color: #d4af37;
            --light-bg: #f8f9fa;
            --sidebar-width: 260px;
            --header-height: 60px;
            --card-shadow: 0 4px 12px rgba(0,0,0,0.08);
            --transition-speed: 0.3s;
        }
        
        body {
            font-family: 'Poppins', 'Segoe UI', sans-serif;
            background-color: #f0f3f8;
            color: #333;
            margin: 0;
            padding: 0;
        }
        
        /* Header */
        .header {
            height: var(--header-height);
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--primary-dark) 100%);
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            z-index: 100;
            display: flex;
            align-items: center;
            padding: 0 20px;
            justify-content: space-between;
        }
        
        .logo-container {
            display: flex;
            align-items: center;
        }
        
        .logo {
            height: 40px;
            margin-right: 15px;
        }
        
        .app-title {
            color: white;
            font-size: 1.4rem;
            font-weight: 600;
            margin: 0;
        }
        
        .header-actions {
            display: flex;
            align-items: center;
        }
        
        .user-info {
            color: white;
            margin-right: 20px;
            display: flex;
            align-items: center;
        }
        
        .user-avatar {
            width: 35px;
            height: 35px;
            border-radius: 50%;
            background-color: rgba(255,255,255,0.2);
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 10px;
        }
        
        .header-btn {
            background-color: rgba(255,255,255,0.15);
            color: white;
            border: none;
            padding: 8px 16px;
            border-radius: 6px;
            margin-left: 10px;
            transition: all 0.2s;
            font-weight: 500;
            text-decoration: none;
            display: flex;
            align-items: center;
        }
        
        .header-btn:hover {
            background-color: rgba(255,255,255,0.25);
            color: white;
        }
        
        .header-btn i {
            margin-right: 6px;
        }
        
        .logout-btn {
            background-color: rgba(255,255,255,0.9);
            color: var(--primary-color);
        }
        
        .logout-btn:hover {
            background-color: white;
            color: var(--primary-dark);
        }
        
        /* Main container */
        .main-container {
            margin-top: calc(var(--header-height) + 20px);
            padding: 20px;
        }
        
        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
        }
        
        .page-title {
            font-size: 1.8rem;
            font-weight: 600;
            color: var(--primary-dark);
            margin: 0;
        }
        
        /* Card styles */
        .card {
            background-color: white;
            border-radius: 10px;
            box-shadow: var(--card-shadow);
            border: none;
            margin-bottom: 25px;
        }
        
        .card-header {
            background-color: white;
            border-bottom: 1px solid rgba(0,0,0,0.1);
            padding: 20px;
            font-weight: 600;
            color: var(--primary-dark);
            border-top-left-radius: 10px !important;
            border-top-right-radius: 10px !important;
        }
        
        .card-body {
            padding: 20px;
        }
        
        /* Alert styles */
        .alert {
            border-radius: 8px;
            padding: 16px;
            margin-bottom: 25px;
            border-left: 4px solid;
        }
        
        .alert-success {
            background-color: #e6f7e9;
            border-color: #28a745;
            color: #1e7e34;
        }
        
        .alert-danger {
            background-color: #f8d7da;
            border-color: #dc3545;
            color: #721c24;
        }
        
        .alert i {
            margin-right: 10px;
        }
        
        /* Table styling */
        .table-container {
            overflow-x: auto;
            border-radius: 10px;
            box-shadow: var(--card-shadow);
        }
        
        .table {
            width: 100%;
            margin-bottom: 0;
            color: #212529;
            border-collapse: collapse;
        }
        
        .table thead {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--primary-dark) 100%);
            color: white;
        }
        
        .table thead th {
            padding: 16px;
            font-weight: 600;
            border: none;
            white-space: nowrap;
        }
        
        .table tbody tr {
            transition: background-color 0.2s;
        }
        
        .table tbody tr:hover {
            background-color: rgba(0,0,0,0.02);
        }
        
        .table tbody td {
            padding: 16px;
            vertical-align: middle;
            border-top: 1px solid #e9ecef;
        }
        
        /* Badge styling */
        .badge {
            padding: 8px 12px;
            font-weight: 500;
            border-radius: 30px;
            font-size: 0.8rem;
        }
        
        .bg-success {
            background-color: #28a745 !important;
        }
        
        .bg-danger {
            background-color: #dc3545 !important;
        }
        
        .bg-warning {
            background-color: #ffc107 !important;
            color: #212529;
        }
        
        .bg-secondary {
            background-color: #6c757d !important;
        }
        
        /* Button styling */
        .btn {
            padding: 8px 16px;
            border-radius: 6px;
            font-weight: 500;
            transition: all 0.2s;
        }
        
        .btn-success {
            background-color: #28a745;
            border-color: #28a745;
        }
        
        .btn-success:hover {
            background-color: #218838;
            border-color: #1e7e34;
        }
        
        .btn-danger {
            background-color: #dc3545;
            border-color: #dc3545;
        }
        
        .btn-danger:hover {
            background-color: #c82333;
            border-color: #bd2130;
        }
        
        .btn-secondary {
            background-color: #6c757d;
            border-color: #6c757d;
        }
        
        .btn-secondary:hover {
            background-color: #5a6268;
            border-color: #545b62;
        }
        
        .btn i {
            margin-right: 5px;
        }
        
        /* Modal styling */
        .modal-content {
            border-radius: 10px;
            border: none;
            box-shadow: 0 5px 20px rgba(0,0,0,0.15);
        }
        
        .modal-header {
            background-color: var(--primary-color);
            color: white;
            border-top-left-radius: 10px;
            border-top-right-radius: 10px;
            border-bottom: none;
            padding: 20px;
        }
        
        .modal-header .btn-close {
            filter: brightness(0) invert(1);
            opacity: 0.8;
        }
        
        .modal-body {
            padding: 25px;
        }
        
        .modal-footer {
            border-top: 1px solid #dee2e6;
            padding: 20px;
        }
        
        /* Form controls */
        .form-label {
            font-weight: 500;
            margin-bottom: 8px;
            color: #495057;
        }
        
        .form-control {
            padding: 12px;
            border-radius: 6px;
            border: 1px solid #ced4da;
            transition: border-color 0.2s;
        }
        
        .form-control:focus {
            border-color: var(--primary-light);
            box-shadow: 0 0 0 0.25rem rgba(26, 76, 139, 0.25);
        }
        
        /* Responsive designs */
        @media (max-width: 992px) {
            .page-header {
                flex-direction: column;
                align-items: flex-start;
            }
            
            .page-title {
                margin-bottom: 15px;
            }
        }
        
        @media (max-width: 768px) {
            .header {
                padding: 0 15px;
            }
            
            .user-info span {
                display: none;
            }
            
            .app-title {
                font-size: 1.1rem;
            }
            
            .header-btn {
                padding: 6px 10px;
                font-size: 0.9rem;
            }
            
            .header-btn span {
                display: none;
            }
            
            .header-btn i {
                margin-right: 0;
            }
        }
    </style>
</head>
<body>
    <header class="header">
        <div class="logo-container">
            <img class="logo" src="data:image/LOGO1.png" alt="Logo Entreprise">
            <h1 class="app-title">Gestion des Congés</h1>
        </div>
        <div class="header-actions">
            <div class="user-info">
                <div class="user-avatar">
                    <i class="fas fa-user"></i>
                </div>
                <span><?php echo htmlspecialchars($user['prenom'] . ' ' . $user['nom']); ?></span>
            </div>
            <a href="jourFérié.php" class="header-btn">
                <i class="fas fa-calendar-alt"></i>
                <span>Gérer les jours fériés</span>
            </a>
            <a href="logout.php" class="header-btn logout-btn">
                <i class="fas fa-sign-out-alt"></i>
                <span>Déconnexion</span>
            </a>
        </div>
    </header>

    <div class="container main-container">
        <div class="page-header">
            <h2 class="page-title">
                <i class="fas fa-clipboard-list me-2"></i>Gestion des demandes de congés
            </h2>
        </div>
        
        <?php if ($error): ?>
            <div class="alert alert-danger">
                <i class="fas fa-exclamation-circle"></i>
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i>
                <?php echo htmlspecialchars($success); ?>
            </div>
        <?php endif; ?>

        <div class="card">
            <div class="card-header">
                <i class="fas fa-list me-2"></i>Liste des demandes
            </div>
            <div class="card-body p-0">
                <div class="table-container">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>N°</th>
                                <th>Employé</th>
                                <th>Type</th>
                                <th>Date début</th>
                                <th>Date fin</th>
                                <th>Jours</th>
                                <th>Solde avant</th>
                                <th>Solde après</th>
                                <th>Date demande</th>
                                <th>Statut</th>
                                <th>Responsable</th>
                                <th>Date validation</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($conges as $conge): ?>
                                <tr>
                                    <td><?= htmlspecialchars($conge['idconge']) ?></td>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <div class="user-avatar me-2" style="background-color: #e9ecef; color: #495057;">
                                                <?= strtoupper(substr($conge['prenom'], 0, 1)) ?>
                                            </div>
                                            <?= htmlspecialchars($conge['prenom'] . ' ' . $conge['nom']) ?>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="badge bg-light text-dark">
                                            <?= htmlspecialchars($conge['type_congé']) ?>
                                        </span>
                                    </td>
                                    <td><?= htmlspecialchars($conge['date_debut']) ?></td>
                                    <td><?= htmlspecialchars($conge['date_fin']) ?></td>
                                    <td><span class="badge bg-info text-white"><?= htmlspecialchars($conge['solde_avant'] - $conge['solde_apres']) ?></span></td>
                                    <td><?= htmlspecialchars($conge['solde_avant']) ?></td>
                                    <td><?= htmlspecialchars($conge['solde_apres']) ?></td>
                                    <td><?= htmlspecialchars($conge['datedemande']) ?></td>
                                    <td>
                                        <span class="badge bg-<?= 
                                            $conge['status'] == 'approuve' ? 'success' : 
                                            ($conge['status'] == 'refuse' ? 'danger' : 
                                            ($conge['status'] == 'annule' ? 'secondary' : 'warning')) ?>">
                                            <?= htmlspecialchars($conge['status'] == 'approuve' ? 'Validé' : 
                                                ($conge['status'] == 'refuse' ? 'Refusé' : 
                                                ($conge['status'] == 'annule' ? 'Annulé' : 'En attente'))) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php if ($conge['status'] == 'en_attente'): ?>
                                            <span class="text-muted">-</span>
                                        <?php else: ?>
                                            <?= htmlspecialchars($conge['nom_responsable'] ?? '-') ?>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($conge['status'] == 'en_attente'): ?>
                                            <span class="text-muted">-</span>
                                        <?php else: ?>
                                            <?= htmlspecialchars($conge['date_validation'] ?? '-') ?>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($conge['status'] == 'en_attente'): ?>
                                            <div class="d-flex gap-2">
                                                <a href="valider_conge.php?id=<?= $conge['idconge'] ?>" class="btn btn-sm btn-success">
                                                    <i class="fas fa-check"></i> Valider
                                                </a>
                                                <button type="button" class="btn btn-sm btn-danger" 
                                                        data-bs-toggle="modal" data-bs-target="#refuserModal<?= $conge['idconge'] ?>">
                                                    <i class="fas fa-times"></i> Refuser
                                                </button>
                                            </div>

                                            <!-- Modal de refus avec justification -->
                                            <div class="modal fade" id="refuserModal<?= $conge['idconge'] ?>" tabindex="-1" aria-hidden="true">
                                                <div class="modal-dialog">
                                                    <div class="modal-content">
                                                        <div class="modal-header">
                                                            <h5 class="modal-title">
                                                                <i class="fas fa-ban me-2"></i>
                                                                Refuser la demande de congé
                                                            </h5>
                                                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                                        </div>
                                                        <form method="POST">
                                                            <div class="modal-body">
                                                                <input type="hidden" name="id" value="<?= $conge['idconge'] ?>">
                                                                <input type="hidden" name="action" value="refuser">
                                                                
                                                                <div class="mb-3">
                                                                    <label for="justification<?= $conge['idconge'] ?>" class="form-label">
                                                                        <i class="fas fa-comment-alt me-2"></i>Motif du refus:
                                                                    </label>
                                                                    <textarea class="form-control" id="justification<?= $conge['idconge'] ?>" 
                                                                            name="justification" rows="3" required></textarea>
                                                                </div>
                                                                
                                                                <div class="alert alert-info">
                                                                    <i class="fas fa-info-circle me-2"></i>
                                                                    Cette justification sera visible par l'employé dans son historique de demandes.
                                                                </div>
                                                            </div>
                                                            <div class="modal-footer">
                                                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                                                                    <i class="fas fa-times me-2"></i>Annuler
                                                                </button>
                                                                <button type="submit" class="btn btn-danger">
                                                                    <i class="fas fa-ban me-2"></i>Confirmer le refus
                                                                </button>
                                                            </div>
                                                        </form>
                                                    </div>
                                                </div>
                                            </div>

                                            <div class="d-flex gap-2">
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            <?php if (empty($conges)): ?>
                                <tr>
                                    <td colspan="11" class="text-center py-5">
                                        <i class="fas fa-inbox fa-3x mb-3 text-muted"></i>
                                        <p class="lead text-muted">Aucune demande de congé à afficher</p>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>