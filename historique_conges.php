<?php
session_start();
require_once 'configue.php';

// Vérifier si l'utilisateur est connecté
if (!isset($_SESSION['users'])) {
    header('Location: login.php');
    exit();
}

// Récupérer les paramètres de recherche et filtres
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$sort = isset($_GET['sort']) ? $_GET['sort'] : 'recent';
$status = isset($_GET['status']) ? $_GET['status'] : 'all';
$date_start = isset($_GET['date_start']) ? $_GET['date_start'] : '';
$date_end = isset($_GET['date_end']) ? $_GET['date_end'] : '';

// Construire la requête SQL
$sql = "SELECT c.*, u.nom, u.prenom, u.matricule,
        DATEDIFF(c.date_fin, c.date_debut) + 1 as duree_totale
            FROM conge c
            JOIN users u ON c.matricule = u.matricule
        WHERE 1=1";

$params = [];

// Ajouter la recherche
if (!empty($search)) {
    $sql .= " AND (
        u.nom LIKE ? OR 
        u.prenom LIKE ? OR 
        u.matricule LIKE ? OR 
        c.type_congé LIKE ?
    )";
    $searchParam = "%$search%";
    $params = array_merge($params, [$searchParam, $searchParam, $searchParam, $searchParam]);
}

// Ajouter le filtre de statut
if ($status !== 'all') {
    $sql .= " AND c.status = ?";
    $params[] = $status;
}

// Ajouter le filtre de date
if (!empty($date_start)) {
    $sql .= " AND c.date_debut >= ?";
    $params[] = $date_start;
}
if (!empty($date_end)) {
    $sql .= " AND c.date_fin <= ?";
    $params[] = $date_end;
}

