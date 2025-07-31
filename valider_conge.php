<?php
session_start();
require 'configue.php';
require 'calcul_jour_ouvre.php';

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
if (!isset($_SESSION['users']) || $_SESSION['users']['type_user'] != 'RH') {
    header('Location: login.php');
    exit;
}

$user = $_SESSION['users'];
$error = '';
$success = '';

if (!isset($_GET['id'])) {
    header('Location: interfaceRh.php');
    exit;
}

$id_conge = $_GET['id'];

// Récupérer les informations du congé
$stmt = $pdo->prepare("
    SELECT c.*, u.nom, u.prenom, u.matricule, u.poste, u.date_embauche
    FROM conge c
    JOIN users u ON c.matricule = u.matricule
    WHERE c.idconge = ? AND c.status = 'en_attente'
");
$stmt->execute([$id_conge]);
$conge = $stmt->fetch();

if (!$conge) {
    header('Location: interfaceRh.php');
    exit;
}

// Initialiser la classe de calcul des jours ouvrés
$calculJoursOuvres = new CalculJoursOuvres($pdo);

// Traitement de la validation
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $pdo->beginTransaction();

        if (isset($_POST['modifier_periode'])) {
            // Mise à jour de la période validée
            
            
            $date_debut_validee = $_POST['date_debut_validee'];
            $date_fin_validee = $_POST['date_fin_validee'];
            
            // Validation des dates
            $debut = new DateTime($date_debut_validee);
            $fin = new DateTime($date_fin_validee);
            $aujourdhui = new DateTime();
            $aujourdhui->setTime(0, 0, 0);
            
            // Vérifier que la date de fin est après la date de début
            if ($fin < $debut) {
                throw new Exception("La date de fin doit être postérieure à la date de début");
            }
            
            // Vérifier que les dates ne sont pas dans le passé
            if ($debut < $aujourdhui) {
                throw new Exception("La date de début ne peut pas être dans le passé");
            }
            
            // Calculer la durée réelle
            $resultat = $calculJoursOuvres->calculerJoursOuvres($date_debut_validee, $date_fin_validee);
            $duree = $resultat['jours_ouvres'];
            
            // Vérifier les chevauchements avec d'autres congés
            $stmt = $pdo->prepare("
                SELECT COUNT(*) 
                FROM conge 
                WHERE matricule = ?
                AND status = 'approuve'
                AND (
                    (COALESCE(date_debut_validee, date_debut) BETWEEN ? AND ?) OR
                    (COALESCE(date_fin_validee, date_fin) BETWEEN ? AND ?) OR
                    (? BETWEEN COALESCE(date_debut_validee, date_debut) AND COALESCE(date_fin_validee, date_fin))
                )
                AND idconge != ?
            ");
            $stmt->execute([
                $conge['matricule'],
                $date_debut_validee,
                $date_fin_validee,
                $date_debut_validee,
                $date_fin_validee,
                $date_debut_validee,
                $id_conge
            ]);
            
            if ($stmt->fetchColumn() > 0) {
                throw new Exception("Cette période chevauche un congé déjà approuvé");
            }
            
            // Mettre à jour la période validée
            $stmt = $pdo->prepare("
                UPDATE conge 
                SET date_debut_validee = ?,
                    date_fin_validee = ?
                WHERE idconge = ?
            ");
            $stmt->execute([
                $date_debut_validee,
                $date_fin_validee,
                $id_conge
            ]);

            if ($stmt->rowCount() === 0) {
                throw new Exception("Erreur lors de la mise à jour de la période validée");
            }

            $success = "La période validée a été modifiée avec succès";
            
            // Recharger les informations du congé
            $stmt = $pdo->prepare("
                SELECT c.*, u.nom, u.prenom, u.matricule, u.poste, u.date_embauche,
                       COALESCE(c.date_debut_validee, c.date_debut) as date_debut_validee,
                       COALESCE(c.date_fin_validee, c.date_fin) as date_fin_validee
                FROM conge c
                JOIN users u ON c.matricule = u.matricule
                WHERE c.idconge = ?
            ");
            $stmt->execute([$id_conge]);
            $conge = $stmt->fetch();

            if (!$conge) {
                throw new Exception("Erreur lors du rechargement des informations du congé");
            }
        } else {
            // Validation du congé
            // Vérifier le solde si nécessaire
            if (typeCongeDeduitSolde($conge['type_congé'])) {
                // Calculer la durée réelle avec la classe CalculJoursOuvres
                $resultat = $calculJoursOuvres->calculerJoursOuvres($conge['date_debut'], $conge['date_fin']);
                $duree = $resultat['jours_ouvres'];
                
                // Récupérer le solde actuel avec verrouillage
                $stmt = $pdo->prepare("SELECT solde FROM users WHERE matricule = ? FOR UPDATE");
                $stmt->execute([$conge['matricule']]);
                $solde_actuel = $stmt->fetchColumn();
                
                if ($solde_actuel < $duree) {
                    throw new Exception("Solde de congés insuffisant. Solde actuel : {$solde_actuel} jours, Congé demandé : {$duree} jours");
                }
                
                // Calculer le nouveau solde
                $nouveau_solde = $solde_actuel - $duree;
                
                // Mettre à jour le solde de l'utilisateur
                $stmt = $pdo->prepare("
                    UPDATE users 
                    SET solde = ? 
                    WHERE matricule = ?
                ");
                $stmt->execute([$nouveau_solde, $conge['matricule']]);

                // Enregistrer dans l'historique des soldes
                $stmt = $pdo->prepare("
                    INSERT INTO historique_solde 
                    (id_user, solde_avant, solde_apres, type_update, date_update, commentaire) 
                    VALUES (?, ?, ?, 'conge', NOW(), ?)
                ");
                $stmt->execute([
                    $conge['matricule'],
                    $solde_actuel,
                    $nouveau_solde,
                    "Validation du congé #" . $id_conge
                ]);

                // Mettre à jour le solde_apres dans la table conge
                $stmt = $pdo->prepare("
                    UPDATE conge 
                    SET solde_apres = ?,
                        solde_avant = ?
                    WHERE idconge = ?
                ");
                $stmt->execute([$nouveau_solde, $solde_actuel, $id_conge]);
            }

            // Mettre à jour le statut du congé avec les dates validées
            $stmt = $pdo->prepare("
                UPDATE conge 
                SET status = 'approuve',
                    date_validation = NOW(),
                    nom_responsable = ?,
                    justification = ?,
                    date_debut_validee = ?,
                    date_fin_validee = ?
                WHERE idconge = ?
            ");
            $stmt->execute([
                $user['nom'],
                $_POST['commentaire'] ?? null,
                $conge['date_debut'],
                $conge['date_fin'],
                $id_conge
            ]);

            if ($stmt->rowCount() === 0) {
                throw new Exception("Erreur lors de la validation du congé");
            }

            $pdo->commit();
            $_SESSION['success_message'] = "La demande de congé a été validée avec succès";
            header('Location: interfaceRh.php');
            exit;
        }

    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $error = $e->getMessage();
    }
}

// Calculer la durée réelle du congé
$duree = $calculJoursOuvres->calculerJoursOuvres($conge['date_debut'], $conge['date_fin']);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Validation de la demande de congé</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary-color: #1a4c8b;
            --primary-dark: #0f3b6f;
            --primary-light: #3371c3;
            --accent-color: #d4af37;
            --light-bg: #f8f9fa;
        }
        
        body {
            background-color: var(--light-bg);
            font-family: 'Segoe UI', sans-serif;
        }
        
        .card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        }
        
        .card-header {
            background: linear-gradient(135deg, var(--primary-color), var(--primary-dark));
            color: white;
            border-radius: 15px 15px 0 0 !important;
            padding: 20px;
        }
        
        .info-item {
            display: flex;
            align-items: center;
            margin-bottom: 15px;
            padding: 10px;
            background-color: #f8f9fa;
            border-radius: 8px;
        }
        
        .info-icon {
            width: 40px;
            height: 40px;
            display: flex;
            align-items: center;
            justify-content: center;
            background-color: var(--primary-light);
            color: white;
            border-radius: 8px;
            margin-right: 15px;
        }
        
        .info-content {
            flex-grow: 1;
        }
        
        .info-label {
            font-size: 0.9rem;
            color: #6c757d;
            margin-bottom: 2px;
        }
        
        .info-value {
            font-weight: 600;
            color: var(--primary-dark);
        }
        
        .btn-action {
            padding: 10px 20px;
            border-radius: 8px;
            font-weight: 500;
            transition: all 0.3s;
        }
        
        .btn-validate {
            background-color: var(--primary-color);
            color: white;
        }
        
        .btn-validate:hover {
            background-color: var(--primary-dark);
            color: white;
            transform: translateY(-2px);
        }
        
        .btn-cancel {
            background-color: #6c757d;
            color: white;
        }
        
        .btn-cancel:hover {
            background-color: #5a6268;
            color: white;
        }
        
        .alert {
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 20px;
        }

        .date-input {
            max-width: 200px;
        }
        
        .commentaire-section {
            margin-top: 20px;
            padding: 15px;
            background-color: #f8f9fa;
            border-radius: 8px;
        }
        
        .validation-details {
            font-size: 0.9rem;
            color: #6c757d;
            margin-top: 5px;
        }
        
        .duree-info {
            background-color: #e9ecef;
            padding: 10px;
            border-radius: 5px;
            margin-top: 10px;
        }
        
        .duree-details {
            background-color: #f8f9fa;
            border-radius: 8px;
            padding: 15px;
            margin-top: 10px;
        }
        
        .duree-item {
            display: flex;
            justify-content: space-between;
            padding: 5px 0;
            border-bottom: 1px solid #dee2e6;
        }
        
        .duree-item:last-child {
            border-bottom: none;
        }
        
        .duree-label {
            color: #6c757d;
        }
        
        .duree-value {
            font-weight: 600;
            color: var(--primary-dark);
        }
        
        .validation-section {
            background-color: #fff;
            border-radius: 8px;
            padding: 20px;
            margin-top: 20px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.05);
        }
    </style>
</head>
<body>
    <div class="container py-5">
        <div class="row justify-content-center">
            <div class="col-md-8">
                <?php if ($error): ?>
                    <div class="alert alert-danger">
                        <i class="fas fa-exclamation-circle me-2"></i>
                        <?= htmlspecialchars($error) ?>
                    </div>
                <?php endif; ?>

                <?php if ($success): ?>
                    <div class="alert alert-success">
                        <i class="fas fa-check-circle me-2"></i>
                        <?= htmlspecialchars($success) ?>
                    </div>
                <?php endif; ?>

                <div class="card">
                    <div class="card-header">
                        <h4 class="mb-0">
                            <i class="fas fa-clipboard-check me-2"></i>
                            Validation de la demande de congé
                        </h4>
                    </div>
                    <div class="card-body p-4">
                        <div class="info-item">
                            <div class="info-icon">
                                <i class="fas fa-user"></i>
                            </div>
                            <div class="info-content">
                                <div class="info-label">Employé</div>
                                <div class="info-value"><?= htmlspecialchars($conge['prenom'] . ' ' . $conge['nom']) ?></div>
                            </div>
                        </div>

                        <div class="info-item">
                            <div class="info-icon">
                                <i class="fas fa-calendar-day"></i>
                            </div>
                            <div class="info-content">
                                <div class="info-label">Période demandée par l'employé</div>
                                <div class="info-value">
                                    Du <?= htmlspecialchars(date('d/m/Y', strtotime($conge['date_debut']))) ?> 
                                    au <?= htmlspecialchars(date('d/m/Y', strtotime($conge['date_fin']))) ?>
                                </div>
                            </div>
                        </div>

                        <!-- Formulaire de modification de la période -->
                        <form method="POST" class="mb-4">
                            <div class="info-item">
                                <div class="info-icon">
                                    <i class="fas fa-calendar-check"></i>
                                </div>
                                <div class="info-content">
                                    <div class="info-label">Modifier la période validée</div>
                                    <div class="row g-3">
                                        <div class="col-md-6">
                                            <label class="form-label">Date de début validée</label>
                                            <input type="date" class="form-control date-input" name="date_debut_validee" 
                                                   value="<?= htmlspecialchars($conge['date_debut_validee'] ?? $conge['date_debut']) ?>" required>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label">Date de fin validée</label>
                                            <input type="date" class="form-control date-input" name="date_fin_validee" 
                                                   value="<?= htmlspecialchars($conge['date_fin_validee'] ?? $conge['date_fin']) ?>" required>
                                        </div>
                                    </div>
                                   
                                </div>
                            </div>
                        </form>

                        <?php if (isset($conge['date_debut_validee']) && isset($conge['date_fin_validee'])): ?>
                        <div class="info-item">
                            <div class="info-icon">
                                <i class="fas fa-calendar-check"></i>
                            </div>
                            <div class="info-content">
                                <div class="info-label">Période validée par le RH</div>
                                <div class="info-value">
                                    Du <?= htmlspecialchars(date('d/m/Y', strtotime($conge['date_debut_validee']))) ?> 
                                    au <?= htmlspecialchars(date('d/m/Y', strtotime($conge['date_fin_validee']))) ?>
                                </div>
                            </div>
                        </div>
                        <?php endif; ?>

                        <div class="info-item">
                            <div class="info-icon">
                                <i class="fas fa-id-card"></i>
                            </div>
                            <div class="info-content">
                                <div class="info-label">Matricule</div>
                                <div class="info-value"><?= htmlspecialchars($conge['matricule']) ?></div>
                            </div>
                        </div>

                        <div class="info-item">
                            <div class="info-icon">
                                <i class="fas fa-briefcase"></i>
                            </div>
                            <div class="info-content">
                                <div class="info-label">Poste</div>
                                <div class="info-value"><?= htmlspecialchars($conge['poste']) ?></div>
                            </div>
                        </div>

                        <div class="info-item">
                            <div class="info-icon">
                                <i class="fas fa-calendar-alt"></i>
                            </div>
                            <div class="info-content">
                                <div class="info-label">Type de congé</div>
                                <div class="info-value"><?= htmlspecialchars($conge['type_congé']) ?></div>
                            </div>
                        </div>

                        <div class="info-item">
                            <div class="info-icon">
                                <i class="fas fa-hourglass-half"></i>
                            </div>
                            <div class="info-content">
                                <div class="info-label">Solde de congés</div>
                                <div class="info-value">
                                    Avant : <?= htmlspecialchars($conge['solde_avant']) ?> jours<br>
                                    Après : <?= htmlspecialchars($conge['solde_apres']) ?> jours
                                </div>
                            </div>
                        </div>

                        <div class="info-item">
                            <div class="info-icon">
                                <i class="fas fa-calculator"></i>
                            </div>
                            <div class="info-content">
                                <div class="info-label">Détails de la durée</div>
                                <div class="duree-details">
                                    <div class="duree-item">
                                        <span class="duree-label">Durée totale :</span>
                                        <span class="duree-value"><?= htmlspecialchars($duree['total']) ?> jours</span>
                                    </div>
                                    <div class="duree-item">
                                        <span class="duree-label">Jours ouvrés :</span>
                                        <span class="duree-value"><?= htmlspecialchars($duree['jours_ouvres']) ?> jours</span>
                                    </div>
                                    <div class="duree-item">
                                        <span class="duree-label">Jours fériés :</span>
                                        <span class="duree-value"><?= htmlspecialchars($duree['jours_feries']) ?> jours</span>
                                    </div>
                                    <div class="duree-item">
                                        <span class="duree-label">Weekends :</span>
                                        <span class="duree-value"><?= htmlspecialchars($duree['weekends']) ?> jours</span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="validation-section">
                            <h5><i class="fas fa-comment me-2"></i>Commentaire de validation</h5>
                            <form method="POST" class="mt-3">
                                <div class="mb-3">
                                    <textarea class="form-control" name="commentaire" rows="3" 
                                              placeholder="Ajouter un commentaire (optionnel)"><?= htmlspecialchars($conge['justification'] ?? '') ?></textarea>
                                </div>
                                <div class="d-flex justify-content-end gap-3">
                                    <a href="interfaceRh.php" class="btn btn-cancel btn-action">
                                        <i class="fas fa-times me-2"></i>Annuler
                                    </a>
                                    <button type="submit" class="btn btn-validate btn-action" 
                                            onclick="return confirm('Êtes-vous sûr de vouloir valider cette demande de congé ?')">
                                        <i class="fas fa-check me-2"></i>Valider la demande
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Validation des dates
        document.querySelector('form').addEventListener('submit', function(e) {
            const dateDebut = new Date(document.querySelector('input[name="date_debut"]').value);
            const dateFin = new Date(document.querySelector('input[name="date_fin"]').value);
            
            if (dateFin < dateDebut) {
                e.preventDefault();
                alert('La date de fin doit être postérieure à la date de début');
            }
        });
    </script>
</body>
</html> 
