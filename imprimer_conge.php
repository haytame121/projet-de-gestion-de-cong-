    <?php
    session_start();
    require 'configue.php';

  
// Vérification de la session
if (!isset($_SESSION['users'])) {
    header('Location: login.php');
    exit;
}

$user = $_SESSION['users'];
$error = '';

if (isset($_GET['id'])) {
    try {
        // Récupérer les informations du congé
        $stmt = $pdo->prepare("
            SELECT c.*, u.nom, u.prenom, u.matricule, u.poste
            FROM conge c
            JOIN users u ON c.matricule = u.matricule
            WHERE c.idconge = ? AND c.status = 'approuve'
        ");
        $stmt->execute([$_GET['id']]);
        $conge = $stmt->fetch();

        if (!$conge) {
            throw new Exception("Demande de congé non trouvée ou non validée");
        }

        // Vérifier que l'utilisateur est autorisé à voir ce congé
        if ($conge['matricule'] != $user['matricule'] && $user['type_user'] != 'RH') {
            throw new Exception("Vous n'êtes pas autorisé à voir cette demande");
        }

    } catch (Exception $e) {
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
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Attestation de Congé</title>
    <link rel="icon" type="image/png" href="images/LOGO1.png">
    <link rel="apple-touch-icon" href="images/LOGO1.png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary-color: #1a4c8b; /* Deeper blue */
            --secondary-color: #0f3b6f;
            --accent-color: #3371c3;
            --text-color: #ffffff;
            --light-text: #e0e0e0;
            --light-bg: #f8f9fa;
            --border-color: #3371c3;
            --gold-accent: #d4af37;
        }
        
        body {
            font-family: 'Arial', sans-serif;
            color: #333;
            background-color: #f5f5f5;
            margin: 0;
            padding: 0;
        }
        
        .navbar {
            background-color: var(--primary-color);
            color: var(--text-color);
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
        }
        
        .navbar-brand {
            font-weight: bold;
            color: var(--text-color) !important;
        }
        
        .attestation-container {
            max-width: 800px;
            margin: 40px auto;
            padding: 0;
            background-color: white;
            box-shadow: 0 0 30px rgba(0, 0, 0, 0.15);
            border-radius: 8px;
            overflow: hidden;
        }
        
        .attestation-header {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
            color: white;
            padding: 35px;
            text-align: center;
            border-bottom: 5px solid var(--gold-accent);
            position: relative;
        }
        
        .attestation-title {
            font-size: 32px;
            font-weight: bold;
            margin-bottom: 5px;
            text-shadow: 0px 2px 4px rgba(0, 0, 0, 0.3);
        }
        
        .attestation-subtitle {
            font-size: 18px;
            opacity: 0.9;
            margin-top: 5px;
        }
        
        .company-logo-container {
            text-align: center;
            margin-bottom: 15px;
        }
        
        .company-logo {
            height: 80px;
            max-width: 100%;
            object-fit: contain;
        }
        
        .attestation-body {
            padding: 40px;
            position: relative;
        }
        
        .attestation-body::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background-image: url('data:image/svg+xml;base64,PHN2ZyB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciIHdpZHRoPSIxMDAiIGhlaWdodD0iMTAwIiB2aWV3Qm94PSIwIDAgMTAwIDEwMCI+CiAgPHBhdGggZmlsbD0ibm9uZSIgc3Ryb2tlPSIjZjBmMGYwIiBzdHJva2Utd2lkdGg9IjEiIGQ9Ik0yNSw1MCBhMjUsMjUgMCAxLDEgNTAsMCBhMjUsMjUgMCAxLDEgLTUwLDAiIC8+Cjwvc3ZnPg==');
            background-repeat: repeat;
            opacity: 0.05;
            z-index: 0;
            pointer-events: none;
        }
        
        .watermark {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%) rotate(-45deg);
            font-size: 100px;
            opacity: 0.03;
            font-weight: bold;
            color: var(--primary-color);
            z-index: 0;
            pointer-events: none;
        }
        
        .content-wrapper {
            position: relative;
            z-index: 1;
        }
        
        .attestation-intro {
            font-size: 17px;
            margin-bottom: 30px;
            line-height: 1.6;
            text-align: justify;
            border-bottom: 1px dashed #e0e0e0;
            padding-bottom: 20px;
        }
        
        .attestation-section {
            margin-bottom: 30px;
            padding: 25px;
            background-color: #f9f9f9;
            border-left: 4px solid var(--accent-color);
            border-radius: 6px;
            box-shadow: 0 3px 10px rgba(0, 0, 0, 0.05);
            position: relative;
            z-index: 1;
        }
        
        .attestation-section::before {
            content: '';
            position: absolute;
            top: 0;
            right: 0;
            width: 20px;
            height: 20px;
            background-color: var(--accent-color);
            opacity: 0.1;
            border-bottom-left-radius: 10px;
        }
        
        .attestation-section h3 {
            color: var(--primary-color);
            font-size: 20px;
            margin-bottom: 20px;
            border-bottom: 1px solid #e0e0e0;
            padding-bottom: 10px;
            position: relative;
        }
        
        .attestation-section h3 i {
            background-color: var(--primary-color);
            color: white;
            width: 30px;
            height: 30px;
            line-height: 30px;
            text-align: center;
            border-radius: 50%;
            margin-right: 10px;
            font-size: 14px;
        }
        
        .employee-info {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }
        
        .info-item {
            margin-bottom: 15px;
            position: relative;
        }
        
        .info-label {
            font-weight: bold;
            color: var(--primary-color);
            display: block;
            margin-bottom: 8px;
            font-size: 14px;
            text-transform: uppercase;
        }
        
        .info-value {
            font-size: 16px;
            background-color: white;
            padding: 10px 15px;
            border-radius: 4px;
            display: block;
            border-left: 3px solid var(--gold-accent);
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.05);
        }
        
        .leave-info {
            background-color: rgba(26, 76, 139, 0.05);
            padding: 20px;
            border-radius: 6px;
            margin-top: 15px;
            border: 1px solid rgba(26, 76, 139, 0.1);
        }
        
        .leave-info p {
            margin-bottom: 15px;
            position: relative;
            padding-left: 25px;
        }
        
        .leave-info p i {
            position: absolute;
            left: 0;
            top: 3px;
            color: var(--accent-color);
        }
        
        .leave-type {
            font-weight: bold;
            color: var(--accent-color);
            background-color: rgba(51, 113, 195, 0.1);
            padding: 3px 8px;
            border-radius: 4px;
        }
        
        .solde-info {
            display: flex;
            justify-content: space-between;
            margin-top: 25px;
            gap: 15px;
        }
        
        .solde-item {
            text-align: center;
            padding: 15px;
            border-radius: 6px;
            background-color: white;
            flex: 1;
            box-shadow: 0 3px 10px rgba(0, 0, 0, 0.05);
            border-top: 3px solid var(--accent-color);
            position: relative;
            overflow: hidden;
        }
        
        .solde-item::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 3px;
            background: linear-gradient(90deg, var(--accent-color) 0%, var(--gold-accent) 100%);
        }
        
        .solde-label {
            font-size: 14px;
            margin-bottom: 8px;
            color: #666;
        }
        
        .solde-value {
            font-size: 22px;
            font-weight: bold;
            color: var(--primary-color);
        }
        
        .signature-block {
            margin-top: 60px;
            display: flex;
            justify-content: space-between;
            gap: 30px;
        }
        
        .signature {
            width: 45%;
            position: relative;
        }
        
        .signature-title {
            font-weight: bold;
            margin-bottom: 60px;
            text-align: center;
            color: var(--primary-color);
            font-size: 14px;
        }
        
        .signature-line {
            border-top: 1px solid #333;
            position: relative;
        }
        
        .signature-line::before {
            content: '';
            position: absolute;
            left: 0;
            top: -8px;
            width: 15px;
            height: 15px;
            border-radius: 50%;
            background-color: var(--gold-accent);
            opacity: 0.2;
        }
        
        .attestation-footer {
            margin-top: 50px;
            text-align: right;
            font-style: italic;
            color: #666;
            position: relative;
            z-index: 1;
        }
        
        .btn-print {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
            color: white;
            padding: 12px 28px;
            border: none;
            border-radius: 50px;
            cursor: pointer;
            font-size: 16px;
            margin-right: 15px;
            transition: all 0.3s;
            box-shadow: 0 4px 10px rgba(26, 76, 139, 0.2);
        }
        
        .btn-print:hover {
            background: linear-gradient(135deg, var(--secondary-color) 0%, var(--primary-color) 100%);
            transform: translateY(-2px);
            box-shadow: 0 6px 15px rgba(26, 76, 139, 0.3);
        }
        
        .btn-back {
            background-color: #6c757d;
            color: white;
            padding: 12px 28px;
            border: none;
            border-radius: 50px;
            cursor: pointer;
            font-size: 16px;
            text-decoration: none;
            display: inline-block;
            transition: all 0.3s;
            box-shadow: 0 4px 10px rgba(108, 117, 125, 0.2);
        }
        
        .btn-back:hover {
            background-color: #5a6268;
            text-decoration: none;
            color: white;
            transform: translateY(-2px);
            box-shadow: 0 6px 15px rgba(108, 117, 125, 0.3);
        }
        
        .action-buttons {
            margin-top: 40px;
            text-align: center;
        }
        
        .qr-code {
            margin: 30px auto 0;
            text-align: center;
            padding: 15px;
            border: 1px dashed #e0e0e0;
            display: inline-block;
            border-radius: 8px;
            background-color: #fafafa;
        }
        
        .qr-code img {
            max-width: 120px;
        }
        
        .qr-code-label {
            font-size: 12px;
            color: #666;
            margin-top: 8px;
        }
        
        .document-id {
            margin-top: 30px;
            text-align: center;
            font-size: 12px;
            color: #999;
        }
        
        .document-id span {
            font-weight: bold;
            color: var(--primary-color);
        }
        
        .alert {
            margin: 20px;
            padding: 15px;
            border-radius: 8px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
        }
        
        .alert-danger {
            background-color: #f8d7da;
            border-left: 4px solid #dc3545;
            color: #721c24;
        }
        
        @media print {
            .no-print, .navbar {
                display: none !important;
            }
            
            body {
                background-color: white;
                margin: 0;
                padding: 0;
            }
            
            .attestation-container {
                box-shadow: none;
                margin: 0;
                max-width: 100%;
            }
            
            .attestation-header {
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
            
            .attestation-section {
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
            
            .solde-item::before, .signature-line::before {
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
            
            .attestation-section h3 i {
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
        }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark">
        <div class="container">
            <a class="navbar-brand" href="dashbordEmployés.php">
                <i class="fas fa-calendar-alt me-2"></i>
                Gestion des Congés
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
                        <a class="nav-link" href="demandeCongé.php">
                            <i class="fas fa-plus-circle me-1"></i> Nouvelle demande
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
        <?php if ($error): ?>
            <div class="alert alert-danger">
                <i class="fas fa-exclamation-circle me-2"></i>
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php else: ?>
            <div class="attestation-container">
                <div class="attestation-header">
                    <div class="company-logo-container">
                        <!-- Logo de l'entreprise -->
                        <img class="company-logo" src="images/LOGO1.png" alt="Logo Entreprise" style="width:200px">
                    </div>
                    <div class="attestation-title">ATTESTATION DE CONGÉ</div>
                    <div class="attestation-subtitle">DOCUMENT OFFICIEL</div>
                </div>
                
                <div class="attestation-body">
                    <div class="watermark">APPROUVÉ</div>
                    <div class="content-wrapper">
                        <div class="attestation-intro">
                            Je soussigné(e), <strong><?php echo htmlspecialchars($conge['nom_responsable']); ?></strong>, 
                            Responsable des Ressources Humaines, certifie par la présente que l'employé(e) dont les coordonnées sont mentionnées ci-dessous a bénéficié d'un congé dûment approuvé conformément aux politiques de l'entreprise.
                        </div>
                        
                        <div class="attestation-section">
                            <h3><i class="fas fa-user"></i>Informations de l'employé</h3>
                            <div class="employee-info">
                                <div class="info-item">
                                    <span class="info-label">Nom et Prénom</span>
                                    <span class="info-value"><?php echo htmlspecialchars($conge['prenom'] . ' ' . $conge['nom']); ?></span>
                                </div>
                                <div class="info-item">
                                    <span class="info-label">Matricule</span>
                                    <span class="info-value"><?php echo htmlspecialchars($conge['matricule']); ?></span>
                                </div>
                                <div class="info-item">
                                    <span class="info-label">Poste</span>
                                    <span class="info-value"><?php echo htmlspecialchars($conge['poste']); ?></span>
                                </div>
                                <div class="info-item">
                                    <span class="info-label">Service</span>
                                    <span class="info-value">Département <?php echo htmlspecialchars($conge['poste']); ?></span>
                                </div>
                            </div>
                        </div>
                        
                        <div class="attestation-section">
                            <h3><i class="fas fa-calendar-check"></i>Détails du congé</h3>
                            <div class="leave-info">
                                <p><i class="fas fa-tag"></i> Type de congé : <span class="leave-type"><?php echo htmlspecialchars($conge['type_congé']); ?></span></p>
                                <p><i class="fas fa-calendar-day"></i> Date de début : <strong><?php echo htmlspecialchars($conge['date_debut']); ?></strong></p>
                                <p><i class="fas fa-calendar-day"></i> Date de fin : <strong><?php echo htmlspecialchars($conge['date_fin']); ?></strong></p>
                                <p><i class="fas fa-check-circle"></i> Statut : <span class="leave-type">Approuvé</span></p>
                                
                                <div class="solde-info">
                                    <div class="solde-item">
                                        <div class="solde-label">Solde avant congé</div>
                                        <div class="solde-value"><?php echo htmlspecialchars($conge['solde_avant']); ?> jours</div>
                                    </div>
                                    <div class="solde-item">
                                        <div class="solde-label">Jours consommés</div>
                                        <div class="solde-value"><?php echo htmlspecialchars($conge['solde_avant'] - $conge['solde_apres']); ?> jours</div>
                                    </div>
                                    <div class="solde-item">
                                        <div class="solde-label">Solde après congé</div>
                                        <div class="solde-value"><?php echo htmlspecialchars($conge['solde_apres']); ?> jours</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="signature-block">
                            <div class="signature">
                                <div class="signature-title">Signature et cachet du Responsable RH</div>
                                <div class="signature-line"></div>
                            </div>
                            <div class="signature">
                                <div class="signature-title">Signature du Collaborateur</div>
                                <div class="signature-line"></div>
                            </div>
                        </div>
                        
                        <div class="qr-code">
                            <?php if (file_exists('images/qrcode.png')): ?>
                                <img src="images/qrcode.png" alt="QR Code">
                            <?php else: ?>
                                <div class="no-qr-code">
                                    <i class="fas fa-qrcode fa-3x mb-2"></i>
                                    <p>QR Code non disponible</p>
                                </div>
                            <?php endif; ?>
                            <div class="qr-code-label">Vérification numérique</div>
                        </div>
                        
                        <div class="document-id">
                            Référence: <span>ATT-<?php echo htmlspecialchars($conge['idconge']); ?>-<?php echo date('Ymd'); ?></span>
                        </div>
                        
                        <div class="attestation-footer">
                            <p>Fait à <b>Laayoune</b>, le <?php echo date('d/m/Y'); ?></p>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="action-buttons no-print">
                <button onclick="window.print()" class="btn-print">
                    <i class="fas fa-print me-2"></i>Imprimer
                </button>
                <a href="dashbordEmployés.php" class="btn-back">
                    <i class="fas fa-arrow-left me-2"></i>Retour
                </a>
            </div>
        <?php endif; ?>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>