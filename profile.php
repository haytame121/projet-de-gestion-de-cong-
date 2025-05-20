<?php
session_start();
require 'configue.php';

// En-têtes de sécurité
header("X-Frame-Options: DENY");
header("X-XSS-Protection: 1; mode=block");
header("X-Content-Type-Options: nosniff");
header("Content-Security-Policy: default-src 'self' https:; script-src 'self' 'unsafe-inline' https:; style-src 'self' 'unsafe-inline' https:; img-src 'self' data: https:;");

// Vérification de la session
if (!isset($_SESSION['users'])) {
    header('Location: login.php');
    exit;
}

$user = $_SESSION['users'];
$is_rh = isset($user['type_user']) && $user['type_user'] === 'RH';
$error = '';
$success = '';

// Si c'est un RH et qu'un matricule est spécifié, on récupère les infos de l'employé
$target_matricule = $user['matricule'];
if ($is_rh && isset($_GET['matricule'])) {
    $target_matricule = cleanInput($_GET['matricule']);
    // Vérifier que l'utilisateur existe
    $stmt = $pdo->prepare("SELECT * FROM users WHERE matricule = ?");
    $stmt->execute([$target_matricule]);
    $user_info = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$user_info) {
        header('Location: dashbordEmployés.php');
        exit;
    }
} else {
    // Récupération des informations de l'utilisateur connecté
    $stmt = $pdo->prepare("SELECT * FROM users WHERE matricule = ?");
    $stmt->execute([$user['matricule']]);
    $user_info = $stmt->fetch(PDO::FETCH_ASSOC);
}

// Fonction pour nettoyer les entrées
function cleanInput($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
    return $data;
}

// Fonction pour valider le mot de passe
function validatePassword($password) {
    return strlen($password) >= 8 &&
           preg_match('/[A-Z]/', $password) &&
           preg_match('/[a-z]/', $password) &&
           preg_match('/[0-9]/', $password) &&
           preg_match('/[^A-Za-z0-9]/', $password);
}

