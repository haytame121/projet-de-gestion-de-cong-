<?php
session_start();
require 'configue.php';

// Vérification de la connexion
if (!isset($_SESSION['users']) || $_SESSION['users']['type_user'] !== 'employée') {
    header('Location: login.php');
    exit;
}

$user = $_SESSION['users'];
$matricule = $user['matricule'];

// Récupération de l'historique des congés de l'employé
$stmt = $pdo->prepare("
    SELECT c.*, u.nom as nom_user, u.prenom as prenom_user
    FROM conge c
    JOIN users u ON c.matricule = u.matricule
    WHERE c.matricule = ?
    ORDER BY c.datedemande DESC
");

$stmt->execute([$matricule]);
$conges = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Récupérer les informations sur l'ancienneté de l'employé
$stmt = $pdo->prepare("
    SELECT 
        date_embauche,
        solde,
        TIMESTAMPDIFF(YEAR, date_embauche, CURDATE()) AS annees,
        TIMESTAMPDIFF(MONTH, date_embauche, CURDATE()) % 12 AS mois,
        TIMESTAMPDIFF(DAY, date_embauche, CURDATE()) % 30 AS jours
    FROM users 
    WHERE matricule = ?
");
$stmt->execute([$matricule]);
$infos_employe = $stmt->fetch(PDO::FETCH_ASSOC);

// Calculer le niveau d'ancienneté et les bonus associés
$anciennete_ans = $infos_employe['annees'];
$bonus_anciennete = 0;

if ($anciennete_ans >= 20) {
    $bonus_anciennete = 4.5;
    $niveau_anciennete = "20 ans et plus";
} elseif ($anciennete_ans >= 10) {
    $bonus_anciennete = 3.0;
    $niveau_anciennete = "10 à 19 ans";
} elseif ($anciennete_ans >= 5) {
    $bonus_anciennete = 1.5;
    $niveau_anciennete = "5 à 9 ans";
} else {
    $niveau_anciennete = "Moins de 5 ans";
}

// Récupérer les dernières mises à jour du solde
$stmt = $pdo->prepare("
    SELECT * FROM historique_solde 
    WHERE id_user = ? 
    ORDER BY date_update DESC 
    LIMIT 5
");
$stmt->execute([$user['id']]);
$historique_solde = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tableau de bord - Historique des congés</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        :root {
            --primary-color: #3f51b5; /* Rich indigo blue */
            --primary-dark: #303f9f; /* Darker indigo */
            --secondary-color: #448aff; /* Bright blue */
            --accent-color: #4caf50; /* Green accent */
            --danger-color: #f44336; /* Red accent */
            --warning-color: #ff9800; /* Orange */
            --light-color: #ffffff;
            --light-gray: #f7fafd;
            --light-blue: #e8eaf6;
            --border-radius: 16px;
            --shadow-sm: 0 3px 10px rgba(0, 0, 0, 0.06);
            --shadow-md: 0 5px 15px rgba(0, 0, 0, 0.1);
            --shadow-hover: 0 8px 22px rgba(63, 81, 181, 0.15);
            --text-color: #2c3e50;
            --text-muted: #546e7a;
        }
        
        body {
            background-color: var(--light-gray);
            color: var(--text-color);
            font-family: 'Inter', 'Segoe UI', sans-serif;
            line-height: 1.6;
        }
        
        /* Modern top navigation */
        .navbar {
            background-color: var(--light-color);
            box-shadow: var(--shadow-sm);
            padding: 15px 0;
        }
        
        .navbar-dark {
            background: linear-gradient(145deg, var(--primary-color), var(--primary-dark));
        }
        
        .logo-container {
            display: flex;
            align-items: center;
        }
        
        .logo-img {
            height: 40px;
            margin-right: 12px;
            filter: drop-shadow(0 2px 4px rgba(0,0,0,0.1));
        }
        
        .app-title {
            font-weight: 700;
            font-size: 1.4rem;
            letter-spacing: -0.5px;
            background: linear-gradient(90deg, #ffffff, #e8eaf6);
            background-clip: text;
            -webkit-background-clip: text;
            color: transparent;
            text-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        
        .navbar-text {
            font-weight: 500;
            display: flex;
            align-items: center;
        }
        
        .btn-logout {
            background-color: rgba(255, 255, 255, 0.15);
            border: none;
            color: white;
            padding: 9px 18px;
            border-radius: 8px;
            font-weight: 500;
            transition: all 0.2s ease;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .btn-logout:hover {
            background-color: rgba(255, 255, 255, 0.25);
            transform: translateY(-1px);
        }
        
        .btn-profile {
            background-color: rgba(255, 255, 255, 0.15);
            border: none;
            color: white;
            padding: 9px 18px;
            border-radius: 8px;
            font-weight: 500;
            transition: all 0.2s ease;
            display: flex;
            align-items: center;
            gap: 8px;
            margin-right: 10px;
        }
        
        .btn-profile:hover {
            background-color: rgba(255, 255, 255, 0.25);
            transform: translateY(-1px);
            color: white;
        }
        
        /* Dashboard header */
        .dashboard-header {
            color: var(--primary-dark);
            font-weight: 700;
            margin-bottom: 30px;
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 1.8rem;
        }
        
        /* Card designs */
        .card {
            border: none;
            border-radius: var(--border-radius);
            box-shadow: var(--shadow-sm);
            margin-bottom: 24px;
            transition: all 0.3s ease;
            overflow: hidden;
            background: linear-gradient(145deg, #ffffff, #f9fafb);
        }
        
        .card:hover {
            box-shadow: var(--shadow-hover);
            transform: translateY(-3px);
        }
        
        .card-header {
            font-weight: 600;
            padding: 18px 20px;
            border-bottom: 1px solid rgba(0, 0, 0, 0.05);
            display: flex;
            align-items: center;
            gap: 10px;
            background-color: rgba(255, 255, 255, 0.8);
        }
        
        .card-primary {
            border-top: 4px solid var(--primary-color);
            background: linear-gradient(165deg, #ffffff, var(--light-blue));
        }
        
        .card-primary .card-header {
            background-color: #fff;
            color: var(--primary-color);
        }
        
        .card-info {
            border-top: 4px solid var(--secondary-color);
            background: linear-gradient(165deg, #ffffff, #e3f2fd);
        }
        
        .card-info .card-header {
            background-color: #fff;
            color: var(--secondary-color);
        }
        
        .card-body {
            padding: 24px;
        }
        
        /* Stats cards */
        .stats-card {
            border-radius: var(--border-radius);
            background: linear-gradient(145deg, var(--light-color), var(--light-blue));
            padding: 20px;
            margin-bottom: 15px;
            box-shadow: var(--shadow-sm);
            position: relative;
            overflow: hidden;
            border-left: 4px solid var(--secondary-color);
        }
        
        .stats-card::before {
            content: "";
            position: absolute;
            top: -30px;
            right: -30px;
            width: 120px;
            height: 120px;
            border-radius: 50%;
            background: rgba(68, 138, 255, 0.1);
            z-index: 0;
        }
        
        .stats-card::after {
            content: "";
            position: absolute;
            bottom: -20px;
            left: -20px;
            width: 80px;
            height: 80px;
            border-radius: 50%;
            background: rgba(68, 138, 255, 0.08);
            z-index: 0;
        }
        
        .badge-counter {
            font-size: 2rem;
            font-weight: 700;
            color: var(--primary-color);
            line-height: 1.1;
            position: relative;
            z-index: 1;
        }
        
        .badge-counter small {
            font-size: 0.9rem;
            font-weight: 500;
            color: var(--text-muted);
        }
        
        /* Info text styling */
        .info-label {
            color: var(--text-muted);
            font-size: 0.9rem;
            margin-bottom: 5px;
            font-weight: 500;
        }
        
        .info-value {
            font-weight: 600;
            color: var(--primary-color);
            font-size: 1.05rem;
            margin-bottom: 16px;
        }
        
        .info-icon {
            width: 36px;
            height: 36px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            background-color: rgba(92, 137, 228, 0.1);
            color: var(--secondary-color);
            margin-right: 12px;
        }
        
        /* Badges */
        .badge {
            padding: 8px 12px;
            font-weight: 500;
            border-radius: 6px;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            font-size: 0.8rem;
        }
        
        /* Buttons */
        .btn-action {
            border-radius: 8px;
            font-weight: 500;
            padding: 7px 12px;
            text-transform: none;
            font-size: 0.85rem;
            margin: 2px;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            transition: all 0.25s;
            box-shadow: 0 2px 5px rgba(0,0,0,0.08);
        }
        
        .btn-action:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0,0,0,0.12);
        }
        
        .btn-new {
            background: linear-gradient(145deg, var(--primary-color), var(--primary-dark));
            color: white;
            border: none;
            padding: 12px 28px;
            border-radius: 50px;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s;
            box-shadow: 0 4px 12px rgba(63, 81, 181, 0.3);
        }
        
        .btn-new:hover {
            background: linear-gradient(145deg, var(--primary-dark), var(--primary-color));
            color: white;
            transform: translateY(-3px);
            box-shadow: 0 6px 16px rgba(63, 81, 181, 0.4);
        }
        
        /* Section titles */
        .section-title {
            color: var(--primary-dark);
            font-weight: 700;
            margin-bottom: 24px;
            padding-bottom: 12px;
            border-bottom: 2px solid var(--secondary-color);
            display: inline-flex;
            align-items: center;
            gap: 12px;
        }
        
        /* Tables */
        .table {
            border-radius: var(--border-radius);
            overflow: hidden;
            margin-bottom: 0;
        }
        
        .table-container {
            border-radius: var(--border-radius);
            box-shadow: var(--shadow-sm);
            overflow: hidden;
            background-color: #fff;
        }
        
        .table thead {
            background: linear-gradient(135deg, var(--primary-color), var(--primary-dark));
            color: white;
        }
        
        .table th {
            font-weight: 600;
            font-size: 0.9rem;
            padding: 14px 16px;
            letter-spacing: -0.2px;
            border-bottom: none;
        }
        
        .table td {
            padding: 14px 16px;
            vertical-align: middle;
            border-color: rgba(0, 0, 0, 0.05);
        }
        
        .table-striped tbody tr:nth-of-type(odd) {
            background-color: rgba(247, 249, 252, 0.7);
        }
        
        /* Status badges */
        .status-badge {
            padding: 8px 12px;
            font-weight: 500;
            border-radius: 20px;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }
        
        .status-badge.approved {
            background-color: rgba(96, 211, 148, 0.15);
            color: #2c9c69;
        }
        
        .status-badge.pending {
            background-color: rgba(249, 168, 38, 0.15);
            color: #b17512;
        }
        
        .status-badge.rejected {
            background-color: rgba(229, 62, 62, 0.15);
            color: #c53030;
        }
        
        .status-badge.cancelled {
            background-color: rgba(100, 116, 139, 0.15);
            color: #475569;
        }
        
        /* Modal styling */
        .modal-header {
            background: linear-gradient(135deg, var(--primary-color), var(--primary-dark));
            color: white;
            border-bottom: none;
            border-radius: var(--border-radius) var(--border-radius) 0 0;
        }
        
        .modal-content {
            border: none;
            border-radius: var(--border-radius);
            box-shadow: var(--shadow-md);
        }
        
        .modal-title {
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .modal-footer {
            border-top: 1px solid rgba(0, 0, 0, 0.05);
        }
        
        /* Animations and effects */
        @keyframes pulse {
            0% {
                transform: scale(1);
            }
            50% {
                transform: scale(1.05);
            }
            100% {
                transform: scale(1);
            }
        }
        
        .profile-dropdown {
            position: relative;
            cursor: pointer;
        }
        
        .profile-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background-color: #e2e8f0;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--primary-color);
            font-weight: 600;
            margin-right: 10px;
        }
        
        /* Footer styling */
        footer {
            margin-top: 50px;
            padding: 18px 0;
            background-color: #fff;
            border-top: 1px solid rgba(0, 0, 0, 0.05);
        }
        
        /* Info-grid layout */
        .info-grid {
            display: grid;
            grid-template-columns: 1fr;
            gap: 16px;
        }
        
        @media (min-width: 768px) {
            .info-grid {
                grid-template-columns: 1fr 1fr;
            }
        }
        
        .info-item {
            display: flex;
            align-items: flex-start;
            margin-bottom: 12px;
        }
        
        /* Bonus badges */
        .bonus-badge {
            display: flex;
            align-items: center;
            gap: 8px;
            background-color: rgba(92, 137, 228, 0.1);
            padding: 10px 15px;
            border-radius: 8px;
            margin-bottom: 12px;
        }
        
        .bonus-badge i {
            color: var(--secondary-color);
        }
        
        .bonus-badge .bonus-label {
            color: var(--text-muted);
            font-size: 0.9rem;
        }
        
        .bonus-badge .bonus-value {
            color: var(--primary-color);
            font-weight: 600;
            margin-left: auto;
        }
        
        /* Empty state */
        .empty-state {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 40px 20px;
            text-align: center;
        }
        
        .empty-state-icon {
            font-size: 3rem;
            color: #cbd5e1;
            margin-bottom: 20px;
        }
    </style>
</head>
<body>
    <!-- Modern navigation bar -->
    <nav class="navbar navbar-expand-lg navbar-dark">
        <div class="container">
            <a class="navbar-brand" href="#">
                <div class="logo-container">
                    <img src="images/LOGO1.png" alt="Logo" class="logo-img">
                    <span class="app-title">Système de Gestion des Congés</span>
                </div>
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto align-items-center">
                    <li class="nav-item">
                        <a href="profile.php" class="btn-profile">
                            <i class="fas fa-user-circle"></i>
                            Mon Profil
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="logout.php" class="btn-logout">
                            <i class="fas fa-sign-out-alt"></i>
                            Déconnexion
                        </a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <h2 class="dashboard-header">
            <i class="fas fa-tachometer-alt"></i>
            Tableau de bord employé
        </h2>
        
        <div class="row mb-4">
            <div class="col-md-6">
                <div class="card card-primary h-100">
                    <div class="card-header">
                        <i class="fas fa-info-circle"></i>
                        Informations sur vos congés
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-12 col-lg-6">
                                <div class="info-item">
                                    <div class="info-icon">
                                        <i class="fas fa-calendar-check"></i>
                                    </div>
                                    <div>
                                        <div class="info-label">Date d'embauche</div>
                                        <div class="info-value"><?= htmlspecialchars($infos_employe['date_embauche']) ?></div>
                                    </div>
                                </div>
                                
                                <div class="info-item">
                                    <div class="info-icon">
                                        <i class="fas fa-business-time"></i>
                                    </div>
                                    <div>
                                        <div class="info-label">Ancienneté</div>
                                        <div class="info-value"><?= htmlspecialchars($infos_employe['annees']) ?> ans, <?= htmlspecialchars($infos_employe['mois']) ?> mois</div>
                                    </div>
                                </div>
                                
                                <div class="info-item">
                                    <div class="info-icon">
                                        <i class="fas fa-award"></i>
                                    </div>
                                    <div>
                                        <div class="info-label">Niveau d'ancienneté</div>
                                        <div class="info-value"><?= htmlspecialchars($niveau_anciennete) ?></div>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="col-md-12 col-lg-6">
                                <div class="stats-card mb-4">
                                    <div class="small text-muted mb-1">Solde actuel</div>
                                    <div class="badge-counter">
                                        <?= htmlspecialchars($infos_employe['solde']) ?> <small>jours</small>
                                    </div>
                                </div>
                                
                                <div class="bonus-badge">
                                    <i class="fas fa-plus-circle"></i>
                                    <span class="bonus-label">Bonus mensuel</span>
                                    <span class="bonus-value">1.5 jours</span>
                                </div>
                                
                                <?php if ($bonus_anciennete > 0): ?>
                                <div class="bonus-badge">
                                    <i class="fas fa-medal"></i>
                                    <span class="bonus-label">Bonus d'ancienneté</span>
                                    <span class="bonus-value"><?= htmlspecialchars($bonus_anciennete) ?> jours</span>
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-md-6">
                <div class="card card-info h-100">
                    <div class="card-header">
                        <i class="fas fa-history"></i>
                        Dernières mises à jour du solde
                    </div>
                    <div class="card-body p-0">
                        <?php if (empty($historique_solde)): ?>
                            <div class="empty-state">
                                <div class="empty-state-icon">
                                    <i class="fas fa-history"></i>
                                </div>
                                <h6>Aucune mise à jour récente</h6>
                                <p class="text-muted">Votre historique de solde sera affiché ici</p>
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-hover mb-0">
                                    <thead>
                                        <tr>
                                            <th><i class="fas fa-calendar-day me-1"></i> Date</th>
                                            <th><i class="fas fa-tag me-1"></i> Type</th>
                                            <th><i class="fas fa-angle-double-left me-1"></i> Avant</th>
                                            <th><i class="fas fa-angle-double-right me-1"></i> Après</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($historique_solde as $hs): ?>
                                            <tr>
                                                <td><?= htmlspecialchars(date('d/m/Y', strtotime($hs['date_update']))) ?></td>
                                                <td>
                                                    <span class="badge bg-<?= 
                                                        $hs['type_update'] == 'mensuel' ? 'primary' : 
                                                        ($hs['type_update'] == 'anciennete' ? 'success' : 'warning') ?>">
                                                        <i class="fas <?= 
                                                        $hs['type_update'] == 'mensuel' ? 'fa-calendar-plus' : 
                                                        ($hs['type_update'] == 'anciennete' ? 'fa-award' : 'fa-exchange-alt') ?>"></i>
                                                        <?= htmlspecialchars($hs['type_update']) ?>
                                                    </span>
                                                </td>
                                                <td><?= htmlspecialchars($hs['solde_avant']) ?></td>
                                                <td class="fw-bold"><?= htmlspecialchars($hs['solde_apres']) ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <div class="d-flex justify-content-between align-items-center mb-4">
            <h3 class="section-title">
                <i class="fas fa-list-alt"></i>
                Historique de vos congés
            </h3>
            
            <a href="demandeCongé.php" class="btn-new">
                <i class="fas fa-plus"></i>
                Nouvelle demande
            </a>
        </div>
        
        <?php if (empty($conges)): ?>
            <div class="card">
                <div class="card-body empty-state">
                    <div class="empty-state-icon">
                        <i class="fas fa-calendar-alt"></i>
                    </div>
                    <h5>Aucune demande de congé</h5>
                    <p class="text-muted">Vous n'avez pas encore effectué de demande de congé</p>
                    <a href="demandeCongé.php" class="btn btn-primary mt-3">
                        <i class="fas fa-plus me-2"></i>
                        Faire une demande
                    </a>
                </div>
            </div>
        <?php else: ?>
            <div class="table-container">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th><i class="fas fa-hashtag me-1"></i> N°</th>
                                <th><i class="fas fa-calendar-plus me-1"></i> Date début</th>
                                <th><i class="fas fa-calendar-minus me-1"></i> Date fin</th>
                                <th><i class="fas fa-balance-scale-left me-1"></i> Solde</th>
                                <th><i class="fas fa-calendar-day me-1"></i> Date demande</th>
                                <th><i class="fas fa-user-tie me-1"></i> Responsable</th>
                                <th><i class="fas fa-calendar-day me-1"></i> Date validation</th>
                                <th><i class="fas fa-check-circle me-1"></i> Statut</th>
                                <th><i class="fas fa-cogs me-1"></i> Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($conges as $conge): ?>
                            <tr>
                                <td><?= htmlspecialchars($conge['idconge']) ?></td>
                                <td>
                                    <div class="fw-semibold"><?= htmlspecialchars(date('d/m/Y', strtotime($conge['date_debut']))) ?></div>
                                </td>
                                <td>
                                    <div class="fw-semibold"><?= htmlspecialchars(date('d/m/Y', strtotime($conge['date_fin']))) ?></div>
                                </td>
                                <td>
                                    <?php if (!empty($conge['solde_avant'])): ?>
                                    <div class="d-flex flex-column">
                                        <div class="small text-muted">Avant: <?= htmlspecialchars($conge['solde_avant']) ?></div>
                                        <div class="fw-semibold">Après: <?= htmlspecialchars($conge['solde_apres'] ?? '-') ?></div>
                                    </div>
                                    <?php else: ?>
                                    <div>-</div>
                                    <?php endif; ?>
                                </td>
                                <td><?= htmlspecialchars(date('d/m/Y', strtotime($conge['datedemande']))) ?></td>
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
                                        <?= htmlspecialchars(date('d/m/Y', strtotime($conge['date_validation']))) ?>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="status-badge <?= 
                                        $conge['status'] == 'approuve' ? 'approved' : 
                                        ($conge['status'] == 'refuse' ? 'rejected' : 
                                        ($conge['status'] == 'annule' ? 'cancelled' : 'pending')) ?>">
                                        <i class="fas <?= 
                                        $conge['status'] == 'approuve' ? 'fa-check-circle' : 
                                        ($conge['status'] == 'refuse' ? 'fa-times-circle' : 
                                        ($conge['status'] == 'annule' ? 'fa-ban' : 'fa-clock')) ?>"></i>
                                        <?= htmlspecialchars($conge['status'] == 'approuve' ? 'Validé' : 
                                             ($conge['status'] == 'refuse' ? 'Refusé' : 
                                             ($conge['status'] == 'annule' ? 'Annulé' : 'En attente'))) ?>
                                    </div>
                                </td>
                                <td>
                                    <div class="d-flex gap-1">
                                        <?php if ($conge['status'] == 'approuve'): ?>
                                            <a href="imprimer_conge.php?id=<?= htmlspecialchars($conge['idconge']) ?>" class="btn btn-sm btn-primary btn-action">
                                                <i class="fas fa-print"></i> 
                                                <span class="d-none d-lg-inline">Imprimer</span>
                                            </a>
                                        <?php endif; ?>
                                        <?php if ($conge['status'] == 'en_attente'): ?>
                                            <a href="annuler_conge.php?id=<?= htmlspecialchars($conge['idconge']) ?>" 
                                               class="btn btn-sm btn-danger btn-action" 
                                               onclick="return confirm('Êtes-vous sûr de vouloir annuler cette demande ?');">
                                               <i class="fas fa-ban"></i>
                                               <span class="d-none d-lg-inline">Annuler</span>
                                            </a>
                                        <?php endif; ?>
                                        <?php if ($conge['status'] == 'refuse' && !empty($conge['justification'])): ?>
                                            <button type="button" class="btn btn-sm btn-outline-secondary btn-action"
                                                    data-bs-toggle="modal" data-bs-target="#justificationModal<?= $conge['idconge'] ?>">
                                                    <i class="fas fa-info-circle"></i>
                                                    <span class="d-none d-lg-inline">Voir motif</span>
                                            </button>
                                            
                                            <!-- Modal pour afficher la justification -->
                                            <div class="modal fade" id="justificationModal<?= $conge['idconge'] ?>" tabindex="-1" aria-hidden="true">
                                                <div class="modal-dialog modal-dialog-centered">
                                                    <div class="modal-content">
                                                        <div class="modal-header">
                                                            <h5 class="modal-title">
                                                                <i class="fas fa-comment-alt"></i>
                                                                Motif du refus
                                                            </h5>
                                                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                                        </div>
                                                        <div class="modal-body">
                                                            <div class="d-flex align-items-center mb-3">
                                                                <div class="info-icon me-3">
                                                                    <i class="fas fa-user-tie"></i>
                                                                </div>
                                                                <div>
                                                                    <h6 class="mb-1">Demande refusée par :</h6>
                                                                    <p class="mb-0 fw-bold"><?= htmlspecialchars($conge['nom_responsable']) ?></p>
                                                                </div>
                                                            </div>
                                                            <p class="mb-3">
                                                                <i class="fas fa-calendar-day me-2 text-secondary"></i>
                                                                <strong>Date :</strong> <?= htmlspecialchars(date('d/m/Y', strtotime($conge['date_validation']))) ?>
                                                            </p>
                                                            <div class="alert alert-light border">
                                                                <i class="fas fa-quote-left fa-2x text-secondary opacity-25 position-absolute start-0 ms-3"></i>
                                                <div class="ps-4 pe-2 pt-3 pb-2">
                                                    <?= nl2br(htmlspecialchars($conge['justification'])) ?>
                                                </div>
                                            </div>
                                                        </div>
                                                        <div class="modal-footer">
                                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                                                                <i class="fas fa-times me-1"></i> Fermer
                                                            </button>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <footer class="mt-5 py-3">
        <div class="container text-center text-muted">
            <p class="mb-0">&copy; 2025 Système de Gestion des Congés | Tous droits réservés</p>
        </div>
    </footer>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    $(document).ready(function() {
        // Add animation effects
        $('.card').addClass('animate__animated animate__fadeIn');
        
        // Confirm logout
        $('.btn-logout').click(function(e) {
            if(!confirm('Êtes-vous sûr de vouloir vous déconnecter ?')) {
                e.preventDefault();
            }
        });
        
        // Add tooltip to buttons
        $('[data-bs-toggle="tooltip"]').tooltip();
        
        // Animation for the solde counter
        $('.badge-counter').each(function () {
            $(this).prop('Counter', 0).animate({
                Counter: parseFloat($(this).text())
            }, {
                duration: 1000,
                easing: 'swing',
                step: function (now) {
                    $(this).text(Math.ceil(now));
                },
                complete: function() {
                    // Add the "jours" text back after animation
                    let currentText = $(this).text();
                    $(this).html(currentText + ' <small>jours</small>');
                }
            });
        });
    });
    </script>
</body>
</html>