<?php
session_start();
require_once 'configue.php';

// Vérifier si l'utilisateur est connecté et est RH
if (!isset($_SESSION['users']) || 
    !isset($_SESSION['users']['type_user']) || 
    !isset($_SESSION['users']['matricule']) || 
    $_SESSION['users']['type_user'] !== 'RH') {
    header('Location: login.php');
    exit();
}

$user = $_SESSION['users'];
$error = '';
$success = '';

// Vérifier si le matricule existe dans la session
if (!isset($user['matricule'])) {
    header('Location: login.php');
    exit();
}

// Traitement de l'ajout d'un employé
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_employee') {
    try {
        // Générer un matricule unique
        $stmt = $pdo->query("SELECT MAX(CAST(SUBSTRING(matricule, 2) AS UNSIGNED)) as max_num FROM users WHERE matricule LIKE 'E%'");
        $result = $stmt->fetch();
        $next_num = ($result['max_num'] ?? 0) + 1;
        $matricule = 'E' . str_pad($next_num, 4, '0', STR_PAD_LEFT);

        // Vérifier si l'email existe déjà
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE email = ?");
        $stmt->execute([$_POST['email']]);
        if ($stmt->fetchColumn() > 0) {
            throw new Exception("Cet email existe déjà");
        }

        // Générer un mot de passe temporaire
        $temp_password = $matricule . date('Ymd');
        $hashed_password = password_hash($temp_password, PASSWORD_BCRYPT, ['cost' => 12]);
        
        // Insérer le nouvel employé
        $stmt = $pdo->prepare("
            INSERT INTO users (
                matricule, nom, prenom, email, poste, 
                date_embauche, solde, type_user, password
            ) VALUES (?, ?, ?, ?, ?, ?, ?, 'employée', ?)
        ");

        $stmt->execute([
            $matricule,
            $_POST['nom'],
            $_POST['prenom'],
            $_POST['email'],
            $_POST['poste'],
            $_POST['date_embauche'],
            $_POST['solde'],
            $hashed_password
        ]);

        $success = "L'employé a été ajouté avec succès. Le matricule est : " . $matricule . " et le mot de passe temporaire est : " . $temp_password;
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

// Traitement de la modification d'un employé
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'edit_employee') {
    try {
        // Vérifier si l'email existe déjà pour un autre employé
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE email = ? AND id != ?");
        $stmt->execute([$_POST['email'], $_POST['id']]);
        if ($stmt->fetchColumn() > 0) {
            throw new Exception("Cet email est déjà utilisé par un autre employé");
        }

        // Mettre à jour l'employé
        $stmt = $pdo->prepare("
            UPDATE users 
            SET nom = ?, 
                prenom = ?, 
                email = ?, 
                poste = ?, 
                date_embauche = ?, 
                solde = ?
            WHERE id = ?
        ");

        $stmt->execute([
            $_POST['nom'],
            $_POST['prenom'],
            $_POST['email'],
            $_POST['poste'],
            $_POST['date_embauche'],
            $_POST['solde'],
            $_POST['id']
        ]);

        $success = "L'employé a été modifié avec succès";
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

// Traitement de la suppression d'un employé
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete_employee') {
    try {
        // Démarrer une transaction
        $pdo->beginTransaction();

        // Récupérer le matricule de l'employé
        $stmt = $pdo->prepare("SELECT matricule FROM users WHERE id = ? AND type_user = 'employe'");
        $stmt->execute([$_POST['id']]);
        $matricule = $stmt->fetchColumn();

        if (!$matricule) {
            throw new Exception("Employé non trouvé");
        }

        // Vérifier si l'employé a des demandes de congé en cours
        $stmt = $pdo->prepare("
            SELECT COUNT(*) 
            FROM conge 
            WHERE matricule = ? 
            AND status = 'en_attente'
        ");
        $stmt->execute([$matricule]);
        if ($stmt->fetchColumn() > 0) {
            throw new Exception("Impossible de supprimer l'employé car il a des demandes de congé en cours");
        }

        // Supprimer les demandes de congé de l'employé
        $stmt = $pdo->prepare("DELETE FROM conge WHERE matricule = ?");
        $stmt->execute([$matricule]);

        // Supprimer l'historique du solde
        $stmt = $pdo->prepare("DELETE FROM historique_solde WHERE id_user = ?");
        $stmt->execute([$matricule]);

        // Supprimer les notifications liées à l'employé
        $stmt = $pdo->prepare("DELETE FROM notifications WHERE matricule = ?");
        $stmt->execute([$matricule]);

        // Supprimer l'employé
        $stmt = $pdo->prepare("DELETE FROM users WHERE id = ? AND type_user = 'employe'");
        $stmt->execute([$_POST['id']]);

        if ($stmt->rowCount() === 0) {
            throw new Exception("Erreur lors de la suppression de l'employé");
        }

        // Valider la transaction
        $pdo->commit();
        $success = "L'employé a été supprimé avec succès";
    } catch (Exception $e) {
        // Annuler la transaction en cas d'erreur
        $pdo->rollBack();
        $error = $e->getMessage();
    }
}

// Traitement de la réinitialisation du mot de passe
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'reset_password') {
    try {
        // Récupérer le matricule de l'employé
        $stmt = $pdo->prepare("SELECT matricule FROM users WHERE id = ? AND type_user = 'employe'");
        $stmt->execute([$_POST['id']]);
        $matricule = $stmt->fetchColumn();

        if (!$matricule) {
            throw new Exception("Employé non trouvé");
        }

        // Générer un nouveau mot de passe temporaire
        $temp_password = $matricule . date('Ymd');
        $hashed_password = password_hash($temp_password, PASSWORD_BCRYPT, ['cost' => 12]);

        // Mettre à jour le mot de passe
        $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
        $stmt->execute([$hashed_password, $_POST['id']]);

        $success = "Le mot de passe a été réinitialisé. Le nouveau mot de passe temporaire est : " . $temp_password;
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

// Récupérer la liste des employés
$stmt = $pdo->query("
    SELECT u.*, 
           (SELECT COUNT(*) FROM conge WHERE matricule = u.matricule AND status = 'approuve') as total_conges,
           (SELECT COUNT(*) FROM conge WHERE matricule = u.matricule AND status = 'en_attente') as demandes_en_cours
    FROM users u 
    WHERE u.type_user = 'employée'
    ORDER BY u.nom, u.prenom
");
$employes = $stmt->fetchAll();

// Fonction pour récupérer l'historique d'un employé
function getEmployeeHistory($matricule) {
    global $pdo;
    
    // Historique des congés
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
    $conges = $stmt->fetchAll();

    // Historique du solde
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
    $solde_history = $stmt->fetchAll();

    return [
        'conges' => $conges,
        'solde' => $solde_history
    ];
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des Employés - Gestion Congés</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="icon" type="image/png" href="images/LOGO1.png">
    <link rel="apple-touch-icon" href="images/LOGO1.png">
    <style>
        :root {
            --primary-color: #1a4c8b;
            --secondary-color: #0f3b6f;
            --accent-color: #4CAF50;
            --warning-color: #ffc107;
            --danger-color: #dc3545;
            --success-color: #28a745;
            --light-bg: #f8f9fa;
            --card-shadow: 0 4px 12px rgba(0,0,0,0.08);
        }

        body {
            background-color: #f0f3f8;
            font-family: 'Poppins', sans-serif;
        }

        .main-content {
            margin-left: 280px;
            padding: 2rem;
            transition: margin-left 0.3s ease;
        }

        @media (max-width: 768px) {
            .main-content {
                margin-left: 0;
            }
        }

        .employees-header {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
            padding: 2rem;
            border-radius: 15px;
            margin-bottom: 2rem;
            box-shadow: var(--card-shadow);
        }

        .employee-card {
            background: white;
            border-radius: 12px;
            padding: 1.5rem;
            margin-bottom: 1.5rem;
            box-shadow: var(--card-shadow);
            transition: transform 0.3s ease;
        }

        .employee-card:hover {
            transform: translateY(-5px);
        }

        .employee-photo {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid white;
            box-shadow: var(--card-shadow);
        }

        .employee-info {
            margin-left: 1.5rem;
        }

        .employee-name {
            font-size: 1.2rem;
            font-weight: 600;
            color: var(--primary-color);
            margin-bottom: 0.5rem;
        }

        .employee-details {
            color: #6c757d;
            font-size: 0.9rem;
        }

        .employee-stats {
            display: flex;
            gap: 1rem;
            margin-top: 1rem;
        }

        .stat-item {
            background: var(--light-bg);
            padding: 0.5rem 1rem;
            border-radius: 8px;
            text-align: center;
        }

        .stat-value {
            font-size: 1.2rem;
            font-weight: 600;
            color: var(--primary-color);
        }

        .stat-label {
            font-size: 0.8rem;
            color: #6c757d;
        }

        .btn-action {
            padding: 0.5rem 1rem;
            border-radius: 8px;
            font-weight: 500;
            transition: all 0.3s ease;
        }

        .btn-action:hover {
            transform: translateY(-2px);
        }

        .search-box {
            position: relative;
            margin-bottom: 2rem;
        }

        .search-box input {
            padding-left: 3rem;
            border-radius: 12px;
            border: 1px solid #e0e0e0;
            box-shadow: var(--card-shadow);
        }

        .search-box i {
            position: absolute;
            left: 1rem;
            top: 50%;
            transform: translateY(-50%);
            color: #6c757d;
        }

        /* Styles pour l'historique */
        .nav-tabs .nav-link {
            color: var(--primary-color);
            border: none;
            padding: 0.75rem 1.25rem;
            font-weight: 500;
        }
        
        .nav-tabs .nav-link.active {
            color: var(--primary-color);
            border-bottom: 3px solid var(--primary-color);
            background: none;
        }
        
        .nav-tabs .nav-link:hover {
            border-color: transparent;
            color: var(--secondary-color);
        }
        
        .table th {
            background-color: #f8f9fa;
            font-weight: 600;
            color: var(--primary-color);
        }
        
        .badge {
            padding: 0.5em 0.8em;
            font-weight: 500;
            font-size: 0.85em;
        }
        
        .table-hover tbody tr:hover {
            background-color: rgba(26, 76, 139, 0.05);
        }
        
        .modal-lg {
            max-width: 900px;
        }
        
        .table-responsive {
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.05);
        }

        /* Styles pour le modal de réinitialisation */
        .modal-header.bg-warning {
            color: #000;
        }

        .alert-info {
            background-color: #e3f2fd;
            border-color: #90caf9;
            color: #0d47a1;
        }

        .alert-warning {
            background-color: #fff3e0;
            border-color: #ffb74d;
            color: #e65100;
        }

        /* Styles pour l'historique */
        .stat-card {
            border-radius: 10px;
            transition: transform 0.3s ease;
            box-shadow: 0 2px 4px rgba(0,0,0,0.05);
        }

        .stat-card:hover {
            transform: translateY(-5px);
        }

        .stat-title {
            font-size: 0.9rem;
            margin-bottom: 0.5rem;
        }

        .stat-value {
            font-size: 1.5rem;
            font-weight: 600;
            color: var(--primary-color);
        }
    </style>
</head>
<body>
    <?php include 'menu.php'; ?>

    <div class="main-content">
        <div class="employees-header">
            <div class="row align-items-center">
                <div class="col-md-6">
                    <h1 class="mb-0">Gestion des Employés</h1>
                    <p class="mb-0">Gérez les employés et leurs congés</p>
                </div>
                <div class="col-md-6 text-end">
                    <button class="btn btn-light" data-bs-toggle="modal" data-bs-target="#addEmployeeModal">
                        <i class="fas fa-plus me-2"></i>Ajouter un employé
                    </button>
                </div>
            </div>
        </div>

        <!-- Barre de recherche -->
        <div class="search-box">
            <i class="fas fa-search"></i>
            <input type="text" class="form-control" id="searchInput" placeholder="Rechercher un employé...">
            </div>

        <!-- Liste des employés -->
        <div class="row" id="employeesList">
            <?php foreach ($employes as $employe): ?>
                <div class="col-md-6 col-lg-4">
                    <div class="employee-card">
                        <div class="d-flex align-items-center">
                            <?php if (!empty($employe['photo'])): ?>
                                <img src="<?= htmlspecialchars($employe['photo']) ?>" 
                                     alt="Photo de <?= htmlspecialchars($employe['prenom']) ?>" 
                                     class="employee-photo">
                            <?php else: ?>
                                <div class="employee-photo d-flex align-items-center justify-content-center bg-light">
                                    <i class="fas fa-user fa-2x text-muted"></i>
            </div>
        <?php endif; ?>
                            <div class="employee-info">
                                <div class="employee-name">
                                    <?= htmlspecialchars($employe['prenom'] . ' ' . $employe['nom']) ?>
                                </div>
                                <div class="employee-details">
                                    <div><i class="fas fa-id-card me-2"></i><?= htmlspecialchars($employe['matricule']) ?></div>
                                    <div><i class="fas fa-briefcase me-2"></i><?= htmlspecialchars($employe['poste']) ?></div>
                                    <div><i class="fas fa-calendar me-2"></i>Embauché le <?= date('d/m/Y', strtotime($employe['date_embauche'])) ?></div>
                                </div>
                            </div>
                        </div>
                        <div class="employee-stats">
                            <div class="stat-item">
                                <div class="stat-value"><?= $employe['solde'] ?></div>
                                <div class="stat-label">Jours restants</div>
                            </div>
                            <div class="stat-item">
                                <div class="stat-value"><?= $employe['total_conges'] ?></div>
                                <div class="stat-label">Congés pris</div>
                            </div>
                            <div class="stat-item">
                                <div class="stat-value"><?= $employe['demandes_en_cours'] ?></div>
                                <div class="stat-label">En attente</div>
                            </div>
                        </div>
                        <div class="mt-3">
                            <button class="btn btn-primary btn-action me-2" onclick="editEmployee(<?= $employe['id'] ?>)">
                                <i class="fas fa-edit me-2"></i>Modifier
                            </button>
                            <button class="btn btn-info btn-action me-2" onclick="viewHistory(<?= $employe['id'] ?>)">
                                <i class="fas fa-history me-2"></i>Historique
                            </button>
                            <button class="btn btn-danger btn-action" onclick="deleteEmployee(<?= $employe['id'] ?>)">
                                <i class="fas fa-trash me-2"></i>Supprimer
                            </button>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Modal Ajout Employé -->
    <div class="modal fade" id="addEmployeeModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Ajouter un employé</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form id="addEmployeeForm" method="POST">
                        <input type="hidden" name="action" value="add_employee">
                            <div class="mb-3">
                                <label class="form-label">Nom</label>
                                <input type="text" class="form-control" name="nom" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Prénom</label>
                                <input type="text" class="form-control" name="prenom" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Email</label>
                                <input type="email" class="form-control" name="email" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Poste</label>
                                <input type="text" class="form-control" name="poste" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Date d'embauche</label>
                                <input type="date" class="form-control" name="date_embauche" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Solde initial</label>
                        <input type="number" class="form-control" name="solde" min="0" required>
                            </div>
                        </form>
                    </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                    <button type="submit" form="addEmployeeForm" class="btn btn-primary">Enregistrer</button>
                </div>
            </div>
                                            </div>
                                            </div>

    <!-- Modal Modification Employé -->
    <div class="modal fade" id="editEmployeeModal" tabindex="-1">
                                                <div class="modal-dialog">
                                                    <div class="modal-content">
                                                        <div class="modal-header">
                    <h5 class="modal-title">Modifier l'employé</h5>
                                                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                        </div>
                                                            <div class="modal-body">
                    <form id="editEmployeeForm" method="POST">
                        <input type="hidden" name="action" value="edit_employee">
                        <input type="hidden" name="id" id="edit_id">
                        <div class="mb-3">
                            <label class="form-label">Nom</label>
                            <input type="text" class="form-control" name="nom" id="edit_nom" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Prénom</label>
                            <input type="text" class="form-control" name="prenom" id="edit_prenom" required>
                        </div>
                                                                <div class="mb-3">
                            <label class="form-label">Email</label>
                            <input type="email" class="form-control" name="email" id="edit_email" required>
                                                                </div>
                                                                <div class="mb-3">
                            <label class="form-label">Poste</label>
                            <input type="text" class="form-control" name="poste" id="edit_poste" required>
                                                                </div>
                        <div class="mb-3">
                            <label class="form-label">Date d'embauche</label>
                            <input type="date" class="form-control" name="date_embauche" id="edit_date_embauche" required>
                                                            </div>
                        <div class="mb-3">
                            <label class="form-label">Solde</label>
                            <input type="number" class="form-control" name="solde" id="edit_solde" min="0" required>
                                                            </div>
                                                        </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                    <button type="submit" form="editEmployeeForm" class="btn btn-primary">Enregistrer</button>
                </div>
                                                    </div>
                                                </div>
                                            </div>

    <!-- Modal Historique -->
    <div class="modal fade" id="historyModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
                                                    <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                                                            <h5 class="modal-title">
                        <i class="fas fa-history me-2"></i>
                        Historique de l'employé
                                                            </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                                        </div>
                                                            <div class="modal-body">
                    <!-- Statistiques -->
                    <div class="row mb-4">
                        <div class="col-md-3">
                            <div class="stat-card bg-light p-3 rounded">
                                <div class="stat-title text-muted">Total Congés</div>
                                <div class="stat-value" id="totalConges">0</div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="stat-card bg-light p-3 rounded">
                                <div class="stat-title text-muted">En Attente</div>
                                <div class="stat-value" id="congesEnAttente">0</div>
                                                                </div>
                                                            </div>
                        <div class="col-md-3">
                            <div class="stat-card bg-light p-3 rounded">
                                <div class="stat-title text-muted">Approuvés</div>
                                <div class="stat-value" id="congesApprouves">0</div>
                            </div>
                                                            </div>
                        <div class="col-md-3">
                            <div class="stat-card bg-light p-3 rounded">
                                <div class="stat-title text-muted">Refusés</div>
                                <div class="stat-value" id="congesRefuses">0</div>
                                                    </div>
                                                </div>
                                            </div>

                    <ul class="nav nav-tabs" id="historyTabs" role="tablist">
                        <li class="nav-item">
                            <a class="nav-link active" id="conges-tab" data-bs-toggle="tab" href="#conges" role="tab">
                                <i class="fas fa-calendar-alt me-2"></i>Congés
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" id="solde-tab" data-bs-toggle="tab" href="#solde" role="tab">
                                <i class="fas fa-coins me-2"></i>Solde
                            </a>
                        </li>
                    </ul>
                    <div class="tab-content mt-3" id="historyTabContent">
                        <div class="tab-pane fade show active" id="conges" role="tabpanel">
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Type</th>
                                            <th>Date début</th>
                                            <th>Date fin</th>
                                            <th>Durée</th>
                                            <th>Statut</th>
                                            <th>Date demande</th>
                                        </tr>
                                    </thead>
                                    <tbody id="congesHistoryBody">
                                    </tbody>
                                </table>
                            </div>
                        </div>
                        <div class="tab-pane fade" id="solde" role="tabpanel">
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Solde avant</th>
                                            <th>Solde après</th>
                                            <th>Type</th>
                                            <th>Date</th>
                                    </tr>
                                    </thead>
                                    <tbody id="soldeHistoryBody">
                            </tbody>
                        </table>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Fermer</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Réinitialisation Mot de Passe -->
    <div class="modal fade" id="resetPasswordModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-warning">
                    <h5 class="modal-title">
                        <i class="fas fa-key me-2"></i>
                        Réinitialisation du mot de passe
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle me-2"></i>
                        Un nouveau mot de passe temporaire sera généré. Il sera composé du matricule de l'employé suivi de la date du jour (AAAAMMJJ).
                    </div>
                    <p>Êtes-vous sûr de vouloir réinitialiser le mot de passe de cet employé ?</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                    <button type="button" class="btn btn-warning" id="confirmResetPassword">
                        <i class="fas fa-key me-2"></i>Réinitialiser
                    </button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Fonction de recherche
        document.getElementById('searchInput').addEventListener('keyup', function() {
            const searchText = this.value.toLowerCase();
            const cards = document.querySelectorAll('.employee-card');
            
            cards.forEach(card => {
                const text = card.textContent.toLowerCase();
                card.closest('.col-md-6').style.display = text.includes(searchText) ? '' : 'none';
            });
        });

        // Fonction pour éditer un employé
        function editEmployee(id) {
            // Récupérer les données de l'employé via AJAX
            fetch(`get_employee.php?id=${id}`)
                .then(response => response.json())
                .then(data => {
                    // Remplir le formulaire avec les données
                    document.getElementById('edit_id').value = data.id;
                    document.getElementById('edit_nom').value = data.nom;
                    document.getElementById('edit_prenom').value = data.prenom;
                    document.getElementById('edit_email').value = data.email;
                    document.getElementById('edit_poste').value = data.poste;
                    document.getElementById('edit_date_embauche').value = data.date_embauche;
                    document.getElementById('edit_solde').value = data.solde;

                    // Afficher le modal
                    const modal = new bootstrap.Modal(document.getElementById('editEmployeeModal'));
                    modal.show();
                })
                .catch(error => {
                    console.error('Erreur:', error);
                    alert('Erreur lors de la récupération des données de l\'employé');
                });
        }

        // Fonction pour afficher l'historique
        function viewHistory(id) {
            // Récupérer les données de l'historique via AJAX
            fetch(`get_history.php?id=${id}`)
                .then(response => response.json())
                .then(data => {
                    // Mettre à jour les statistiques
                    const stats = {
                        total: data.conges.length,
                        enAttente: data.conges.filter(c => c.status === 'en_attente').length,
                        approuves: data.conges.filter(c => c.status === 'approuve').length,
                        refuses: data.conges.filter(c => c.status === 'refuse').length
                    };

                    document.getElementById('totalConges').textContent = stats.total;
                    document.getElementById('congesEnAttente').textContent = stats.enAttente;
                    document.getElementById('congesApprouves').textContent = stats.approuves;
                    document.getElementById('congesRefuses').textContent = stats.refuses;

                    // Remplir l'historique des congés
                    const congesBody = document.getElementById('congesHistoryBody');
                    if (data.conges.length === 0) {
                        congesBody.innerHTML = `
                            <tr>
                                <td colspan="6" class="text-center py-4">
                                    <i class="fas fa-info-circle me-2"></i>
                                    Aucun historique de congés disponible
                                </td>
                            </tr>
                        `;
                    } else {
                        congesBody.innerHTML = data.conges.map(conge => `
                            <tr>
                                <td>${conge.type_congé}</td>
                                <td>${new Date(conge.date_debut).toLocaleDateString('fr-FR')}</td>
                                <td>${new Date(conge.date_fin).toLocaleDateString('fr-FR')}</td>
                                <td>${conge.duree_totale} jours</td>
                                <td>
                                    <span class="badge bg-${conge.status_color}">
                                        ${conge.status_label}
                                    </span>
                                </td>
                                <td>${new Date(conge.datedemande).toLocaleDateString('fr-FR')}</td>
                            </tr>
                        `).join('');
                    }

                    // Remplir l'historique du solde
                    const soldeBody = document.getElementById('soldeHistoryBody');
                    if (data.solde.length === 0) {
                        soldeBody.innerHTML = `
                            <tr>
                                <td colspan="4" class="text-center py-4">
                                    <i class="fas fa-info-circle me-2"></i>
                                    Aucun historique de solde disponible
                                </td>
                            </tr>
                        `;
                    } else {
                        soldeBody.innerHTML = data.solde.map(hist => `
                            <tr>
                                <td>${hist.solde_avant} jours</td>
                                <td>${hist.solde_apres} jours</td>
                                <td>
                                    <span class="badge bg-${hist.type_color}">
                                        ${hist.type_label}
                                    </span>
                                </td>
                                <td>${new Date(hist.date_update).toLocaleDateString('fr-FR')}</td>
                            </tr>
                        `).join('');
                    }

                    // Afficher le modal
                    const modal = new bootstrap.Modal(document.getElementById('historyModal'));
                    modal.show();
                })
                .catch(error => {
                    console.error('Erreur:', error);
                    Swal.fire({
                        title: 'Erreur !',
                        text: 'Erreur lors de la récupération de l\'historique',
                        icon: 'error',
                        confirmButtonText: 'OK'
                    });
                });
        }

        // Fonction pour supprimer un employé
        function deleteEmployee(id) {
            Swal.fire({
                title: 'Êtes-vous sûr ?',
                text: "Cette action supprimera définitivement l'employé et toutes ses données associées !",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6',
                confirmButtonText: 'Oui, supprimer',
                cancelButtonText: 'Annuler',
                showLoaderOnConfirm: true,
                preConfirm: () => {
                    return fetch('delete_employee.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/x-www-form-urlencoded',
                        },
                        body: `action=delete_employee&id=${id}`
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (!data.success) {
                            throw new Error(data.message || 'Erreur lors de la suppression');
                        }
                        return data;
                    })
                    .catch(error => {
                        Swal.showValidationMessage(`Erreur: ${error.message}`);
                    });
                }
            }).then((result) => {
                if (result.isConfirmed) {
                    Swal.fire({
                        title: 'Supprimé !',
                        text: 'L\'employé a été supprimé avec succès.',
                        icon: 'success'
                    }).then(() => {
                        window.location.reload();
                    });
                }
            });
        }

        // Supprimer l'ancienne fonction saveEmployee() et ajouter la validation du formulaire
        document.getElementById('addEmployeeForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            // Validation des champs
            const email = this.querySelector('[name="email"]').value;
            const solde = this.querySelector('[name="solde"]').value;
            
            
            if (!email.match(/^[^\s@]+@[^\s@]+\.[^\s@]+$/)) {
                alert('Veuillez entrer une adresse email valide');
                return;
            }
            
            if (solde < 0) {
                alert('Le solde initial ne peut pas être négatif');
                return;
            }
            
            // Si tout est valide, soumettre le formulaire
            this.submit();
        });

        // Validation du formulaire de modification
        document.getElementById('editEmployeeForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            // Validation des champs
            const email = this.querySelector('[name="email"]').value;
            const solde = this.querySelector('[name="solde"]').value;
            
            if (!email.match(/^[^\s@]+@[^\s@]+\.[^\s@]+$/)) {
                alert('Veuillez entrer une adresse email valide');
                return;
            }
            
            if (solde < 0) {
                alert('Le solde ne peut pas être négatif');
                return;
            }
            
            // Si tout est valide, soumettre le formulaire
            this.submit();
        });

        // Ajouter SweetAlert2 pour de meilleures alertes
        const script = document.createElement('script');
        script.src = 'https://cdn.jsdelivr.net/npm/sweetalert2@11';
        document.head.appendChild(script);

        // Modifier les messages de succès/erreur pour utiliser SweetAlert2
        <?php if ($success): ?>
            Swal.fire({
                title: 'Succès !',
                text: '<?= addslashes($success) ?>',
                icon: 'success',
                confirmButtonText: 'OK'
            }).then(() => {
                window.location.reload();
            });
        <?php endif; ?>

        <?php if ($error): ?>
            Swal.fire({
                title: 'Erreur !',
                text: '<?= addslashes($error) ?>',
                icon: 'error',
                confirmButtonText: 'OK'
            });
        <?php endif; ?>

        // Fonction pour réinitialiser le mot de passe
        function resetPassword(id) {
            // Afficher le modal de confirmation
            const modal = new bootstrap.Modal(document.getElementById('resetPasswordModal'));
            modal.show();

            // Gérer la confirmation
            document.getElementById('confirmResetPassword').onclick = function() {
                const form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = `
                    <input type="hidden" name="action" value="reset_password">
                    <input type="hidden" name="id" value="${id}">
                `;
                document.body.appendChild(form);
                form.submit();
            };
        }
    </script>
</body>
</html> 