<?php
// login.php
session_start();
require 'configue.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $email = $_POST['email'];
        $pass = $_POST['password'];
        
        // Vérification de la connexion à la base de données
        if (!$pdo) {
            throw new Exception("Erreur de connexion à la base de données");
        }
        
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email=? and password=?");
        $stmt->execute([$email, $pass]);
        $user = $stmt->fetch();

        if ($user ) {
            $_SESSION['users'] = $user;
            // Redirection selon le type d'utilisateur
            if ($user['type_user'] == 'employée') {
                header('Location: dashbordEmployés.php');
            } else {
                header('Location: interfaceRh.php');
            }
            exit();
        } else {
            $error = "Identifiants incorrects";
        }
    } catch (PDOException $e) {
        $error = "Erreur de base de données : " . $e->getMessage();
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
    <title>Connexion - Gestion des Congés</title>
    <link rel="icon" type="image/png" href="images/LOGO1.png">
    <link rel="apple-touch-icon" href="images/LOGO1.png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        :root {
            --primary-color: #0a2463; /* Dark Blue */
            --light-color: #ffffff; /* White */
            --accent-color: #3e92cc; /* Lighter Blue for accents */
        }
        
        body {
            background-color: #f8f9fa;
            height: 100vh;
        }
        
        .login-container {
            height: 100vh;
            display: flex;
            align-items: center;
        }
        
        .card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(10, 36, 99, 0.1);
        }
        
        .card-header {
            background-color: var(--primary-color);
            color: var(--light-color);
            border-top-left-radius: 15px !important;
            border-top-right-radius: 15px !important;
            padding: 20px;
        }
        
        .header-logo {
            font-size: 2.5rem;
            margin-bottom: 15px;
        }
        
        .btn-primary {
            background-color: var(--primary-color);
            border-color: var(--primary-color);
            padding: 10px;
            font-weight: 500;
            letter-spacing: 0.5px;
        }
        
        .btn-primary:hover {
            background-color: #051c50;
            border-color: #051c50;
        }
        
        .form-control:focus {
            border-color: var(--accent-color);
            box-shadow: 0 0 0 0.25rem rgba(62, 146, 204, 0.25);
        }
        
        .input-group-text {
            background-color: var(--primary-color);
            color: white;
            border: 1px solid var(--primary-color);
        }
        
        .form-label {
            color: var(--primary-color);
            font-weight: 500;
        }
    </style>
</head>
<body>
<div class="container login-container">
    <div class="row justify-content-center w-100">
        <div class="col-md-5">
            <div class="card">
                <div class="card-header text-center py-4">
                    <div class="header-logo mb-2">
                        <i class="fas fa-calendar-alt"></i>
                    </div>
                    <h3 class="mb-0">Gestion des Congés</h3>
                    <p class="text-white-50 mb-0">Connectez-vous pour accéder à votre espace</p>
                </div>
                <div class="card-body p-4">
                    <?php if (isset($error)): ?>
                        <div class="alert alert-danger d-flex align-items-center" role="alert">
                            <i class="fas fa-exclamation-circle me-2"></i>
                            <div><?php echo htmlspecialchars($error); ?></div>
                        </div>
                    <?php endif; ?>
                    <form method="POST">
                        <div class="mb-4">
                            <label for="email" class="form-label">Email</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fas fa-envelope"></i></span>
                                <input type="email" class="form-control" name="email" id="email" placeholder="votre@email.com" required>
                            </div>
                        </div>
                        <div class="mb-4">
                            <label for="password" class="form-label">Mot de passe</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fas fa-lock"></i></span>
                                <input type="password" class="form-control" name="password" id="password" placeholder="••••••••" required>
                                <button class="btn btn-outline-secondary" type="button" id="togglePassword">
                                    <i class="fas fa-eye" id="toggleIcon"></i>
                                </button>
                            </div>
                        </div>
                        <div class="d-grid gap-2 mt-4">
                            <button type="submit" class="btn btn-primary py-2">
                                <i class="fas fa-sign-in-alt me-2"></i>Se connecter
                            </button>
                        </div>
                    </form>
                </div>
                <div class="card-footer text-center bg-white p-3">
                    <p class="text-muted mb-0">&copy; 2025 Système de Gestion des Congés</p>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script>
    $(document).ready(function() {
        // Toggle password visibility
        $('#togglePassword').click(function() {
            const passwordField = $('#password');
            const toggleIcon = $('#toggleIcon');
            
            if (passwordField.attr('type') === 'password') {
                passwordField.attr('type', 'text');
                toggleIcon.removeClass('fa-eye').addClass('fa-eye-slash');
            } else {
                passwordField.attr('type', 'password');
                toggleIcon.removeClass('fa-eye-slash').addClass('fa-eye');
            }
        });
        
        // Animation for form submission
        $('form').submit(function() {
            $('.btn-primary').html('<span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>Connexion en cours...');
        });
    });
</script>
</body>
</html>


<!-- Formulaire HTML ici -->