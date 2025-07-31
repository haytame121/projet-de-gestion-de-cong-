<?php
session_start();
require 'configue.php';
require 'calcul_jour_ouvre.php';

// Ajout des en-têtes de sécurité
header("X-Frame-Options: DENY");
header("X-XSS-Protection: 1; mode=block");
header("X-Content-Type-Options: nosniff");
header("Content-Security-Policy: default-src 'self' https:; script-src 'self' 'unsafe-inline' https:; style-src 'self' 'unsafe-inline' https:; img-src 'self' data: https:;");

// Initialisation de la classe CalculJoursOuvres
$calculJoursOuvres = new CalculJoursOuvres($pdo);

// Fonction pour vérifier si une date est un jour férié
function estJourFerie($date, $pdo) {
    $jour = date('d', strtotime($date));
    $mois = date('m', strtotime($date));
    $annee = date('Y', strtotime($date));
    
    $stmt = $pdo->prepare("
        SELECT * FROM system_jour_ferie 
        WHERE (jour = ? AND mois = ? AND (annee = ? OR est_recurrent = 1))
    ");
    $stmt->execute([$jour, $mois, $annee]);
    return $stmt->fetch() !== false;
}

// Fonction pour calculer les jours ouvrés entre deux dates
function calculerJoursOuvres($date_debut, $date_fin, $pdo) {
    $jours_ouvres = 0;
    $date = new DateTime($date_debut);
    $date_fin = new DateTime($date_fin);
    
    while ($date <= $date_fin) {
        // Vérifier si c'est un jour de semaine (1-5) et pas un jour férié
        if ($date->format('N') <= 5 && !estJourFerie($date->format('Y-m-d'), $pdo)) {
            $jours_ouvres++;
        }
        $date->modify('+1 day');
    }
    
    return $jours_ouvres;
}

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
if (!isset($_SESSION['users'])) {
    header('Location: login.php');
    exit;
}

$user = $_SESSION['users'];
$error = '';
$success = '';

// Récupérer le solde actuel de l'utilisateur
$stmt = $pdo->prepare("SELECT solde FROM users WHERE matricule = ?");
$stmt->execute([$user['matricule']]);
$current_solde = $stmt->fetchColumn();
$_SESSION['users']['solde'] = $current_solde;

// Fonction pour nettoyer les entrées
function cleanInput($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
    return $data;
}

// Fonction pour valider la date
function validateDate($date) {
    $d = DateTime::createFromFormat('Y-m-d', $date);
    return $d && $d->format('Y-m-d') === $date;
}

// Traitement du formulaire
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Validation CSRF
        if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
            throw new Exception("Erreur de sécurité : Token CSRF invalide");
        }

        // Nettoyage et validation des entrées
        $type_conge = cleanInput($_POST['type_conge']);
        $datedebut = cleanInput($_POST['datedebut']);
        $datefin = cleanInput($_POST['datefin']);
        $raison = cleanInput($_POST['raison'] ?? '');

        // Validation des dates
        if (!validateDate($datedebut) || !validateDate($datefin)) {
            throw new Exception("Format de date invalide");
        }

        $date_debut = new DateTime($datedebut);
        $date_fin = new DateTime($datefin);
        
        // Vérification que la date de début n'est pas dans le passé
        $today = new DateTime();
        $today->setTime(0, 0, 0);
        if ($date_debut < $today) {
            throw new Exception("La date de début ne peut pas être dans le passé");
        }
        
        if ($date_debut > $date_fin) {
            throw new Exception("La date de début doit être antérieure à la date de fin");
        }

        // Calcul du nombre de jours ouvrés avec la nouvelle classe
        $resultat = $calculJoursOuvres->calculerJoursOuvres($datedebut, $datefin);
        $nb_jours = $resultat['jours_ouvres'];

        if ($nb_jours <= 0) {
            throw new Exception("La période sélectionnée ne contient aucun jour ouvré");
        }

        // Vérification du solde avec une transaction
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare("SELECT solde FROM users WHERE matricule = ? FOR UPDATE");
            $stmt->execute([$user['matricule']]);
            $current_solde = $stmt->fetchColumn();

            $soldeavant = $current_solde;
            $soldeapres = $soldeavant - $nb_jours;

            if (typeCongeDeduitSolde($type_conge)) {
                if ($nb_jours > $soldeavant) {
                    throw new Exception("Solde de congés insuffisant. Vous avez {$soldeavant} jours disponibles, mais vous demandez {$nb_jours} jours ouvrés.");
                }
                // On ne met plus à jour le solde ici, seulement lors de la validation
            }

            // Insertion de la demande avec les détails des jours
            $stmt = $pdo->prepare("
                INSERT INTO conge (
                    matricule, 
                    date_debut, 
                    date_fin, 
                    type_congé,
                    status, 
                    solde_avant, 
                    solde_apres, 
                    datedemande,
                    nom_user,
                    justification
                ) VALUES (?, ?, ?, ?, 'en_attente', ?, ?, CURDATE(), ?, ?)
            ");

            $stmt->execute([
                $user['matricule'],
                $datedebut,
                $datefin,
                $type_conge,
                $soldeavant,
                $soldeapres,
                $user['nom'],
                $raison
            ]);

            $pdo->commit();
            $success = "Votre demande de congé a été enregistrée avec succès";
            
            // Redirection avec message de succès
            $_SESSION['success_message'] = $success;
            header("location:dashbordEmployés.php");
            exit();
            
        } catch (Exception $e) {
            $pdo->rollBack();
            throw $e;
        }
        
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

