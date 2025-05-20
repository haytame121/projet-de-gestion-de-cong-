<?php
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
if (!isset($_SESSION['users'])) {
    header('Location: login.php');
    exit;
}

$user = $_SESSION['users'];
$error = '';
$success = '';

if (isset($_GET['id'])) {
    try {
        // Récupérer les informations du congé
        $stmt = $pdo->prepare("
            SELECT * FROM conge 
            WHERE idconge = ? AND matricule = ? AND status = 'en_attente'
        ");
        $stmt->execute([$_GET['id'], $user['matricule']]);
        $conge = $stmt->fetch();

        if (!$conge) {
            throw new Exception("Demande de congé non trouvée ou déjà traitée");
        }

        // Démarrer une transaction
        $pdo->beginTransaction();

        // Si le type de congé déduit du solde, restaurer le solde
        if (typeCongeDeduitSolde($conge['type_congé'])) {
            // Mettre à jour le solde de l'utilisateur
            $stmt = $pdo->prepare("
                UPDATE users 
                SET solde = solde + ? 
                WHERE matricule = ?
            ");
            $stmt->execute([$conge['solde_avant'] - $conge['solde_apres'], $user['matricule']]);

            // Mettre à jour la session
            $_SESSION['users']['solde'] = $user['solde'] + ($conge['solde_avant'] - $conge['solde_apres']);
        }

        // Marquer le congé comme annulé
        $stmt = $pdo->prepare("
            UPDATE conge 
            SET status = 'annule' 
            WHERE idconge = ?
        ");
        $stmt->execute([$_GET['id']]);

        // Valider la transaction
        $pdo->commit();

        $success = "La demande de congé a été annulée avec succès";
        
        // Redirection après 2 secondes
        header("location:dashbordEmployés.php");
        
    } catch (Exception $e) {
        // Annuler la transaction en cas d'erreur
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $error = $e->getMessage();
    }
} else {
    $error = "ID de congé non spécifié";
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Annulation de congé</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
    <div class="container mt-5">
        <div class="row justify-content-center">
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h3 class="text-center">Annulation de congé</h3>
                    </div>
                    <div class="card-body">
                        <?php if ($error): ?>
                            <div class="alert alert-danger">
                                <?php echo htmlspecialchars($error); ?>
                            </div>
                        <?php endif; ?>
                        
                        <?php if ($success): ?>
                            <div class="alert alert-success">
                                <?php echo htmlspecialchars($success); ?>
                            </div>
                        <?php endif; ?>

                        <div class="text-center mt-3">
                            <a href="dashbordEmployés.php" class="btn btn-primary">Retour au tableau de bord</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html> 