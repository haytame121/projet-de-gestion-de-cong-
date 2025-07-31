<?php
session_start();
require_once 'configue.php';

// Vérifier si l'utilisateur est connecté
if (!isset($_SESSION['users'])) {
    header('Location: login.php');
    exit();
}

$user = $_SESSION['users'];
$error = '';
$success = '';

// Traitement de la mise à jour du profil
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $nom = trim($_POST['nom']);
        $prenom = trim($_POST['prenom']);
        $email = trim($_POST['email']);
        $ancien_mdp = $_POST['ancien_mdp'];
        $nouveau_mdp = $_POST['nouveau_mdp'];
        $confirmer_mdp = $_POST['confirmer_mdp'];

        // Vérifier si l'ancien mot de passe est correct
        if (!empty($ancien_mdp)) {
            try {
                // Récupérer le mot de passe haché
                    $stmt = $pdo->prepare("SELECT password FROM users WHERE matricule = ?");
                    $stmt->execute([$user['matricule']]);
                    $current_password = $stmt->fetchColumn();

                if (!$current_password) {
                    throw new Exception("Erreur lors de la récupération du mot de passe");
                }

                // Vérifier si l'ancien mot de passe correspond avec password_verify
                if ($ancien_mdp !== $current_password) {
                    throw new Exception("L'ancien mot de passe est incorrect");
                }

                // Vérifier si les nouveaux mots de passe correspondent
                if ($nouveau_mdp !== $confirmer_mdp) {
                    throw new Exception("Les nouveaux mots de passe ne correspondent pas");
                }

                

                // Mettre à jour le mot de passe
                $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE matricule = ? ");
                $stmt->execute([$nouveau_mdp, $user['matricule']]);
            } catch (PDOException $e) {
                throw new Exception("Erreur lors de la mise à jour du mot de passe");
            }
        }

        // Mettre à jour les informations du profil
        $stmt = $pdo->prepare("
            UPDATE users 
            SET nom = ?, prenom = ?, email = ?
            WHERE matricule = ?
        ");
        $stmt->execute([$nom, $prenom, $email, $user['matricule']]);

        // Mettre à jour la session
        $_SESSION['users']['nom'] = $nom;
        $_SESSION['users']['prenom'] = $prenom;
        $_SESSION['users']['email'] = $email;

        $success = "Profil mis à jour avec succès";
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mon Profil - Gestion Congés</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary-color: #1a4c8b;
            --secondary-color: #0f3b6f;
            --accent-color: #4CAF50;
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

        .profile-header {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
            padding: 2rem;
            border-radius: 15px;
            margin-bottom: 2rem;
            box-shadow: var(--card-shadow);
        }

        .profile-card {
            background: white;
            border-radius: 12px;
            padding: 2rem;
            box-shadow: var(--card-shadow);
            margin-bottom: 2rem;
        }

        .profile-photo {
            width: 150px;
            height: 150px;
            border-radius: 50%;
            object-fit: cover;
            border: 4px solid white;
            box-shadow: var(--card-shadow);
        }

        .profile-info {
            margin-top: 1.5rem;
        }

        .profile-info h3 {
            color: var(--primary-color);
            margin-bottom: 1rem;
        }

        .info-item {
            display: flex;
            align-items: center;
            margin-bottom: 1rem;
            padding: 0.5rem;
            border-radius: 8px;
            transition: background-color 0.3s ease;
        }

        .info-item:hover {
            background-color: var(--light-bg);
        }

        .info-item i {
            width: 30px;
            color: var(--primary-color);
        }
        
        .form-control {
            border-radius: 8px;
            padding: 0.75rem;
            border: 1px solid #e0e0e0;
        }
        
        .form-control:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 0.2rem rgba(26, 76, 139, 0.25);
        }
        
        .btn-primary {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            border: none;
            padding: 0.75rem 1.5rem;
            border-radius: 8px;
            font-weight: 500;
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(26, 76, 139, 0.2);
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
        <div class="profile-header">
            <div class="row align-items-center">
                <div class="col-md-6">
                    <h1 class="mb-0">Mon Profil</h1>
                    <p class="mb-0">Gérez vos informations personnelles</p>
                </div>
            </div>
        </div>

                <?php if ($error): ?>
            <div class="alert alert-danger"><?= $error ?></div>
                <?php endif; ?>

                <?php if ($success): ?>
            <div class="alert alert-success"><?= $success ?></div>
        <?php endif; ?>

        <div class="row">
            <div class="col-md-4">
                <div class="profile-card text-center">
                    <?php if (!empty($user['photo'])): ?>
                        <img src="<?= htmlspecialchars($user['photo']) ?>" alt="Photo de profil" class="profile-photo">
                    <?php else: ?>
                        <div class="profile-photo d-flex align-items-center justify-content-center bg-light">
                            <i class="fas fa-user fa-3x text-muted"></i>
                    </div>
                <?php endif; ?>
                    <div class="profile-info">
                        <h3><?= htmlspecialchars($user['prenom'] . ' ' . $user['nom']) ?></h3>
                        <p class="text-muted"><?= htmlspecialchars($user['poste']) ?></p>
                        <div class="mt-4">
                            <div class="info-item">
                                <i class="fas fa-id-card"></i>
                                <span>Matricule: <?= htmlspecialchars($user['matricule']) ?></span>
                            </div>
                            <div class="info-item">
                                <i class="fas fa-envelope"></i>
                                <span><?= htmlspecialchars($user['email']) ?></span>
                            </div>
                            
                        </div>
                    </div>
                </div>
                    </div>

            <div class="col-md-8">
                <div class="profile-card">
                    <h3 class="mb-4">Modifier mes informations</h3>
                    <form method="POST" action="">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Nom</label>
                                <input type="text" class="form-control" name="nom" value="<?= htmlspecialchars($user['nom']) ?>" required>
                                    </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Prénom</label>
                                <input type="text" class="form-control" name="prenom" value="<?= htmlspecialchars($user['prenom']) ?>" required>
                                    </div>
                                    </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Email</label>
                                <input type="email" class="form-control" name="email" value="<?= htmlspecialchars($user['email']) ?>" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                
                                    </div>

                        <hr class="my-4">

                        <h4 class="mb-4">Changer le mot de passe</h4>
                        <div class="row">
                            <div class="col-md-12 mb-3">
                                <label class="form-label">Ancien mot de passe</label>
                                <input type="password" class="form-control" name="ancien_mdp">
                                    </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Nouveau mot de passe</label>
                                <input type="password" class="form-control" name="nouveau_mdp">
                                    </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Confirmer le mot de passe</label>
                                <input type="password" class="form-control" name="confirmer_mdp">
                            </div>
                        </div>

                        <div class="mt-4">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save me-2"></i>Enregistrer les modifications
                            </button>
                    </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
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
    </script>
</body>
</html> 