// Génération du token CSRF
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Récupérer la liste des types de congés
$types_conges = [
    'Congé annuel',
    'Congé maladie',
    'Congé maternité',
    'Congé paternité',
    'Congé sans solde',
    'Congé exceptionnel'
];

// Récupérer les jours fériés
$stmt = $pdo->prepare("SELECT * FROM system_jour_ferie WHERE est_recurrent = 1 OR annee = YEAR(CURDATE())");
$stmt->execute();
$jours_feries = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Demande de Congé</title>
    <link rel="icon" type="image/png" href="images/LOGO1.png">
    <link rel="apple-touch-icon" href="images/LOGO1.png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary-color: #0a2351;
            --primary-dark: #071a3d;
            --secondary-color: #1a3a6d;
            --accent-color: #2e5eaa;
            --text-color: #ffffff;
            --light-text: #e0e0e0;
            --light-bg: #f8f9fa;
            --border-color: #2e5eaa;
        }
        
        body {
            background-color: #f0f2f5;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        .navbar {
            background-color: var(--primary-color);
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.2);
        }
        
        .navbar-brand {
            font-weight: bold;
            color: var(--text-color) !important;
            display: flex;
            align-items: center;
        }
        
        .navbar-logo {
            height: 40px;
            margin-right: 10px;
        }
        
        .card {
            border: none;
            border-radius: 10px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
            overflow: hidden;
        }
        
        .card-header {
            background-color: var(--primary-color);
            color: var(--text-color);
            border-bottom: none;
            padding: 1.2rem;
        }
        
        .form-label {
            font-weight: 500;
            color: #495057;
        }
        
        .form-control, .form-select {
            border-radius: 6px;
            border: 1px solid #ced4da;
            padding: 0.6rem 0.75rem;
        }
        
        .form-control:focus, .form-select:focus {
            border-color: var(--accent-color);
            box-shadow: 0 0 0 0.2rem rgba(10, 35, 81, 0.25);
        }
        
        .btn-primary {
            background-color: var(--primary-color);
            border-color: var(--primary-color);
        }
        
        .btn-primary:hover, .btn-primary:focus {
            background-color: var(--secondary-color);
            border-color: var(--secondary-color);
        }
        
        .btn-secondary {
            background-color: #6c757d;
            border-color: #6c757d;
        }
        
        .btn-outline-secondary {
            color: var(--accent-color);
            border-color: var(--accent-color);
        }
        
        .btn-outline-secondary:hover {
            background-color: var(--accent-color);
            color: white;
        }
        
        .info-card {
            background-color: #eef2f7;
            border-left: 4px solid var(--accent-color);
        }
        
        .badge-info {
            background-color: var(--accent-color);
        }
        
        .progress {
            height: 8px;
            margin-top: 5px;
        }
        
        .progress-bar {
            background-color: var(--accent-color);
        }
        
        .details-toggle {
            cursor: pointer;
            color: var(--accent-color);
        }
        
        .date-input-container {
            position: relative;
        }
        
        .date-btn-group {
            position: absolute;
            right: 0;
            top: 0;
            height: 100%;
            display: flex;
        }
        
        .date-btn {
            height: 100%;
            border-top-left-radius: 0;
            border-bottom-left-radius: 0;
        }
        
        .holiday-item {
            padding: 5px 10px;
            border-radius: 4px;
            background-color: rgba(46, 94, 170, 0.1);
            margin-bottom: 5px;
        }
        
        .badge {
            font-weight: 500;
        }
        
        /* Animations */
        .fade-in {
            animation: fadeIn 0.5s;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }
        
        .pulse {
            animation: pulse 2s infinite;
        }
        
        @keyframes pulse {
            0% { box-shadow: 0 0 0 0 rgba(10, 35, 81, 0.7); }
            70% { box-shadow: 0 0 0 10px rgba(10, 35, 81, 0); }
            100% { box-shadow: 0 0 0 0 rgba(10, 35, 81, 0); }
        }
        
        /* Logo container styles */
        .logo-container {
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 15px 0;
            background: var(--primary-color);
            border-radius: 8px 8px 0 0;
            margin-bottom: -1px;
        }
        
        .logo-text {
            font-size: 20px;
            font-weight: bold;
            color: var(--text-color);
            margin-left: 15px;
        }

        /* Modern vertical navigation */
        .sidebar {
            position: fixed;
            top: 0;
            left: 0;
            height: 100vh;
            width: 280px;
            background: linear-gradient(145deg, var(--primary-color), var(--primary-dark));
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
            background: rgba(255, 255, 255, 0.2);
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

        .main-content {
            margin-left: 280px;
            padding: 2rem;
            transition: margin-left 0.3s ease;
        }

        @media (max-width: 768px) {
            .sidebar {
                transform: translateX(-100%);
            }

            .sidebar.active {
                transform: translateX(0);
            }

            .main-content {
                margin-left: 0;
            }

            .menu-toggle {
                display: block;
            }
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
    </style>
</head>
<body>
    <!-- Vertical Sidebar -->
    <div class="sidebar">
        <div class="sidebar-header">
            <img src="images/LOGO1.png" alt="Logo" class="sidebar-logo">
            <h1 class="sidebar-title">Gestion Congés</h1>
        </div>

        <ul class="nav-menu">
            <li class="nav-item">
                <a href="dashbordEmployés.php" class="nav-link">
                    <i class="fas fa-home"></i>
                    <span>Accueil</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="demandeCongé.php" class="nav-link active">
                    <i class="fas fa-calendar-plus"></i>
                    <span>Demander un congé</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="profile.php" class="nav-link">
                    <i class="fas fa-user"></i>
                    <span>Mon Profil</span>
                </a>
            </li>
        </ul>

        <div class="sidebar-footer">
            <div class="user-profile">
                <div class="user-avatar">
                    <i class="fas fa-user"></i>
                </div>
                <div class="user-info">
                    <h6 class="user-name"><?= htmlspecialchars($user['nom'] . ' ' . $user['prenom']) ?></h6>
                    <span class="user-role">Employé</span>
                </div>
            </div>
            <a href="logout.php" class="nav-link">
                <i class="fas fa-sign-out-alt"></i>
                <span>Déconnexion</span>
            </a>
        </div>
    </div>

    <button class="menu-toggle">
        <i class="fas fa-bars"></i>
    </button>

    <div class="main-content">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-8">
                    <!-- Added logo container before the card -->
                    <div class="logo-container mb-3 text-center">
                        <img src="images/LOGO1.png" alt="Logo" height="60">
                        <div class="logo-text">Gestion des Congés</div>
                    </div>
                    
                    <div class="card mb-4 fade-in">
                        <div class="card-header">
                            <h3 class="mb-0 text-center">
                                <i class="fas fa-calendar-plus me-2"></i>Demande de Congé
                            </h3>
                        </div>
                        <div class="card-body">
                            <?php if ($error): ?>
                                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                                    <i class="fas fa-exclamation-circle me-2"></i>
                                    <?php echo htmlspecialchars($error); ?>
                                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                                </div>
                            <?php endif; ?>

                            <?php if ($success): ?>
                                <div class="alert alert-success alert-dismissible fade show" role="alert">
                                    <i class="fas fa-check-circle me-2"></i>
                                    <?php echo htmlspecialchars($success); ?>
                                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                                </div>
                            <?php endif; ?>

                            <form id="congeForm" class="needs-validation" novalidate method="POST">
                                <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                                
                                <div class="mb-3">
                                    <label for="type_conge" class="form-label">
                                        <i class="fas fa-tag me-1"></i> Type de congé
                                    </label>
                                    <select class="form-select" id="type_conge" name="type_conge" required>
                                        <option value="">Sélectionnez un type de congé</option>
                                        <?php foreach ($types_conges as $type): ?>
                                            <option value="<?php echo htmlspecialchars($type); ?>">
                                                <?php echo htmlspecialchars($type); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <div class="invalid-feedback">Veuillez sélectionner un type de congé</div>
                                </div>

                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label for="datedebut" class="form-label">
                                            <i class="fas fa-calendar me-1"></i> Date de début
                                        </label>
                                        <div class="input-group">
                                            <input type="date" class="form-control" id="datedebut" name="datedebut" required>
                                            <button type="button" class="btn btn-outline-secondary" id="btn_aujourdhui">
                                                <i class="fas fa-calendar-day"></i> Aujourd'hui
                                            </button>
                                        </div>
                                        <div class="invalid-feedback">Veuillez sélectionner une date de début</div>
                                    </div>

                                    <div class="col-md-6 mb-3">
                                        <label for="datefin" class="form-label">
                                            <i class="fas fa-calendar-check me-1"></i> Date de fin
                                        </label>
                                        <div class="input-group">
                                            <input type="date" class="form-control" id="datefin" name="datefin" required>
                                            <button type="button" class="btn btn-outline-secondary" id="btn_meme_jour">
                                                <i class="fas fa-equals"></i> Même jour
                                            </button>
                                        </div>
                                        <div class="invalid-feedback">Veuillez sélectionner une date de fin</div>
                                    </div>
                                </div>

                                <div class="mb-4">
                                    <label for="raison" class="form-label">
                                        <i class="fas fa-comment me-1"></i> Raison (optionnel)
                                    </label>
                                    <textarea class="form-control" id="raison" name="raison" rows="3" 
                                              placeholder="Précisez la raison de votre demande si nécessaire..."></textarea>
                                </div>

                                <div class="card info-card mb-4">
                                    <div class="card-body">
                                        <h5 class="card-title">
                                            <i class="fas fa-info-circle me-2"></i>Informations sur le solde
                                        </h5>
                                        
                                        <div class="row mb-3">
                                            <div class="col-md-4">
                                                <div class="d-flex justify-content-between align-items-center">
                                                    <span>Solde actuel:</span>
                                                    <span class="badge bg-primary" id="solde_actuel"><?php echo $current_solde; ?></span>
                                                </div>
                                                <div class="progress">
                                                    <div class="progress-bar" role="progressbar" style="width: 100%" id="solde_progress"></div>
                                                </div>
                                            </div>
                                            
                                            <div class="col-md-4">
                                                <div class="d-flex justify-content-between align-items-center">
                                                    <span>Jours demandés:</span>
                                                    <span class="badge bg-info" id="jours_demandes">0</span>
                                                </div>
                                                <div class="progress">
                                                    <div class="progress-bar bg-info" role="progressbar" style="width: 0%" id="jours_progress"></div>
                                                </div>
                                            </div>
                                            
                                            <div class="col-md-4">
                                                <div class="d-flex justify-content-between align-items-center">
                                                    <span>Solde après:</span>
                                                    <span class="badge bg-success" id="solde_apres"><?php echo $current_solde; ?></span>
                                                </div>
                                                <div class="progress">
                                                    <div class="progress-bar bg-success" role="progressbar" style="width: 100%" id="solde_apres_progress"></div>
                                                </div>
                                            </div>
                                        </div>
                                        
                                        <div class="details-toggle mt-2" data-bs-toggle="collapse" data-bs-target="#details_jours">
                                            <i class="fas fa-chevron-down me-1"></i> Afficher les détails
                                        </div>
                                        
                                        <div id="details_jours" class="collapse mt-3">
                                            <div class="row">
                                                <div class="col-md-4">
                                                    <p><i class="fas fa-calendar-week me-1"></i> Total: <span id="total_jours">0</span> jours</p>
                                                </div>
                                                <div class="col-md-4">
                                                    <p><i class="fas fa-umbrella-beach me-1"></i> Weekends: <span id="weekends">0</span> jours</p>
                                                </div>
                                                <div class="col-md-4">
                                                    <p><i class="fas fa-glass-cheers me-1"></i> Jours fériés: <span id="jours_feries">0</span> jours</p>
                                                </div>
                                            </div>
                                            
                                            <div id="liste_jours_feries" class="mt-3" style="display: none;">
                                                <p class="mb-2"><strong>Jours fériés pendant la période:</strong></p>
                                                <div id="feries_list" class="row"></div>
                                            </div>
                                        </div>
                                        
                                        <div id="alerte_solde" class="alert alert-danger mt-3" style="display: none;">
                                            <i class="fas fa-exclamation-triangle me-2"></i>
                                            <strong>Attention!</strong> Votre solde de congés est insuffisant. 
                                            Il vous manque <span id="jours_manquants">0</span> jours.
                                        </div>
                                    </div>
                                </div>

                                <div class="d-grid gap-2">
                                    <button type="submit" class="btn btn-primary btn-lg" id="btn_submit">
                                        <i class="fas fa-paper-plane me-2"></i>Soumettre la demande
                                    </button>
                                    <a href="dashbordEmployés.php" class="btn btn-secondary">
                                        <i class="fas fa-arrow-left me-2"></i>Retour au tableau de bord
                                    </a>
                                </div>
                            </form>
                        </div>
                    </div>
                    
                    <!-- Added footer with logo -->
                    <div class="text-center mb-4">
                        <small class="text-muted">© 2025 Système de Gestion des Congés. Tous droits réservés.</small>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Configuration des messages d'erreur
        const errorMessages = {
            date_past: "La date de début ne peut pas être dans le passé",
            date_invalid: "Format de date invalide",
            date_order: "La date de fin doit être postérieure à la date de début",
            date_max_duration: "La durée maximale de congé est de 30 jours",
            date_weekend: "La période sélectionnée ne contient que des weekends",
            date_holiday: "La période chevauche des jours fériés",
            date_overlap: "Vous avez déjà un congé approuvé sur cette période",
            solde_insufficient: "Solde de congés insuffisant",
            validation_required: "Tous les champs obligatoires doivent être remplis"
        };

        // Fonction pour afficher les alertes
        function showAlert(message, type = 'info') {
            const alertContainer = document.createElement('div');
            alertContainer.className = `alert alert-${type} alert-dismissible fade show`;
            alertContainer.innerHTML = `
                <i class="fas fa-${type === 'success' ? 'check-circle' : type === 'danger' ? 'exclamation-circle' : 'info-circle'} me-2"></i>
                ${message}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            `;
            document.querySelector('.card-body').insertBefore(alertContainer, document.querySelector('form'));

            // Supprimer l'alerte après 5 secondes
            setTimeout(() => {
                alertContainer.remove();
            }, 5000);
        }

        // Fonction pour valider les dates
        function validateDates(dateDebut, dateFin) {
            const errors = {};
            const today = new Date();
            today.setHours(0, 0, 0, 0);

            const debut = new Date(dateDebut);
            const fin = new Date(dateFin);

            if (debut < today) {
                errors.datedebut = errorMessages.date_past;
            }

            if (fin < debut) {
                errors.datefin = errorMessages.date_order;
            }

            const diffTime = Math.abs(fin - debut);
            const diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24)) + 1;

            if (diffDays > 30) {
                errors.datefin = errorMessages.date_max_duration;
            }

            return errors;
        }

        // Fonction pour valider le solde
        function validateSolde(joursDemandes, soldeActuel, typeConge) {
            const errors = {};
            
            if (typeConge === 'Congé annuel' && joursDemandes > soldeActuel) {
                errors.solde = `${errorMessages.solde_insufficient}. Vous avez ${soldeActuel} jours disponibles, mais vous demandez ${joursDemandes} jours.`;
            }

            return errors;
        }

        // Fonction pour gérer les erreurs de validation
        function handleValidationErrors(errors) {
            // Effacer les messages d'erreur précédents
            $('.is-invalid').removeClass('is-invalid');
            $('.invalid-feedback').remove();

            // Afficher les nouvelles erreurs
            Object.keys(errors).forEach(field => {
                const input = $(`#${field}`);
                input.addClass('is-invalid');
                input.after(`<div class="invalid-feedback">${errors[field]}</div>`);
            });

            // Afficher un message d'erreur général
            showAlert('Veuillez corriger les erreurs dans le formulaire', 'danger');
        }

        $(document).ready(function() {
            // Toggle sidebar on mobile
            $('.menu-toggle').click(function() {
                $('.sidebar').toggleClass('active');
            });

            // Close sidebar when clicking outside on mobile
            $(document).click(function(e) {
                if ($(window).width() <= 768) {
                    if (!$(e.target).closest('.sidebar, .menu-toggle').length) {
                        $('.sidebar').removeClass('active');
                    }
                }
            });

            // Définir la date minimum à aujourd'hui pour les champs date
            const today = new Date().toISOString().split('T')[0];
            $('#datedebut, #datefin').attr('min', today);
            
            // Bouton "Aujourd'hui"
            $('#btn_aujourdhui').click(function() {
                $('#datedebut').val(today);
                updateDateFin();
                calculerJours();
            });
            
            // Bouton "Même jour"
            $('#btn_meme_jour').click(function() {
                const dateDebut = $('#datedebut').val();
                if (dateDebut) {
                    $('#datefin').val(dateDebut);
                    calculerJours();
                } else {
                    showAlert('Veuillez d\'abord sélectionner une date de début', 'warning');
                }
            });

            // Mise à jour des dates
            $('#datedebut').change(function() {
                updateDateFin();
                calculerJours();
            });

            $('#datefin').change(function() {
                calculerJours();
            });

            $('#type_conge').change(function() {
                calculerJours();
                
                // Afficher des champs supplémentaires selon le type de congé
                const typeConge = $(this).val();
                if (typeConge === 'Congé maladie') {
                    showAlert('N\'oubliez pas de fournir un certificat médical', 'info');
                } else if (typeConge === 'Congé exceptionnel') {
                    showAlert('Veuillez préciser la raison de votre congé exceptionnel', 'info');
                }
            });
            
            // Validation du formulaire avant soumission
            $('#congeForm').submit(function(e) {
                e.preventDefault();
                
                const dateDebut = $('#datedebut').val();
                const dateFin = $('#datefin').val();
                const typeConge = $('#type_conge').val();
                const soldeActuel = parseInt($('#solde_actuel').text());
                const joursDemandes = parseInt($('#jours_demandes').text());

                // Valider les dates
                const dateErrors = validateDates(dateDebut, dateFin);
                if (Object.keys(dateErrors).length > 0) {
                    handleValidationErrors(dateErrors);
                    return;
                }

                // Valider le solde
                const soldeErrors = validateSolde(joursDemandes, soldeActuel, typeConge);
                if (Object.keys(soldeErrors).length > 0) {
                    handleValidationErrors(soldeErrors);
                    return;
                }

                // Si tout est valide, soumettre le formulaire
                this.submit();
            });
            
            // Fonction pour mettre à jour la date de fin
            function updateDateFin() {
                const dateDebut = $('#datedebut').val();
                if (dateDebut) {
                    $('#datefin').attr('min', dateDebut);
                    
                    // Si la date de fin est antérieure à la date de début, on la met à jour
                    const dateFin = $('#datefin').val();
                    if (dateFin && dateFin < dateDebut) {
                        $('#datefin').val(dateDebut);
                    }
                }
            }
            
            // Fonction pour calculer les jours
            function calculerJours() {
                const dateDebut = $('#datedebut').val();
                const dateFin = $('#datefin').val();
                const typeConge = $('#type_conge').val();
                
                if (!dateDebut || !dateFin || new Date(dateDebut) > new Date(dateFin)) {
                    return;
                }
                
                // Appel AJAX pour calculer les jours
                fetch('calcul_jour_ouvre.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: `action=calculer&date_debut=${dateDebut}&date_fin=${dateFin}`
                })
                .then(response => response.json())
                .then(data => {
                    if (data.error) {
                        showAlert(data.error, 'danger');
                        return;
                    }
                
                // Mise à jour de l'interface
                    $('#jours_demandes').text(data.jours_ouvres);
                    $('#total_jours').text(data.total);
                    $('#weekends').text(data.weekends);
                    $('#jours_feries').text(data.jours_feries);
                
                // Afficher les détails
                $('#details_jours').css('display', 'block');
                
                // Afficher la liste des jours fériés
                    const feriesList = $('#feries_list');
                feriesList.empty();
                
                    if (data.liste_jours_feries && data.liste_jours_feries.length > 0) {
                    $('#liste_jours_feries').show();
                        data.liste_jours_feries.forEach(function(ferie) {
                        feriesList.append(`
                            <div class="col-md-6 mb-2">
                                <div class="holiday-item">
                                    <i class="fas fa-calendar-day me-1"></i>
                                    ${ferie.nom} (${ferie.date})
                                </div>
                            </div>
                        `);
                    });
                } else {
                    $('#liste_jours_feries').hide();
                }
                
                // Mettre à jour le solde après
                    const soldeActuel = parseInt($('#solde_actuel').text());
                    const soldeApres = soldeActuel - data.jours_ouvres;
                
                $('#solde_apres').text(soldeApres);
                
                // Afficher l'alerte si le solde est insuffisant
                    if (typeConge === 'Congé annuel' && data.jours_ouvres > soldeActuel) {
                    $('#alerte_solde').show();
                        $('#jours_manquants').text(data.jours_ouvres - soldeActuel);
                } else {
                    $('#alerte_solde').hide();
                }
                
                // Mettre à jour les barres de progression
                    const soldeProgress = (soldeActuel / 30) * 100;
                    const joursProgress = (data.jours_ouvres / 30) * 100;
                    const soldeApresProgress = (soldeApres / 30) * 100;
                
                $('#solde_progress').css('width', soldeProgress + '%');
                $('#jours_progress').css('width', joursProgress + '%');
                $('#solde_apres_progress').css('width', soldeApresProgress + '%');
                })
                .catch(error => {
                    console.error('Erreur:', error);
                    showAlert('Une erreur est survenue lors du calcul des jours', 'danger');
                });
            }
        });
    </script>
</body>
</html>
