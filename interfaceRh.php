<?php
// RH_interface.php
session_start();
require_once 'configue.php';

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

// Vérifier si l'utilisateur est connecté et est de type RH
if (!isset($_SESSION['users']) || $_SESSION['users']['type_user'] !== 'RH') {
    header('Location: login.php');
    exit();
}

$user = $_SESSION['users'];
$error = '';
$success = '';

// Récupérer les statistiques
$stmt = $pdo->query("
    SELECT 
        COUNT(*) as total_demandes,
        SUM(CASE WHEN status = 'en_attente' THEN 1 ELSE 0 END) as en_attente,
        SUM(CASE WHEN status = 'approuve' THEN 1 ELSE 0 END) as approuve,
        SUM(CASE WHEN status = 'refuse' THEN 1 ELSE 0 END) as refuse
    FROM conge
");
$stats = $stmt->fetch();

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

        if ($action == 'accepter') {
            // Vérifier si le congé n'est pas déjà validé ou refusé
            if ($conge['status'] !== 'en_attente') {
                throw new Exception("Cette demande a déjà été traitée");
            }

            // Calculer la durée du congé
            $date_debut = new DateTime($conge['date_debut']);
            $date_fin = new DateTime($conge['date_fin']);
            $duree = $date_debut->diff($date_fin)->days + 1;

            // Vérifier si le type de congé déduit du solde
            if (typeCongeDeduitSolde($conge['type_congé'])) {
                // Vérifier si l'employé a assez de jours de congé
                if ($conge['solde'] < $duree) {
                    throw new Exception("L'employé n'a pas assez de jours de congé disponibles");
                }

                // Mettre à jour le solde de l'employé
                $nouveau_solde = $conge['solde'] - $duree;
                $stmt = $pdo->prepare("
                    UPDATE users 
                    SET solde = ? 
                    WHERE matricule = ?
                ");
                $stmt->execute([$nouveau_solde, $conge['matricule']]);

                // Enregistrer l'historique du solde
                $stmt = $pdo->prepare("
                    INSERT INTO historique_solde (id_user, solde_avant, solde_apres, type_update, date_update)
                    VALUES (?, ?, ?, 'conges', NOW())
                ");
                $stmt->execute([$conge['matricule'], $conge['solde'], $nouveau_solde]);
            }

            // Mettre à jour le statut du congé
            $stmt = $pdo->prepare("
                UPDATE conge 
                SET status = 'approuve',
                    date_validation = NOW(),
                    nom_responsable = ?,
                    solde_avant = ?,
                    solde_apres = ?
                WHERE idconge = ?
            ");
            $stmt->execute([
                $user['nom'],
                $conge['solde'],
                isset($nouveau_solde) ? $nouveau_solde : $conge['solde'],
                $id
            ]);

            $pdo->commit();
            $success = "La demande a été acceptée avec succès";
        }
        else if ($action == 'refuser') {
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

        $pdo->commit();
            $success = "La demande a été refusée avec succès";
        }
    } catch (Exception $e) {
            $pdo->rollBack();
        $error = $e->getMessage();
    }
}

// Récupérer les demandes en attente
$stmt = $pdo->prepare("
    SELECT c.*, u.nom, u.prenom, u.poste, u.photo, u.matricule, u.solde as solde_actuel,
           DATEDIFF(c.date_fin, c.date_debut) + 1 as duree_totale
    FROM conge c 
    JOIN users u ON c.matricule = u.matricule 
    WHERE c.status = 'en_attente'
    ORDER BY c.datedemande DESC
");
$stmt->execute();
$conges = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Interface RH - Tableau de bord</title>
    <link rel="icon" type="image/png" href="images/LOGO1.png">
    <link rel="apple-touch-icon" href="images/LOGO1.png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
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

        .dashboard-header {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
            padding: 2rem;
            border-radius: 15px;
            margin-bottom: 2rem;
            box-shadow: var(--card-shadow);
        }

        .stats-card {
            background: white;
            border-radius: 12px;
            padding: 1.5rem;
            box-shadow: var(--card-shadow);
            transition: transform 0.3s ease;
        }

        .stats-card:hover {
            transform: translateY(-5px);
        }

        .stats-icon {
            width: 50px;
            height: 50px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            margin-bottom: 1rem;
        }

        .stats-value {
            font-size: 2rem;
            font-weight: 600;
            margin-bottom: 0.5rem;
        }

        .stats-label {
            color: #6c757d;
            font-size: 0.9rem;
        }

        .table-container {
            background: white;
            border-radius: 12px;
            padding: 1.5rem;
            box-shadow: var(--card-shadow);
        }
        
        .table thead th {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
            border: none;
            padding: 1rem;
        }
        
        .table tbody tr:hover {
            background-color: rgba(0,0,0,0.02);
        }
        
        .status-badge {
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 500;
        }

        .status-en-attente {
            background-color: rgba(255, 193, 7, 0.1);
            color: var(--warning-color);
        }

        .status-approuve {
            background-color: rgba(40, 167, 69, 0.1);
            color: var(--success-color);
        }

        .status-refuse {
            background-color: rgba(220, 53, 69, 0.1);
            color: var(--danger-color);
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

        /* Modern vertical navigation */
        .sidebar {
            position: fixed;
            top: 0;
            left: 0;
            height: 100vh;
            width: 280px;
            background: linear-gradient(145deg, var(--primary-color), var(--secondary-color));
            padding: 1.5rem;
            color: white;
            z-index: 1000;
            transition: all 0.3s ease;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.15);
        }

        .sidebar-header {
            display: flex;
            align-items: center;
            gap: 1rem;
            padding-bottom: 1.5rem;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            margin-bottom: 1.5rem;
        }

        .sidebar-logo {
            width: 40px;
            height: 40px;
            filter: brightness(0) invert(1);
        }

        .sidebar-title {
            font-size: 1.2rem;
            font-weight: 600;
            color: white;
            margin: 0;
        }

        .nav-menu {
            list-style: none;
            padding: 0;
            margin: 0;
        }

        .nav-item {
            margin-bottom: 0.5rem;
        }

        .nav-link {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            padding: 0.75rem 1rem;
            color: rgba(255, 255, 255, 0.8);
            text-decoration: none;
            border-radius: 8px;
            transition: all 0.3s ease;
        }

        .nav-link:hover {
            background: rgba(255, 255, 255, 0.15);
            color: white;
            transform: translateX(5px);
        }

        .nav-link.active {
            background: rgba(255, 255, 255, 0.2);
            color: white;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
        }

        .nav-link i {
            width: 20px;
            text-align: center;
        }

        .sidebar-footer {
            position: absolute;
            bottom: 0;
            left: 0;
            right: 0;
            padding: 1.5rem;
            border-top: 1px solid rgba(255, 255, 255, 0.1);
        }

        .user-profile {
            background: rgba(255, 255, 255, 0.1);
            border-radius: 8px;
            padding: 1rem;
            margin-bottom: 1rem;
        }

        .user-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.2);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.2rem;
        }

        .user-info {
            flex: 1;
        }

        .user-name {
            font-weight: 600;
            margin: 0;
            font-size: 0.9rem;
        }

        .user-role {
            font-size: 0.8rem;
            opacity: 0.8;
        }

        .menu-toggle {
            display: none;
            position: fixed;
            top: 1rem;
            left: 1rem;
            z-index: 1001;
            background: var(--primary-color);
            border: none;
            color: white;
            padding: 0.5rem;
            border-radius: 4px;
            cursor: pointer;
        }
        
        @media (max-width: 768px) {
            .sidebar {
                transform: translateX(-100%);
            }

            .sidebar.active {
                transform: translateX(0);
            }

            .menu-toggle {
                display: block;
            }
        }
    </style>
</head>
<body>
    <?php include 'menu.php'; ?>

    <div class="main-content">
        <div class="dashboard-header">
            <div class="row align-items-center">
                <div class="col-md-6">
                    <h1 class="mb-0">Tableau de bord RH</h1>
                    <p class="mb-0">Bienvenue, <?= htmlspecialchars($user['prenom'] . ' ' . $user['nom']) ?></p>
                </div>
               
            </div>
        </div>

        <!-- Statistiques -->
        <div class="row mb-4">
            <div class="col-md-3">
                <div class="stats-card">
                    <div class="stats-icon" style="background-color: rgba(255, 193, 7, 0.1); color: var(--warning-color);">
                        <i class="fas fa-clock"></i>
                    </div>
                    <div class="stats-value"><?= $stats['en_attente'] ?></div>
                    <div class="stats-label">En attente</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stats-card">
                    <div class="stats-icon" style="background-color: rgba(40, 167, 69, 0.1); color: var(--success-color);">
                        <i class="fas fa-check"></i>
                    </div>
                    <div class="stats-value"><?= $stats['approuve'] ?></div>
                    <div class="stats-label">Approuvés</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stats-card">
                    <div class="stats-icon" style="background-color: rgba(220, 53, 69, 0.1); color: var(--danger-color);">
                        <i class="fas fa-times"></i>
                    </div>
                    <div class="stats-value"><?= $stats['refuse'] ?></div>
                    <div class="stats-label">Refusés</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stats-card">
                    <div class="stats-icon" style="background-color: rgba(26, 76, 139, 0.1); color: var(--primary-color);">
                        <i class="fas fa-calendar-alt"></i>
                    </div>
                    <div class="stats-value"><?= $stats['total_demandes'] ?></div>
                    <div class="stats-label">Total demandes</div>
                </div>
            </div>
        </div>

        <!-- Barre de recherche et filtres -->
        <div class="row mb-4">
            <div class="col-md-4">
                <div class="search-box">
                    <i class="fas fa-search"></i>
                    <input type="text" class="form-control" id="searchInput" placeholder="Rechercher une demande...">
                </div>
            </div>
            <div class="col-md-2">
                <button class="btn btn-secondary w-100" id="resetFilters">
                    <i class="fas fa-undo"></i> Réinitialiser
                </button>
            </div>
        </div>

        <!-- Tableau des demandes -->
        <div class="table-container">
            <h4 class="mb-4"><i class="fas fa-list me-2"></i>Demandes en attente</h4>
            <div class="table-responsive">
                <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Employé</th>
                                <th>Type</th>
                                <th>Date début</th>
                                <th>Date fin</th>
                            <th>Durée</th>
                            <th>Solde</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($conges as $conge): ?>
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center">
                                        <?php if (!empty($conge['photo'])): ?>
                                            <img src="<?= htmlspecialchars($conge['photo']) ?>" 
                                                 alt="Photo de <?= htmlspecialchars($conge['prenom']) ?>" 
                                                 class="rounded-circle me-2"
                                                 style="width: 40px; height: 40px; object-fit: cover;">
                                        <?php else: ?>
                                            <div class="user-avatar me-2">
                                                <?= strtoupper(substr($conge['prenom'], 0, 1)) ?>
                                            </div>
                                        <?php endif; ?>
                                        <div>
                                            <div class="fw-bold"><?= htmlspecialchars($conge['prenom'] . ' ' . $conge['nom']) ?></div>
                                            <small class="text-muted"><?= htmlspecialchars($conge['poste']) ?></small>
                                        </div>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="badge bg-light text-dark">
                                            <?= htmlspecialchars($conge['type_congé']) ?>
                                        </span>
                                    </td>
                                <td><?= date('d/m/Y', strtotime($conge['date_debut'])) ?></td>
                                <td><?= date('d/m/Y', strtotime($conge['date_fin'])) ?></td>
                                    <td>
                                    <span class="badge bg-info text-white">
                                        <?= $conge['duree_totale'] ?> jours
                                        </span>
                                    </td>
                                    <td>
                                    <span class="badge bg-primary">
                                        <?= $conge['solde_actuel'] ?> jours
                                    </span>
                                    </td>
                                    <td>
                                        <div class="btn-group">
                                            <button type="button" class="btn btn-info btn-sm me-2" 
                                                    onclick="showDetails(<?= htmlspecialchars(json_encode($conge)) ?>)">
                                                <i class="fas fa-eye"></i> Détails
                                            </button>
                                            <a href="valider_conge.php?id=<?= $conge['idconge'] ?>" 
                                               class="btn btn-success btn-sm me-2">
                                                <i class="fas fa-clipboard-check"></i> Valider
                                            </a>
                                            <button type="button" class="btn btn-danger btn-sm" 
                                                    onclick="refuserDemande(<?= $conge['idconge'] ?>)">
                                                <i class="fas fa-times"></i> Refuser
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
            </div>
        </div>
    </div>

    <!-- Add this modal HTML before the closing body tag -->
    <div class="modal fade" id="detailsModal" tabindex="-1" aria-labelledby="detailsModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title" id="detailsModalLabel">
                        <i class="fas fa-info-circle me-2"></i>
                        Détails de la demande
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-4 text-center mb-4">
                            <div class="employee-photo mb-3">
                                <img src="" alt="Photo employé" id="modalEmployeePhoto" class="rounded-circle" style="width: 120px; height: 120px; object-fit: cover;">
                            </div>
                            <h5 id="modalEmployeeName" class="mb-1"></h5>
                            <p id="modalEmployeePost" class="text-muted mb-0"></p>
                            <p id="modalEmployeeMatricule" class="text-muted small"></p>
                        </div>
                        <div class="col-md-8">
                            <div class="card mb-3">
                                <div class="card-body">
                                    <h6 class="card-subtitle mb-3 text-muted">Informations sur le congé</h6>
                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label class="text-muted small">Type de congé</label>
                                            <p id="modalTypeConge" class="mb-0 fw-bold"></p>
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label class="text-muted small">Durée</label>
                                            <p id="modalDuree" class="mb-0 fw-bold"></p>
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label class="text-muted small">Date de début</label>
                                            <p id="modalDateDebut" class="mb-0 fw-bold"></p>
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label class="text-muted small">Date de fin</label>
                                            <p id="modalDateFin" class="mb-0 fw-bold"></p>
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label class="text-muted small">Solde actuel</label>
                                            <p id="modalSolde" class="mb-0 fw-bold"></p>
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label class="text-muted small">Date de la demande</label>
                                            <p id="modalDateDemande" class="mb-0 fw-bold"></p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="card">
                                <div class="card-body">
                                    <h6 class="card-subtitle mb-3 text-muted">Commentaire</h6>
                                    <p id="modalCommentaire" class="mb-0"></p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                        <i class="fas fa-times me-2"></i>Fermer
                    </button>
                    <button type="button" class="btn btn-success" id="modalAcceptBtn">
                        <i class="fas fa-check me-2"></i>Accepter
                    </button>
                    <button type="button" class="btn btn-danger" id="modalRejectBtn">
                        <i class="fas fa-times me-2"></i>Refuser
                    </button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Fonction de recherche et filtrage améliorée
        function filterTable() {
            const searchText = document.getElementById('searchInput').value.toLowerCase();
            const statusFilter = document.getElementById('statusFilter').value;
            const dateSort = document.getElementById('dateSort').value;
            const rows = document.querySelectorAll('tbody tr');
            
            // Créer un tableau pour stocker les lignes filtrées
            let filteredRows = Array.from(rows);
            
            // Filtrer par recherche
            filteredRows = filteredRows.filter(row => {
                const employeeName = row.querySelector('.fw-bold').textContent.toLowerCase();
                const employeePost = row.querySelector('.text-muted').textContent.toLowerCase();
                const typeConge = row.querySelector('.badge.bg-light').textContent.toLowerCase();
                const dates = row.cells[2].textContent + ' ' + row.cells[3].textContent;
                
                return employeeName.includes(searchText) || 
                       employeePost.includes(searchText) || 
                       typeConge.includes(searchText) ||
                       dates.includes(searchText);
            });

            // Filtrer par statut
            if (statusFilter) {
                filteredRows = filteredRows.filter(row => {
                    const status = row.querySelector('.status-badge')?.textContent.toLowerCase();
                    return status === statusFilter;
                });
            }

            // Trier par date
            filteredRows.sort((a, b) => {
                const dateA = new Date(a.cells[2].textContent.split('/').reverse().join('-'));
                const dateB = new Date(b.cells[2].textContent.split('/').reverse().join('-'));
                return dateSort === 'recent' ? dateB - dateA : dateA - dateB;
            });

            // Mettre à jour l'affichage
            const tbody = document.querySelector('tbody');
            tbody.innerHTML = '';
            filteredRows.forEach(row => {
                tbody.appendChild(row);
                // Ajouter une animation de fade-in
                row.style.opacity = '0';
                setTimeout(() => {
                    row.style.transition = 'opacity 0.3s ease';
                    row.style.opacity = '1';
                }, 10);
            });

            // Mettre à jour le compteur de résultats
            updateResultsCount(filteredRows.length);
        }

        // Fonction pour mettre à jour le compteur de résultats
        function updateResultsCount(count) {
            const tableTitle = document.querySelector('.table-container h4');
            const originalTitle = tableTitle.innerHTML;
            const countSpan = document.createElement('span');
            countSpan.className = 'badge bg-primary ms-2';
            countSpan.textContent = `${count} résultat${count > 1 ? 's' : ''}`;
            
            // Supprimer l'ancien compteur s'il existe
            const oldCount = tableTitle.querySelector('.badge');
            if (oldCount) {
                oldCount.remove();
            }
            
            tableTitle.appendChild(countSpan);
        }

        // Événements pour les filtres avec debounce
        let searchTimeout;
        document.getElementById('searchInput').addEventListener('input', function() {
            clearTimeout(searchTimeout);
            searchTimeout = setTimeout(filterTable, 300);
        });

        document.getElementById('statusFilter').addEventListener('change', filterTable);
        document.getElementById('dateSort').addEventListener('change', filterTable);

        // Réinitialisation des filtres avec animation
        document.getElementById('resetFilters').addEventListener('click', function() {
            const inputs = [
                document.getElementById('searchInput'),
                document.getElementById('statusFilter'),
                document.getElementById('dateSort')
            ];

            // Animation de réinitialisation
            inputs.forEach(input => {
                input.style.transition = 'all 0.3s ease';
                input.style.transform = 'scale(0.95)';
                setTimeout(() => {
                    input.value = input.tagName === 'SELECT' ? '' : '';
                    input.style.transform = 'scale(1)';
                }, 150);
            });

            setTimeout(filterTable, 300);
        });

        // Fonctions de validation et refus améliorées
        function accepterDemande(id) {
            if (confirm('Êtes-vous sûr de vouloir accepter cette demande ?')) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = `
                    <input type="hidden" name="id" value="${id}">
                    <input type="hidden" name="action" value="accepter">
                `;
                document.body.appendChild(form);
                form.submit();
            }
        }

        function refuserDemande(id) {
            const justification = prompt('Veuillez entrer la justification du refus :');
            if (justification !== null) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = `
                    <input type="hidden" name="id" value="${id}">
                    <input type="hidden" name="action" value="refuser">
                    <input type="hidden" name="justification" value="${justification}">
                `;
                document.body.appendChild(form);
                form.submit();
            }
        }

        // Initialisation
        document.addEventListener('DOMContentLoaded', function() {
            filterTable();
        });

        // Gestion du menu mobile
        document.querySelector('.menu-toggle').addEventListener('click', function() {
            document.querySelector('.sidebar').classList.toggle('active');
        });

        // Fermer le menu en cliquant en dehors
        document.addEventListener('click', function(e) {
            const sidebar = document.querySelector('.sidebar');
            const menuToggle = document.querySelector('.menu-toggle');
            
            if (window.innerWidth <= 768) {
                if (!sidebar.contains(e.target) && !menuToggle.contains(e.target)) {
                    sidebar.classList.remove('active');
                }
            }
        });

        function showDetails(conge) {
            // Update modal content with conge data
            document.getElementById('modalEmployeePhoto').src = conge.photo || 'default-avatar.png';
            document.getElementById('modalEmployeeName').textContent = `${conge.prenom} ${conge.nom}`;
            document.getElementById('modalEmployeePost').textContent = conge.poste;
            document.getElementById('modalEmployeeMatricule').textContent = `Matricule: ${conge.matricule}`;
            document.getElementById('modalTypeConge').textContent = conge.type_congé;
            document.getElementById('modalDuree').textContent = `${conge.duree_totale} jours`;
            document.getElementById('modalDateDebut').textContent = new Date(conge.date_debut).toLocaleDateString('fr-FR');
            document.getElementById('modalDateFin').textContent = new Date(conge.date_fin).toLocaleDateString('fr-FR');
            document.getElementById('modalSolde').textContent = `${conge.solde_actuel} jours`;
            document.getElementById('modalDateDemande').textContent = new Date(conge.datedemande).toLocaleDateString('fr-FR');
            document.getElementById('modalCommentaire').textContent = conge.commentaire || 'Aucun commentaire';

            // Update action buttons
            const acceptBtn = document.getElementById('modalAcceptBtn');
            const rejectBtn = document.getElementById('modalRejectBtn');
            
            acceptBtn.onclick = () => {
                $('#detailsModal').modal('hide');
                accepterDemande(conge.idconge);
            };
            
            rejectBtn.onclick = () => {
                $('#detailsModal').modal('hide');
                refuserDemande(conge.idconge);
            };

            // Show the modal
            const modal = new bootstrap.Modal(document.getElementById('detailsModal'));
            modal.show();
        }

        // Add some CSS for the modal
        const style = document.createElement('style');
        style.textContent = `
            .modal-content {
                border-radius: 15px;
                border: none;
            }
            .modal-header {
                border-radius: 15px 15px 0 0;
            }
            .employee-photo img {
                border: 3px solid #fff;
                box-shadow: 0 0 15px rgba(0,0,0,0.1);
            }
            .card {
                border: none;
                box-shadow: 0 0 15px rgba(0,0,0,0.05);
                border-radius: 10px;
            }
            .modal-footer {
                border-top: 1px solid rgba(0,0,0,0.05);
            }
            .btn-group .btn {
                margin: 0 2px;
            }
        `;
        document.head.appendChild(style);
    </script>
</body>
</html>