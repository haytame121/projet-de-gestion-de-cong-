<?php
session_start();
require 'configue.php';

// Vérification de la session (seuls les RH peuvent accéder à cette page)
if (!isset($_SESSION['users']) || $_SESSION['users']['type_user'] != 'RH') {
    header('Location: login.php');
    exit;
}

$user = $_SESSION['users'];
$error = '';
$success = '';

// Traitement de l'ajout d'un jour férié
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    try {
        if ($_POST['action'] === 'ajouter') {
            $nom_jour_ferie = $_POST['nom_jour_ferie'];
            $jour = $_POST['jour'];
            $mois = $_POST['mois'];
            $annee = isset($_POST['annee']) && !empty($_POST['annee']) ? $_POST['annee'] : null;
            $type_jour_ferie = $_POST['type_jour_ferie'];
            $est_recurrent = isset($_POST['est_recurrent']) ? 1 : 0;
            
            // Validation
            if (!$nom_jour_ferie || !$jour || !$mois) {
                throw new Exception("Tous les champs obligatoires doivent être remplis");
            }
            
            if ($est_recurrent) {
                // Vérifier si ce jour férié récurrent existe déjà
                $stmt = $pdo->prepare("
                    SELECT * FROM system_jour_ferie 
                    WHERE jour = ? AND mois = ? AND est_recurrent = 1
                ");
                $stmt->execute([$jour, $mois]);
                if ($stmt->fetch()) {
                    throw new Exception("Ce jour férié récurrent existe déjà");
                }
            } else {
                if (!$annee) {
                    throw new Exception("L'année est requise pour les jours fériés non récurrents");
                }
                
                // Vérifier si ce jour férié spécifique existe déjà
                $stmt = $pdo->prepare("
                    SELECT * FROM system_jour_ferie 
                    WHERE jour = ? AND mois = ? AND annee = ?
                ");
                $stmt->execute([$jour, $mois, $annee]);
                if ($stmt->fetch()) {
                    throw new Exception("Ce jour férié existe déjà pour cette date");
                }
            }
            
            // Insertion du jour férié
            $stmt = $pdo->prepare("
                INSERT INTO system_jour_ferie (nom_jour_ferie, jour, mois, annee, type_jour_ferie, est_recurrent)
                VALUES (?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([$nom_jour_ferie, $jour, $mois, $annee, $type_jour_ferie, $est_recurrent]);
            
            $success = "Le jour férié a été ajouté avec succès";
        }
        else if ($_POST['action'] === 'modifier' && isset($_POST['id'])) {
            $id = $_POST['id'];
            $nom_jour_ferie = $_POST['nom_jour_ferie'];
            $jour = $_POST['jour'];
            $mois = $_POST['mois'];
            $annee = isset($_POST['annee']) && !empty($_POST['annee']) ? $_POST['annee'] : null;
            $type_jour_ferie = $_POST['type_jour_ferie'];
            $est_recurrent = isset($_POST['est_recurrent']) ? 1 : 0;
            
            // Validation
            if (!$nom_jour_ferie || !$jour || !$mois) {
                throw new Exception("Tous les champs obligatoires doivent être remplis");
            }
            
            if ($est_recurrent) {
                // Vérifier si ce jour férié récurrent existe déjà (sauf pour l'ID actuel)
                $stmt = $pdo->prepare("
                    SELECT * FROM system_jour_ferie 
                    WHERE jour = ? AND mois = ? AND est_recurrent = 1 AND id != ?
                ");
                $stmt->execute([$jour, $mois, $id]);
                if ($stmt->fetch()) {
                    throw new Exception("Ce jour férié récurrent existe déjà");
                }
            } else {
                if (!$annee) {
                    throw new Exception("L'année est requise pour les jours fériés non récurrents");
                }
                
                // Vérifier si ce jour férié spécifique existe déjà (sauf pour l'ID actuel)
                $stmt = $pdo->prepare("
                    SELECT * FROM system_jour_ferie 
                    WHERE jour = ? AND mois = ? AND annee = ? AND id != ?
                ");
                $stmt->execute([$jour, $mois, $annee, $id]);
                if ($stmt->fetch()) {
                    throw new Exception("Ce jour férié existe déjà pour cette date");
                }
            }
            
            // Mise à jour du jour férié
            $stmt = $pdo->prepare("
                UPDATE system_jour_ferie 
                SET nom_jour_ferie = ?, jour = ?, mois = ?, annee = ?, 
                    type_jour_ferie = ?, est_recurrent = ?
                WHERE id = ?
            ");
            $stmt->execute([$nom_jour_ferie, $jour, $mois, $annee, $type_jour_ferie, $est_recurrent, $id]);
            
            $success = "Le jour férié a été modifié avec succès";
        }
        else if ($_POST['action'] === 'supprimer' && isset($_POST['id'])) {
            $id = $_POST['id'];
            
            $stmt = $pdo->prepare("DELETE FROM system_jour_ferie WHERE id = ?");
            $stmt->execute([$id]);
            
            $success = "Le jour férié a été supprimé avec succès";
        }
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

// Récupération de tous les jours fériés
$stmt = $pdo->prepare("
    SELECT * FROM system_jour_ferie 
    ORDER BY mois, jour, est_recurrent DESC, annee
");
$stmt->execute();
$jours_feries = $stmt->fetchAll();

// Calcul du nombre total de jours fériés
$total_jours_feries = count($jours_feries);
$jours_recurrents = 0;
$jours_specifiques = 0;

foreach ($jours_feries as $jour) {
    if ($jour['est_recurrent']) {
        $jours_recurrents++;
    } else {
        $jours_specifiques++;
    }
}

// Liste des mois pour le formulaire
$mois_liste = [
    1 => 'Janvier',
    2 => 'Février',
    3 => 'Mars',
    4 => 'Avril',
    5 => 'Mai',
    6 => 'Juin',
    7 => 'Juillet',
    8 => 'Août',
    9 => 'Septembre',
    10 => 'Octobre',
    11 => 'Novembre',
    12 => 'Décembre'
];
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des Jours Fériés</title>
    <link rel="icon" type="image/png" href="images/LOGO1.png">
    <link rel="apple-touch-icon" href="images/LOGO1.png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary-color: #3f51b5;
            --secondary-color: #ff9800;
            --light-gray: #f5f7fa;
            --dark-color: #2c3e50;
            --success-color: #4caf50;
            --danger-color: #f44336;
            --border-radius: 8px;
            --box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }
        
        body {
            font-family: 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, 'Open Sans', sans-serif;
            background-color: var(--light-gray);
            color: #333;
            line-height: 1.6;
        }
        
        .navbar {
            background-color: var(--primary-color) !important;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
            padding: 0.7rem 1rem;
        }
        
        .navbar-brand {
            font-weight: 600;
            font-size: 1.2rem;
        }
        
        .card {
            border: none;
            border-radius: var(--border-radius);
            box-shadow: var(--box-shadow);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            margin-bottom: 1.5rem;
        }
        
        .card:hover {
            transform: translateY(-5px);
            box-shadow: 0 6px 12px rgba(0, 0, 0, 0.15);
        }
        
        .card-header {
            background-color: #fff;
            border-bottom: 1px solid rgba(0, 0, 0, 0.05);
            font-weight: 600;
            padding: 1rem 1.5rem;
        }
        
        .card-header h4 {
            margin: 0;
            font-size: 1.2rem;
            color: var(--primary-color);
        }
        
        .card-body {
            padding: 1.5rem;
        }
        
        .btn-primary {
            background-color: var(--primary-color);
            border-color: var(--primary-color);
        }
        
        .btn-primary:hover {
            background-color: #303f9f;
            border-color: #303f9f;
        }
        
        .btn-outline-light:hover {
            color: var(--primary-color);
        }
        
        .alert {
            border-radius: var(--border-radius);
            margin-bottom: 1rem;
        }
        
        .form-control, .form-select {
            border-radius: var(--border-radius);
            padding: 0.75rem 1rem;
            border: 1px solid #ced4da;
            transition: border-color 0.15s ease-in-out, box-shadow 0.15s ease-in-out;
        }
        
        .form-control:focus, .form-select:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 0.25rem rgba(63, 81, 181, 0.25);
        }
        
        .form-label {
            font-weight: 500;
            margin-bottom: 0.5rem;
            color: var(--dark-color);
        }
        
        .table {
            box-shadow: var(--box-shadow);
            border-radius: var(--border-radius);
            overflow: hidden;
        }
        
        .table thead th {
            background-color: var(--primary-color);
            color: #fff;
            font-weight: 500;
            border: none;
        }
        
        .badge {
            padding: 0.5em 0.75em;
            font-weight: 500;
        }
        
        .badge.bg-success {
            background-color: var(--success-color) !important;
        }
        
        .btn-danger {
            background-color: var(--danger-color);
            border-color: var(--danger-color);
        }
        
        .btn-danger:hover {
            background-color: #d32f2f;
            border-color: #d32f2f;
        }
        
        .form-check-input:checked {
            background-color: var(--primary-color);
            border-color: var(--primary-color);
        }
        
        .required-field::after {
            content: " *";
            color: var(--danger-color);
        }
        
        .toast-container {
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 1050;
        }
        
        .page-title {
            color: var(--dark-color);
            margin-bottom: 1.5rem;
            font-weight: 600;
        }
        
        .icon-btn {
            padding: 0.25rem 0.5rem;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }
        
        .icon-btn i {
            margin-right: 0.25rem;
        }
        
        .action-btn {
            width: 2.5rem;
            height: 2.5rem;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            padding: 0;
        }
        
        .main-container {
            margin-left: 300px; /* Ajustement de la marge à gauche pour le menu */
            padding: 20px;
            transition: margin-left 0.3s ease;
        }
        
        @media (max-width: 768px) {
            .main-container {
                margin-left: 0;
            }
        }
    </style>
</head>
<body class="bg-light">
    <?php include 'menu.php'; ?>
    <div class="main-container">
        <div class="container-fluid">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h1 class="page-title mb-0">
                    <i class="fas fa-calendar-check me-2"></i>
                    Gestion des Jours Fériés
                </h1>
            </div>
            
            <?php if ($error): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="fas fa-exclamation-circle me-2"></i>
                    <?php echo htmlspecialchars($error); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="fas fa-check-circle me-2"></i>
                    <?php echo htmlspecialchars($success); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>

            <div class="row g-4">
                <div class="col-lg-5">
                    <div class="card">
                        <div class="card-header">
                            <h4><i class="fas fa-plus-circle me-2"></i>Ajouter un jour férié</h4>
                        </div>
                        <div class="card-body">
                            <form method="POST" id="addHolidayForm">
                                <input type="hidden" name="action" value="ajouter">
                                
                                <div class="mb-3">
                                    <label for="nom_jour_ferie" class="form-label required-field">Nom du jour férié</label>
                                    <input type="text" class="form-control" id="nom_jour_ferie" name="nom_jour_ferie" required>
                                </div>
                                
                                <div class="row mb-3">
                                    <div class="col-md-6">
                                        <label for="jour" class="form-label required-field">Jour</label>
                                        <input type="number" class="form-control" id="jour" name="jour" min="1" max="31" required>
                                    </div>
                                    <div class="col-md-6">
                                        <label for="mois" class="form-label required-field">Mois</label>
                                        <select class="form-select" id="mois" name="mois" required>
                                            <option value="">Sélectionnez</option>
                                            <?php foreach ($mois_liste as $num => $nom): ?>
                                                <option value="<?php echo $num; ?>"><?php echo htmlspecialchars($nom); ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="annee" class="form-label" id="annee_label">Année</label>
                                    <input type="number" class="form-control" id="annee" name="annee" min="2000" max="2100">
                                    <div class="form-text text-muted">Laisser vide si le jour férié est récurrent</div>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="type_jour_ferie" class="form-label required-field">Type de jour férié</label>
                                    <select class="form-select" id="type_jour_ferie" name="type_jour_ferie" required>
                                        <option value="Férié">Férié</option>
                                        <option value="Férié national">Férié national</option>
                                        <option value="Férié religieux">Férié religieux</option>
                                        <option value="Férié local">Férié local</option>
                                        <option value="RTT obligatoire">RTT obligatoire</option>
                                    </select>
                                </div>
                                
                                <div class="mb-4 form-check">
                                    <input type="checkbox" class="form-check-input" id="est_recurrent" name="est_recurrent">
                                    <label class="form-check-label" for="est_recurrent">
                                        <i class="fas fa-sync-alt me-1"></i>
                                        Jour férié récurrent (chaque année)
                                    </label>
                                </div>
                                
                                <button type="submit" class="btn btn-primary btn-lg w-100">
                                    <i class="fas fa-plus-circle me-2"></i>
                                    Ajouter le jour férié
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
                
                <div class="col-lg-7">
                    <div class="card">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <h4><i class="fas fa-list me-2"></i>Liste des jours fériés</h4>
                            <span class="badge bg-primary"><?php echo $total_jours_feries; ?> jours</span>
                        </div>
                        <div class="card-body">
                            <?php if (empty($jours_feries)): ?>
                                <div class="alert alert-info">
                                    <i class="fas fa-info-circle me-2"></i>
                                    Aucun jour férié n'a été défini.
                                </div>
                            <?php else: ?>
                                <div class="table-responsive">
                                    <table class="table table-hover">
                                        <thead>
                                            <tr>
                                                <th><i class="fas fa-calendar me-1"></i> Date</th>
                                                <th><i class="fas fa-tag me-1"></i> Nom</th>
                                                <th><i class="fas fa-info-circle me-1"></i> Type</th>
                                                <th><i class="fas fa-sync-alt me-1"></i> Récurrence</th>
                                                <th class="text-center"><i class="fas fa-cog me-1"></i> Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($jours_feries as $jour_ferie): ?>
                                                <tr>
                                                    <td>
                                                        <span class="fw-medium">
                                                            <?php 
                                                                echo htmlspecialchars($jour_ferie['jour'] . ' ' . 
                                                                    $mois_liste[$jour_ferie['mois']]);
                                                                if (!$jour_ferie['est_recurrent'] && isset($jour_ferie['annee']) && $jour_ferie['annee']) {
                                                                    echo ' ' . htmlspecialchars($jour_ferie['annee']);
                                                                }
                                                            ?>
                                                        </span>
                                                    </td>
                                                    <td><?php echo htmlspecialchars($jour_ferie['nom_jour_ferie']); ?></td>
                                                    <td>
                                                        <?php 
                                                            $type_classes = [
                                                                'Férié' => 'bg-primary',
                                                                'Férié national' => 'bg-info',
                                                                'Férié religieux' => 'bg-warning',
                                                                'Férié local' => 'bg-secondary',
                                                                'RTT obligatoire' => 'bg-danger'
                                                            ];
                                                            $badge_class = isset($type_classes[$jour_ferie['type_jour_ferie']]) ? 
                                                                $type_classes[$jour_ferie['type_jour_ferie']] : 'bg-primary';
                                                        ?>
                                                        <span class="badge <?php echo $badge_class; ?>">
                                                            <?php echo htmlspecialchars($jour_ferie['type_jour_ferie']); ?>
                                                        </span>
                                                    </td>
                                                    <td>
                                                        <?php if ($jour_ferie['est_recurrent']): ?>
                                                            <span class="badge bg-success">
                                                                <i class="fas fa-check-circle me-1"></i> Récurrent
                                                            </span>
                                                        <?php else: ?>
                                                            <span class="badge bg-secondary">
                                                                <i class="fas fa-calendar-day me-1"></i> Spécifique
                                                            </span>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td class="text-center">
                                                        <button type="button" class="btn btn-primary btn-sm me-2" 
                                                                data-bs-toggle="modal" 
                                                                data-bs-target="#modifierModal<?= $jour_ferie['id'] ?>">
                                                            <i class="fas fa-edit"></i>
                                                        </button>
                                                        <form method="POST" style="display: inline;">
                                                            <input type="hidden" name="action" value="supprimer">
                                                            <input type="hidden" name="id" value="<?= $jour_ferie['id'] ?>">
                                                            <button type="submit" class="btn btn-danger btn-sm" 
                                                                    onclick="return confirm('Êtes-vous sûr de vouloir supprimer ce jour férié?')">
                                                                <i class="fas fa-trash-alt"></i>
                                                            </button>
                                                        </form>
                                                    </td>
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

            <div class="alert alert-info mt-3">
                <div class="row">
                    <div class="col-md-4">
                        <i class="fas fa-calendar-check me-2"></i>
                        Total des jours fériés: <strong><?php echo $total_jours_feries; ?></strong>
                    </div>
                    <div class="col-md-4">
                        <i class="fas fa-sync-alt me-2"></i>
                        Jours fériés récurrents: <strong><?php echo $jours_recurrents; ?></strong>
                    </div>
                    <div class="col-md-4">
                        <i class="fas fa-calendar-day me-2"></i>
                        Jours fériés spécifiques: <strong><?php echo $jours_specifiques; ?></strong>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?php foreach ($jours_feries as $jour_ferie): ?>
        <div class="modal fade" id="modifierModal<?= $jour_ferie['id'] ?>" tabindex="-1">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">Modifier le jour férié</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <form method="POST">
                        <div class="modal-body">
                            <input type="hidden" name="action" value="modifier">
                            <input type="hidden" name="id" value="<?= $jour_ferie['id'] ?>">
                            
                            <div class="mb-3">
                                <label class="form-label required-field">Nom du jour férié</label>
                                <input type="text" class="form-control" name="nom_jour_ferie" 
                                       value="<?= htmlspecialchars($jour_ferie['nom_jour_ferie']) ?>" required>
                            </div>
                            
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label class="form-label required-field">Jour</label>
                                    <input type="number" class="form-control" name="jour" 
                                           value="<?= $jour_ferie['jour'] ?>" min="1" max="31" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label required-field">Mois</label>
                                    <select class="form-select" name="mois" required>
                                        <?php foreach ($mois_liste as $num => $nom): ?>
                                            <option value="<?= $num ?>" <?= $num == $jour_ferie['mois'] ? 'selected' : '' ?>>
                                                <?= htmlspecialchars($nom) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label" id="annee_label<?= $jour_ferie['id'] ?>">Année</label>
                                <input type="number" class="form-control" name="annee" 
                                       value="<?= $jour_ferie['annee'] ?>" min="2000" max="2100">
                                <div class="form-text text-muted">Laisser vide si le jour férié est récurrent</div>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label required-field">Type de jour férié</label>
                                <select class="form-select" name="type_jour_ferie" required>
                                    <option value="Férié" <?= $jour_ferie['type_jour_ferie'] == 'Férié' ? 'selected' : '' ?>>Férié</option>
                                    <option value="Férié national" <?= $jour_ferie['type_jour_ferie'] == 'Férié national' ? 'selected' : '' ?>>Férié national</option>
                                    <option value="Férié religieux" <?= $jour_ferie['type_jour_ferie'] == 'Férié religieux' ? 'selected' : '' ?>>Férié religieux</option>
                                    <option value="Férié local" <?= $jour_ferie['type_jour_ferie'] == 'Férié local' ? 'selected' : '' ?>>Férié local</option>
                                    <option value="RTT obligatoire" <?= $jour_ferie['type_jour_ferie'] == 'RTT obligatoire' ? 'selected' : '' ?>>RTT obligatoire</option>
                                </select>
                            </div>
                            
                            <div class="mb-3 form-check">
                                <input type="checkbox" class="form-check-input" id="est_recurrent<?= $jour_ferie['id'] ?>" 
                                       name="est_recurrent" <?= $jour_ferie['est_recurrent'] ? 'checked' : '' ?>>
                                <label class="form-check-label" for="est_recurrent<?= $jour_ferie['id'] ?>">
                                    <i class="fas fa-sync-alt me-1"></i>
                                    Jour férié récurrent (chaque année)
                                </label>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                            <button type="submit" class="btn btn-primary">Enregistrer</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    <?php endforeach; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Fonction pour gérer la visibilité du champ année
            function updateAnneeField(checkboxId, anneeLabelId) {
                const estRecurrent = document.getElementById(checkboxId).checked;
                const anneeField = document.querySelector(`#${anneeLabelId}`).nextElementSibling;
                const anneeLabel = document.getElementById(anneeLabelId);
                
                if (estRecurrent) {
                    anneeField.value = '';
                    anneeField.disabled = true;
                    anneeField.classList.add('bg-light');
                    anneeField.removeAttribute('required');
                    anneeLabel.classList.remove('required-field');
                } else {
                    anneeField.disabled = false;
                    anneeField.classList.remove('bg-light');
                    anneeField.setAttribute('required', 'required');
                    anneeLabel.classList.add('required-field');
                }
            }
            
            // Appliquer au chargement de la page pour le formulaire d'ajout
            updateAnneeField('est_recurrent', 'annee_label');
            
            // Appliquer pour chaque modal de modification
            <?php foreach ($jours_feries as $jour_ferie): ?>
            updateAnneeField('est_recurrent<?= $jour_ferie['id'] ?>', 'annee_label<?= $jour_ferie['id'] ?>');
            document.getElementById('est_recurrent<?= $jour_ferie['id'] ?>').addEventListener('change', function() {
                updateAnneeField('est_recurrent<?= $jour_ferie['id'] ?>', 'annee_label<?= $jour_ferie['id'] ?>');
            });
            <?php endforeach; ?>
            
            // Appliquer lorsque la case à cocher change pour le formulaire d'ajout
            document.getElementById('est_recurrent').addEventListener('change', function() {
                updateAnneeField('est_recurrent', 'annee_label');
            });
            
            // Auto-dismiss alerts after 5 seconds
            setTimeout(function() {
                const alerts = document.querySelectorAll('.alert');
                alerts.forEach(function(alert) {
                    const bsAlert = new bootstrap.Alert(alert);
                    bsAlert.close();
                });
            }, 5000);
        });
    </script>
</body>
</html>
