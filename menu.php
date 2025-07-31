<?php
// Vérifier si l'utilisateur est connecté
if (!isset($_SESSION['users'])) {
    header('Location: login.php');
    exit();
}

$user = $_SESSION['users'];
$current_page = basename($_SERVER['PHP_SELF']);
?>

<!-- Vertical Sidebar -->
<div class="sidebar">
    <div class="sidebar-header">
        <img src="images/LOGO1.png" width="40" height="40" alt="Logo" class="sidebar-logo">
        <h1 class="sidebar-title">Gestion Congés</h1>
    </div>

    
   

    <ul class="nav-menu" id="navMenu">
        <?php if ($user['type_user'] === 'RH'): ?>
        <li class="nav-item">
            <a href="interfaceRh.php" class="nav-link <?= $current_page === 'interfaceRh.php' ? 'active' : '' ?>">
                <i class="fas fa-home"></i>
                <span>Accueil</span>
            </a>
        </li>
        <li class="nav-item">
            <a href="jourFérié.php" class="nav-link <?= $current_page === 'jourFérié.php' ? 'active' : '' ?>">
                <i class="fas fa-calendar-alt"></i>
                <span>Jours Fériés</span>
            </a>
        </li>
        <li class="nav-item">
            <a href="gestion_employes.php" class="nav-link <?= $current_page === 'gestion_employes.php' ? 'active' : '' ?>">
                <i class="fas fa-users"></i>
                <span>Gestion Employés</span>
            </a>
        </li>
        <li class="nav-item">
            <a href="historique_conges.php" class="nav-link <?= $current_page === 'historique_conges.php' ? 'active' : '' ?>">
                <i class="fas fa-history"></i>
                <span>Historique</span>
            </a>
        </li>
        <?php else: ?>
        <li class="nav-item">
            <a href="dashbordEmployés.php" class="nav-link <?= $current_page === 'dashbordEmployés.php' ? 'active' : '' ?>">
                <i class="fas fa-home"></i>
                <span>Accueil</span>
            </a>
        </li>
        <li class="nav-item">
            <a href="demandeCongé.php" class="nav-link <?= $current_page === 'demandeCongé.php' ? 'active' : '' ?>">
                <i class="fas fa-calendar-plus"></i>
                <span>Demander un congé</span>
            </a>
        </li>
        <?php endif; ?>
        <li class="nav-item">
            <a href="profile.php" class="nav-link <?= $current_page === 'profile.php' ? 'active' : '' ?>">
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
                <span class="user-role"><?= htmlspecialchars($user['type_user']) ?></span>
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

<style>
    :root {
        --primary-color: #1a4c8b;
        --secondary-color: #0f3b6f;
        --text-color: #333;
        --light-bg: #f8f9fa;
        --border-color: #dee2e6;
        --success-color: #28a745;
        --danger-color: #dc3545;
        --warning-color: #ffc107;
        --info-color: #17a2b8;
    }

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
        background: rgba(255, 255, 255, 0.1);
        color: white;
    }

    .nav-link.active {
        background: rgba(255, 255, 255, 0.2);
        color: white;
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
        display: flex;
        align-items: center;
        gap: 0.75rem;
        padding: 0.75rem;
        border-radius: 8px;
        background: rgba(255, 255, 255, 0.1);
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

    /* Styles pour la barre de recherche */
    .search-box {
        position: relative;
        margin-bottom: 1.5rem;
        padding: 0 0.5rem;
    }

    .search-box i {
        position: absolute;
        left: 1rem;
        top: 50%;
        transform: translateY(-50%);
        color: rgba(255, 255, 255, 0.6);
    }

    .search-input {
        width: 100%;
        padding: 0.75rem 1rem 0.75rem 2.5rem;
        background: rgba(255, 255, 255, 0.1);
        border: 1px solid rgba(255, 255, 255, 0.2);
        border-radius: 8px;
        color: white;
        font-size: 0.9rem;
        transition: all 0.3s ease;
    }

    .search-input::placeholder {
        color: rgba(255, 255, 255, 0.6);
    }

    .search-input:focus {
        background: rgba(255, 255, 255, 0.15);
        border-color: rgba(255, 255, 255, 0.3);
        outline: none;
    }

    /* Animation pour les éléments filtrés */
    .nav-item {
        transition: all 0.3s ease;
    }

    .nav-item.hidden {
        display: none;
    }

    .nav-item.highlight {
        background: rgba(255, 255, 255, 0.1);
        transform: translateX(5px);
    }
</style>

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

    // Fonctionnalité de recherche
    const searchInput = document.getElementById('menuSearch');
    const navItems = document.querySelectorAll('.nav-item');

    searchInput.addEventListener('input', function(e) {
        const searchTerm = e.target.value.toLowerCase();
        
        navItems.forEach(item => {
            const text = item.textContent.toLowerCase();
            const link = item.querySelector('a');
            
            if (text.includes(searchTerm)) {
                item.classList.remove('hidden');
                if (searchTerm) {
                    item.classList.add('highlight');
                } else {
                    item.classList.remove('highlight');
                }
            } else {
                item.classList.add('hidden');
                item.classList.remove('highlight');
            }
        });
    });

    // Effet de focus sur la barre de recherche
    searchInput.addEventListener('focus', function() {
        this.parentElement.style.transform = 'scale(1.02)';
    });

    searchInput.addEventListener('blur', function() {
        this.parentElement.style.transform = 'scale(1)';
    });

    // Effet de survol sur les éléments du menu
    navItems.forEach(item => {
        item.addEventListener('mouseenter', function() {
            if (!this.classList.contains('hidden')) {
                this.style.transform = 'translateX(5px)';
            }
        });

        item.addEventListener('mouseleave', function() {
            if (!this.classList.contains('hidden')) {
                this.style.transform = 'translateX(0)';
            }
        });
    });
</script> 