// Ajouter le tri
switch ($sort) {
    case 'recent':
        $sql .= " ORDER BY c.datedemande DESC";
        break;
    case 'ancien':
        $sql .= " ORDER BY c.datedemande ASC";
        break;
    case 'actif':
        $sql .= " ORDER BY c.date_debut DESC";
        break;
    default:
        $sql .= " ORDER BY c.datedemande DESC";
}

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$conges = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Historique des Congés</title>
    <link rel="icon" type="image/png" href="images/LOGO1.png">
    <link rel="apple-touch-icon" href="images/LOGO1.png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    <style>
        :root {
            --primary-color: #2c3e50;
            --secondary-color: #34495e;
            --success-color: #27ae60;
            --warning-color: #f39c12;
            --danger-color: #e74c3c;
            --light-bg: #f8f9fa;
            --border-radius: 10px;
            --box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        body {
            background-color: #f0f2f5;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        .main-content {
            margin-left: 250px;
            padding: 2rem;
            transition: all 0.3s ease;
        }

        @media (max-width: 768px) {
            .main-content {
                margin-left: 0;
                padding: 1rem;
            }
        }

        .page-header {
            background: white;
            padding: 1.5rem;
            border-radius: var(--border-radius);
            box-shadow: var(--box-shadow);
            margin-bottom: 2rem;
        }

        .page-header h2 {
            color: var(--primary-color);
            margin: 0;
            font-weight: 600;
        }

        .filter-section {
            background: white;
            padding: 1.5rem;
            border-radius: var(--border-radius);
            box-shadow: var(--box-shadow);
            margin-bottom: 2rem;
        }

        .filter-section h5 {
            color: var(--primary-color);
            font-weight: 600;
            margin-bottom: 1rem;
        }

        .btn-group .btn {
            border-radius: 20px;
            padding: 0.5rem 1.2rem;
            font-weight: 500;
            transition: all 0.3s ease;
        }

        .btn-group .btn:hover {
            transform: translateY(-2px);
        }

        .btn-outline-primary {
            color: var(--primary-color);
            border-color: var(--primary-color);
        }

        .btn-outline-primary:hover,
        .btn-outline-primary.active {
            background-color: var(--primary-color);
            color: white;
        }

        .btn-outline-secondary {
            color: var(--secondary-color);
            border-color: var(--secondary-color);
        }

        .btn-outline-secondary:hover,
        .btn-outline-secondary.active {
            background-color: var(--secondary-color);
            color: white;
        }

        .btn-outline-warning {
            color: var(--warning-color);
            border-color: var(--warning-color);
        }

        .btn-outline-warning:hover,
        .btn-outline-warning.active {
            background-color: var(--warning-color);
            color: white;
        }

        .btn-outline-success {
            color: var(--success-color);
            border-color: var(--success-color);
        }

        .btn-outline-success:hover,
        .btn-outline-success.active {
            background-color: var(--success-color);
            color: white;
        }

        .btn-outline-danger {
            color: var(--danger-color);
            border-color: var(--danger-color);
        }

        .btn-outline-danger:hover,
        .btn-outline-danger.active {
            background-color: var(--danger-color);
            color: white;
        }

        .table-container {
            background: white;
            padding: 1.5rem;
            border-radius: var(--border-radius);
            box-shadow: var(--box-shadow);
        }

        .table {
            margin-bottom: 0;
        }

        .table th {
            background-color: var(--light-bg);
            color: var(--primary-color);
            font-weight: 600;
            border-bottom: 2px solid #dee2e6;
            padding: 1rem;
        }

        .table td {
            padding: 1rem;
            vertical-align: middle;
        }

        .status-badge {
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-weight: 500;
            display: inline-block;
            text-align: center;
            min-width: 100px;
        }

        .status-en_attente {
            background-color: #fff3cd;
            color: #856404;
            border: 1px solid #ffeeba;
        }

        .status-approuve {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .status-refuse {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        .btn-info {
            background-color: #3498db;
            border-color: #3498db;
            color: white;
            padding: 0.5rem 1rem;
            border-radius: 20px;
            transition: all 0.3s ease;
        }

        .btn-info:hover {
            background-color: #2980b9;
            border-color: #2980b9;
            transform: translateY(-2px);
        }

        .modal-content {
            border-radius: var(--border-radius);
            box-shadow: var(--box-shadow);
        }

        .modal-header {
            background-color: var(--light-bg);
            border-bottom: 1px solid #dee2e6;
            padding: 1.5rem;
        }

        .modal-title {
            color: var(--primary-color);
            font-weight: 600;
        }

        .modal-body {
            padding: 1.5rem;
        }

        .modal-body .mb-3 {
            padding: 0.8rem;
            background-color: var(--light-bg);
            border-radius: 8px;
            margin-bottom: 1rem !important;
        }

        .modal-body strong {
            color: var(--primary-color);
            display: block;
            margin-bottom: 0.5rem;
        }

        .search-section {
            background: white;
            padding: 1.5rem;
            border-radius: var(--border-radius);
            box-shadow: var(--box-shadow);
            margin-bottom: 2rem;
        }

        .search-input {
            border-radius: 20px;
            padding-left: 2.5rem;
            border: 1px solid #dee2e6;
            transition: all 0.3s ease;
        }

        .search-input:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 0.2rem rgba(44, 62, 80, 0.25);
        }

        .search-icon {
            position: absolute;
            left: 1rem;
            top: 50%;
            transform: translateY(-50%);
            color: #6c757d;
        }

        .date-filter {
            border-radius: 20px;
            border: 1px solid #dee2e6;
            padding: 0.5rem 1rem;
            transition: all 0.3s ease;
        }

        .date-filter:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 0.2rem rgba(44, 62, 80, 0.25);
        }

        .reset-btn {
            border-radius: 20px;
            padding: 0.5rem 1.5rem;
            transition: all 0.3s ease;
        }

        .reset-btn:hover {
            transform: translateY(-2px);
        }

        .no-results {
            text-align: center;
            padding: 3rem;
            background: white;
            border-radius: var(--border-radius);
            box-shadow: var(--box-shadow);
        }

        .no-results i {
            font-size: 3rem;
            color: #6c757d;
            margin-bottom: 1rem;
        }
    </style>
</head>
<body>
    <?php include 'menu.php'; ?>

    <div class="main-content">
        <div class="page-header">
                    <h2><i class="fas fa-history me-2"></i>Historique des Congés</h2>
        </div>

        <!-- Section de recherche -->
        <div class="search-section">
            <form method="GET" class="row g-3">
                <div class="col-md-4">
                    <div class="position-relative">
                        <i class="fas fa-search search-icon"></i>
                        <input type="text" 
                               class="form-control search-input" 
                               name="search" 
                               placeholder="Rechercher par nom, prénom, matricule..."
                               value="<?= htmlspecialchars($search) ?>">
                    </div>
                </div>
                <div class="col-md-2">
                    <input type="date" 
                           class="form-control date-filter" 
                           name="date_start" 
                           placeholder="Date début"
                           value="<?= htmlspecialchars($date_start) ?>">
                </div>
                <div class="col-md-2">
                    <input type="date" 
                           class="form-control date-filter" 
                           name="date_end" 
                           placeholder="Date fin"
                           value="<?= htmlspecialchars($date_end) ?>">
                </div>
                <div class="col-md-2">
                    <select class="form-select" name="status">
                        <option value="all" <?= $status === 'all' ? 'selected' : '' ?>>Tous les statuts</option>
                        <option value="en_attente" <?= $status === 'en_attente' ? 'selected' : '' ?>>En attente</option>
                        <option value="approuve" <?= $status === 'approuve' ? 'selected' : '' ?>>Approuvé</option>
                        <option value="refuse" <?= $status === 'refuse' ? 'selected' : '' ?>>Refusé</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="fas fa-search me-2"></i>Rechercher
                    </button>
                </div>
            </form>
        </div>

        <!-- Filtres et tri -->
        <div class="filter-section">
            <div class="row align-items-center">
                <div class="col-md-6">
                    <h5><i class="fas fa-sort me-2"></i>Trier par</h5>
                    <div class="btn-group" role="group">
                        <a href="?sort=recent&status=<?= $status ?>" 
                           class="btn btn-outline-primary <?= $sort === 'recent' ? 'active' : '' ?>">
                            <i class="fas fa-clock"></i> Plus récent
                        </a>
                        <a href="?sort=ancien&status=<?= $status ?>" 
                           class="btn btn-outline-primary <?= $sort === 'ancien' ? 'active' : '' ?>">
                            <i class="fas fa-history"></i> Plus ancien
                        </a>
                        <a href="?sort=actif&status=<?= $status ?>" 
                           class="btn btn-outline-primary <?= $sort === 'actif' ? 'active' : '' ?>">
                            <i class="fas fa-calendar-check"></i> Actifs
                        </a>
                    </div>
                </div>
                <div class="col-md-6">
                    <h5><i class="fas fa-filter me-2"></i>Filtrer par statut</h5>
                    <div class="btn-group" role="group">
                        <a href="?sort=<?= $sort ?>&status=all" 
                           class="btn btn-outline-secondary <?= $status === 'all' ? 'active' : '' ?>">
                            <i class="fas fa-list"></i> Tous
                        </a>
                        <a href="?sort=<?= $sort ?>&status=en_attente" 
                           class="btn btn-outline-warning <?= $status === 'en_attente' ? 'active' : '' ?>">
                            <i class="fas fa-clock"></i> En attente
                        </a>
                        <a href="?sort=<?= $sort ?>&status=approuve" 
                           class="btn btn-outline-success <?= $status === 'approuve' ? 'active' : '' ?>">
                            <i class="fas fa-check"></i> Approuvés
                        </a>
                        <a href="?sort=<?= $sort ?>&status=refuse" 
                           class="btn btn-outline-danger <?= $status === 'refuse' ? 'active' : '' ?>">
                            <i class="fas fa-times"></i> Refusés
                        </a>
                    </div>
                </div>
            </div>
            <div class="row mt-3">
                <div class="col-12 text-end">
                    <a href="historique_conges.php" class="btn btn-outline-secondary">
                        <i class="fas fa-undo me-2"></i>Réinitialiser les filtres
                    </a>
                </div>
            </div>
        </div>

        <!-- Tableau des congés -->
        <div class="table-container">
            <?php if (empty($conges)): ?>
                <div class="no-results">
                    <i class="fas fa-search"></i>
                    <h4>Aucun résultat trouvé</h4>
                    <p class="text-muted">Essayez de modifier vos critères de recherche</p>
                    <a href="historique_conges.php" class="btn btn-primary mt-3">
                        <i class="fas fa-undo me-2"></i>Réinitialiser les filtres
                    </a>
            </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th><i class="fas fa-user me-2"></i>Employé</th>
                                <th><i class="fas fa-tag me-2"></i>Type</th>
                                <th><i class="fas fa-calendar-alt me-2"></i>Date début</th>
                                <th><i class="fas fa-calendar-alt me-2"></i>Date fin</th>
                                <th><i class="fas fa-clock me-2"></i>Durée</th>
                                <th><i class="fas fa-info-circle me-2"></i>Statut</th>
                                <th><i class="fas fa-calendar me-2"></i>Date demande</th>
                                <th><i class="fas fa-cog me-2"></i>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($conges as $conge): ?>
                            <tr>
                                    <td>
                                        <div class="fw-bold"><?= htmlspecialchars($conge['prenom'] . ' ' . $conge['nom']) ?></div>
                                        <small class="text-muted"><?= htmlspecialchars($conge['matricule']) ?></small>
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
                                        <span class="status-badge status-<?= $conge['status'] ?>">
                                            <?= ucfirst($conge['status']) ?>
                                    </span>
                                </td>
                                    <td><?= date('d/m/Y', strtotime($conge['datedemande'])) ?></td>
                                    <td>
                                        <button class="btn btn-info btn-sm" 
                                                onclick="viewDetails(<?= $conge['idconge'] ?>)">
                                            <i class="fas fa-eye"></i>
                                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Modal pour les détails -->
    <div class="modal fade" id="detailsModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="fas fa-info-circle me-2"></i>Détails du congé
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="detailsContent">
                    <!-- Le contenu sera chargé dynamiquement -->
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
    <script>
        // Initialiser les datepickers
        flatpickr(".date-filter", {
            dateFormat: "Y-m-d",
            allowInput: true
        });

        function viewDetails(id) {
            fetch(`get_conge_details.php?id=${id}`)
                .then(response => response.json())
                .then(data => {
                    document.getElementById('detailsContent').innerHTML = `
                        <div class="mb-3">
                            <strong>Employé :</strong> ${data.prenom} ${data.nom}
                        </div>
                        <div class="mb-3">
                            <strong>Type de congé :</strong> ${data.type_congé}
                        </div>
                        <div class="mb-3">
                            <strong>Période :</strong> du ${new Date(data.date_debut).toLocaleDateString()} 
                            au ${new Date(data.date_fin).toLocaleDateString()}
                        </div>
                        <div class="mb-3">
                            <strong>Durée :</strong> ${data.duree_totale} jours
                        </div>
                        <div class="mb-3">
                            <strong>Statut :</strong> 
                            <span class="status-badge status-${data.status}">
                                ${data.status.charAt(0).toUpperCase() + data.status.slice(1)}
                            </span>
                        </div>
                        <div class="mb-3">
                            <strong>Date de demande :</strong> ${new Date(data.datedemande).toLocaleDateString()}
                        </div>
                        ${data.justification ? `
                            <div class="mb-3">
                                <strong>Justification :</strong><br>
                                ${data.justification}
                            </div>
                        ` : ''}
                    `;
                    
                    new bootstrap.Modal(document.getElementById('detailsModal')).show();
                })
                .catch(error => {
                    console.error('Erreur:', error);
                    alert('Erreur lors du chargement des détails');
                });
        }
    </script>
</body>
</html> 