// Traitement du formulaire de mise à jour
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
            throw new Exception("Erreur de sécurité : Token CSRF invalide");
        }

        $pdo->beginTransaction();

        try {
            // Mise à jour du mot de passe
            if (isset($_POST['update_password'])) {
                $nouveau_mot_de_passe = $_POST['nouveau_mot_de_passe'] ?? '';
                $confirmer_mot_de_passe = $_POST['confirmer_mot_de_passe'] ?? '';

                if (!$is_rh) {
                    $ancien_mot_de_passe = $_POST['ancien_mot_de_passe'] ?? '';
                    
                    if (empty($ancien_mot_de_passe)) {
                        throw new Exception("L'ancien mot de passe est requis");
                    }

                    $stmt = $pdo->prepare("SELECT password FROM users WHERE matricule = ?");
                    $stmt->execute([$user['matricule']]);
                    $current_password = $stmt->fetchColumn();

                    if (!password_verify($ancien_mot_de_passe, $current_password)) {
                        throw new Exception("L'ancien mot de passe est incorrect");
                    }
                }

                if (empty($nouveau_mot_de_passe)) {
                    throw new Exception("Le nouveau mot de passe est requis");
                }

                if (!validatePassword($nouveau_mot_de_passe)) {
                    throw new Exception("Le mot de passe doit contenir au moins 8 caractères, une majuscule, une minuscule, un chiffre et un caractère spécial");
                }

                if ($nouveau_mot_de_passe !== $confirmer_mot_de_passe) {
                    throw new Exception("Les mots de passe ne correspondent pas");
                }

                $hashed_password = password_hash($nouveau_mot_de_passe, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE matricule = ?");
                $stmt->execute([$hashed_password, $target_matricule]);

               
                $success = $is_rh ? "Le mot de passe a été mis à jour avec succès" : "Votre mot de passe a été mis à jour avec succès";
            }
             $pdo->commit();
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
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Changer le mot de passe - Système de Gestion des Congés</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary-color: #0a2351;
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
        
        .form-control {
            border-radius: 8px;
            border: 2px solid #e9ecef;
            padding: 0.8rem 1rem;
            transition: all 0.3s ease;
        }
        
        .form-control:focus {
            border-color: var(--accent-color);
            box-shadow: 0 0 0 0.2rem rgba(46, 94, 170, 0.25);
        }
        
        .btn-primary {
            background-color: var(--primary-color);
            border-color: var(--primary-color);
            padding: 0.8rem 1.5rem;
            border-radius: 8px;
            font-weight: 500;
            transition: all 0.3s ease;
        }
        
        .btn-primary:hover {
            background-color: var(--secondary-color);
            border-color: var(--secondary-color);
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        }
        
        .password-requirements {
            background-color: #f8f9fa;
            border-radius: 8px;
            padding: 1rem;
            margin-top: 1rem;
        }
        
        .requirement-item {
            display: flex;
            align-items: center;
            margin-bottom: 0.5rem;
        }
        
        .requirement-item i {
            width: 20px;
            margin-right: 10px;
            color: #6c757d;
        }
        
        .requirement-item.valid i {
            color: #28a745;
        }
        
        .requirement-item.invalid i {
            color: #dc3545;
        }
        
        .user-info {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
            padding: 2rem;
            border-radius: 10px;
            margin-bottom: 2rem;
            text-align: center;
        }
        
        .user-avatar {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            background-color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2.5rem;
            color: var(--primary-color);
            margin: 0 auto 1rem;
            box-shadow: 0 4px 15px rgba(0,0,0,0.2);
        }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark mb-4">
        <div class="container">
            <a class="navbar-brand" href="dashbordEmployés.php">
                <img src="images/LOGO1.png" alt="Logo" class="navbar-logo">
                <span>Système de Gestion des Congés</span>
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="dashbordEmployés.php">
                            <i class="fas fa-tachometer-alt me-1"></i> Tableau de bord
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="profile.php">
                            <i class="fas fa-user me-1"></i> Mon profil
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="logout.php">
                            <i class="fas fa-sign-out-alt me-1"></i> Déconnexion
                        </a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-6">
                <?php if ($error): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <i class="fas fa-exclamation-circle me-2"></i><?php echo $error; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <?php if ($success): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <i class="fas fa-check-circle me-2"></i><?php echo $success; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <div class="user-info">
                    <div class="user-avatar">
                        <i class="fas fa-user"></i>
                    </div>
                    <h3><?php echo htmlspecialchars($user_info['prenom'] . ' ' . $user_info['nom']); ?></h3>
                    <p class="mb-0"><?php echo htmlspecialchars($user_info['email']); ?></p>
                </div>

                <div class="card">
                    <div class="card-header">
                        <h3 class="mb-0">
                            <?php if ($is_rh): ?>
                                <i class="fas fa-key me-2"></i>Définir le mot de passe de l'employé
                            <?php else: ?>
                                <i class="fas fa-lock me-2"></i>Changer mon mot de passe
                            <?php endif; ?>
                        </h3>
                    </div>
                    <div class="card-body">
                        <ul class="nav nav-tabs" id="myTab" role="tablist">
                            <li class="nav-item" role="presentation">
                                <button class="nav-link active" id="home-tab" data-bs-toggle="tab" data-bs-target="#home" type="button" role="tab" aria-controls="home" aria-selected="true">
                                    <i class="fas fa-home me-2"></i>Informations
                                </button>
                            </li>
                            <li class="nav-item" role="presentation">
                                <button class="nav-link" id="password-tab" data-bs-toggle="tab" data-bs-target="#password" type="button" role="tab" aria-controls="password" aria-selected="false">
                                    <i class="fas fa-key me-2"></i>Mot de passe
                                </button>
                            </li>
                        </ul>
                        <div class="tab-content" id="myTabContent">
                            <!-- Informations -->
                            <div class="tab-pane fade show active" id="home" role="tabpanel">
                                <form method="POST" class="needs-validation" novalidate>
                                    <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                                    
                                    <div class="mb-3">
                                        <label for="prenom" class="form-label">Prénom</label>
                                        <input type="text" class="form-control" id="prenom" name="prenom" value="<?php echo htmlspecialchars($user_info['prenom']); ?>" required>
                                    </div>
                                    <div class="mb-3">
                                        <label for="nom" class="form-label">Nom</label>
                                        <input type="text" class="form-control" id="nom" name="nom" value="<?php echo htmlspecialchars($user_info['nom']); ?>" required>
                                    </div>
                                    <div class="mb-3">
                                        <label for="email" class="form-label">Email</label>
                                        <input type="email" class="form-control" id="email" name="email" value="<?php echo htmlspecialchars($user_info['email']); ?>" required>
                                    </div>
                                    <div class="d-grid">
                                        <button type="submit" class="btn btn-primary">
                                            <i class="fas fa-save me-2"></i>
                                            Enregistrer les modifications
                                        </button>
                                    </div>
                                </form>
                            </div>
                            <!-- Changement de mot de passe -->
                            <div class="tab-pane fade" id="password" role="tabpanel">
                                <form method="POST" class="needs-validation" novalidate>
                                    <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                                    <input type="hidden" name="update_password" value="1">
                                    
                                    <?php if (!$is_rh): ?>
                                    <div class="mb-3">
                                        <label for="ancien_mot_de_passe" class="form-label">Ancien mot de passe</label>
                                        <input type="password" class="form-control" id="ancien_mot_de_passe" name="ancien_mot_de_passe" required>
                                    </div>
                                    <?php endif; ?>

                                    <div class="mb-3">
                                        <label for="nouveau_mot_de_passe" class="form-label">
                                            <?php if ($is_rh): ?>
                                                Nouveau mot de passe pour l'employé
                                            <?php else: ?>
                                                Nouveau mot de passe
                                            <?php endif; ?>
                                        </label>
                                        <input type="password" class="form-control" id="nouveau_mot_de_passe" name="nouveau_mot_de_passe" required>
                                        <div class="password-requirements">
                                            <div class="requirement-item" id="length">
                                                <i class="fas fa-circle"></i> Au moins 8 caractères
                                            </div>
                                            <div class="requirement-item" id="uppercase">
                                                <i class="fas fa-circle"></i> Une lettre majuscule
                                            </div>
                                            <div class="requirement-item" id="lowercase">
                                                <i class="fas fa-circle"></i> Une lettre minuscule
                                            </div>
                                            <div class="requirement-item" id="number">
                                                <i class="fas fa-circle"></i> Un chiffre
                                            </div>
                                            <div class="requirement-item" id="special">
                                                <i class="fas fa-circle"></i> Un caractère spécial
                                            </div>
                                        </div>
                                    </div>

                                    <div class="mb-4">
                                        <label for="confirmer_mot_de_passe" class="form-label">Confirmer le nouveau mot de passe</label>
                                        <input type="password" class="form-control" id="confirmer_mot_de_passe" name="confirmer_mot_de_passe" required>
                                    </div>

                                    <div class="d-grid">
                                        <button type="submit" class="btn btn-primary">
                                            <i class="fas fa-save me-2"></i>
                                            <?php if ($is_rh): ?>
                                                Enregistrer le mot de passe
                                            <?php else: ?>
                                                Enregistrer les modifications
                                            <?php endif; ?>
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Validation du formulaire
        (function () {
            'use strict'
            var forms = document.querySelectorAll('.needs-validation')
            Array.prototype.slice.call(forms).forEach(function (form) {
                form.addEventListener('submit', function (event) {
                    if (!form.checkValidity()) {
                        event.preventDefault()
                        event.stopPropagation()
                    }
                    form.classList.add('was-validated')
                }, false)
            })
        })()

        // Validation du mot de passe en temps réel
        const passwordInput = document.getElementById('nouveau_mot_de_passe');
        const requirements = {
            length: document.getElementById('length'),
            uppercase: document.getElementById('uppercase'),
            lowercase: document.getElementById('lowercase'),
            number: document.getElementById('number'),
            special: document.getElementById('special')
        };

        passwordInput.addEventListener('input', function() {
            const password = this.value;
            
            // Vérification de la longueur
            if (password.length >= 8) {
                requirements.length.classList.add('valid');
                requirements.length.classList.remove('invalid');
                requirements.length.querySelector('i').className = 'fas fa-check text-success';
            } else {
                requirements.length.classList.add('invalid');
                requirements.length.classList.remove('valid');
                requirements.length.querySelector('i').className = 'fas fa-circle';
            }
            
            // Vérification de la majuscule
            if (/[A-Z]/.test(password)) {
                requirements.uppercase.classList.add('valid');
                requirements.uppercase.classList.remove('invalid');
                requirements.uppercase.querySelector('i').className = 'fas fa-check text-success';
            } else {
                requirements.uppercase.classList.add('invalid');
                requirements.uppercase.classList.remove('valid');
                requirements.uppercase.querySelector('i').className = 'fas fa-circle';
            }
            
            // Vérification de la minuscule
            if (/[a-z]/.test(password)) {
                requirements.lowercase.classList.add('valid');
                requirements.lowercase.classList.remove('invalid');
                requirements.lowercase.querySelector('i').className = 'fas fa-check text-success';
            } else {
                requirements.lowercase.classList.add('invalid');
                requirements.lowercase.classList.remove('valid');
                requirements.lowercase.querySelector('i').className = 'fas fa-circle';
            }
            
            // Vérification du chiffre
            if (/[0-9]/.test(password)) {
                requirements.number.classList.add('valid');
                requirements.number.classList.remove('invalid');
                requirements.number.querySelector('i').className = 'fas fa-check text-success';
            } else {
                requirements.number.classList.add('invalid');
                requirements.number.classList.remove('valid');
                requirements.number.querySelector('i').className = 'fas fa-circle';
            }
            
            // Vérification du caractère spécial
            if (/[^A-Za-z0-9]/.test(password)) {
                requirements.special.classList.add('valid');
                requirements.special.classList.remove('invalid');
                requirements.special.querySelector('i').className = 'fas fa-check text-success';
            } else {
                requirements.special.classList.add('invalid');
                requirements.special.classList.remove('valid');
                requirements.special.querySelector('i').className = 'fas fa-circle';
            }
        });

        // Validation de la correspondance des mots de passe
        document.getElementById('confirmer_mot_de_passe').addEventListener('input', function() {
            const password = document.getElementById('nouveau_mot_de_passe').value;
            const confirmPassword = this.value;
            
            if (password && confirmPassword && password !== confirmPassword) {
                this.setCustomValidity('Les mots de passe ne correspondent pas');
            } else {
                this.setCustomValidity('');
            }
        });
    </script>
</body>
</html> 