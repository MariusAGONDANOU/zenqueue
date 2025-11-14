<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once '../database.php'; // adapte le chemin si besoin

// Vérifie si l'utilisateur est connecté
if (!isset($_SESSION['user_id'])) {
    header('Location: ../connexion.php');
    exit;
}

$userId = $_SESSION['user_id'];

// Récupère les infos de l'utilisateur connecté
$stmt = $pdo->prepare("SELECT nom FROM utilisateurs WHERE id = ? AND role = 'agent' AND est_supprime = 0");
$stmt->execute([$userId]);
$user = $stmt->fetch();

// Initiales
$initiales = '';
if ($user && $user['nom']) {
    $noms = explode(' ', trim($user['nom']));
    foreach ($noms as $n) {
        $initiales .= strtoupper($n[0]);
    }
} else {
    $user['nom'] = 'Agent';
    $initiales = 'AG';
}

// Nombre de notifications non lues
$notifStmt = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND est_lue = 0 AND est_supprimee = 0");
$notifStmt->execute([$userId]);
$notifCount = $notifStmt->fetchColumn();
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ZenQueue Agent</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
           --primary: #6a11cb;
            --secondary: #2575fc;
            --text: #2c3e50;
            --light: #f8f9fa;
            --dark: #16213e;
            --danger: #e74c3c;
            --sidebar-width: 280px;
            --border-radius: 8px;
            --avatar-size: 36px;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Poppins', 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        /* Sidebar Styles */
        .sidebar {
            position: fixed;
            top: 20px;
            left: 20px;
            width: var(--sidebar-width);
            height: calc(100vh - 40px);
            background: white;
            box-shadow: 0 4px 20px rgba(0,0,0,0.08);
            display: flex;
            flex-direction: column;
            z-index: 100;
            transition: all 0.3s ease;
            overflow-y: auto;
            border-radius: var(--border-radius);
            border: 1px solid rgba(0,0,0,0.05);
        }

        .dark-mode .sidebar {
            background: var(--dark);
            border-color: rgba(255,255,255,0.1);
        }

        /* Header */
        .sidebar-header {
            padding: 1rem;
            display: flex;
            justify-content: center;
            align-items: center;
            border-bottom: 1px solid rgba(0,0,0,0.05);
            background:linear-gradient(135deg, #FDC830, #F37335);;
        }

        .sidebar-header h2 {
            font-size: 1.1rem;
            font-weight: 700;
            color: white;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .sidebar-header i {
            font-size: 1rem;
        }

        /* Profile Section */
        .sidebar-profile {
            padding: 1rem;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 0.8rem;
            border-bottom: 1px solid rgba(0,0,0,0.05);
        }

        .profile-avatar {
            width: var(--avatar-size);
            height: var(--avatar-size);
            border-radius: 50%;
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 600;
            font-size: 0.9rem;
            box-shadow: 0 4px 8px rgba(106, 17, 203, 0.2);
        }

        .profile-info {
            text-align: center;
        }

        .profile-name {
            font-size: 0.9rem;
            font-weight: 600;
            color: var(--text);
            margin-bottom: 0.2rem;
        }

        .profile-role {
            font-size: 0.7rem;
            color: var(--primary);
            font-weight: 500;
            background: rgba(106, 17, 203, 0.1);
            padding: 0.2rem 0.5rem;
            border-radius: 10px;
            display: inline-block;
        }

        .dark-mode .profile-role {
            background: rgba(106, 17, 203, 0.2);
        }

        /* Menu */
        .sidebar-nav {
            flex: 1;
            padding: 0.8rem 0;
        }

        .sidebar-nav a {
            display: flex;
            align-items: center;
            padding: 0.65rem 0.8rem;
            color: var(--text);
            text-decoration: none;
            transition: all 0.2s;
            font-size: 0.85rem;
            font-weight: 500;
            border-radius: 6px;
            margin: 0 0.3rem 0.3rem;
        }

        .sidebar-nav a:hover {
            background: rgba(106, 17, 203, 0.08);
            transform: translateX(2px);
        }

        .sidebar-nav a.active {
            background: rgba(106, 17, 203, 0.1);
            color: var(--primary);
            font-weight: 600;
        }

        .sidebar-nav a i {
            margin-right: 0.7rem;
            width: 18px;
            text-align: center;
            font-size: 0.85rem;
            color: var(--primary);
        }

        /* Footer */
        .sidebar-footer {
            padding: 0.8rem;
            border-top: 1px solid rgba(0,0,0,0.05);
        }

        .logout-btn {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.6rem;
            padding: 0.65rem;
            background: rgba(231, 76, 60, 0.1);
            color: var(--danger);
            border-radius: 6px;
            font-size: 0.85rem;
            font-weight: 500;
            border: none;
            width: 100%;
            cursor: pointer;
            transition: all 0.2s;
        }

        .logout-btn:hover {
            background: rgba(231, 76, 60, 0.2);
            transform: translateY(-1px);
        }

        .logout-btn i {
            font-size: 0.8rem;
        }

        /* Responsive */
        @media (max-width: 992px) {
            .sidebar {
                transform: translateX(-100%);
                top: 0;
                left: 0;
                height: 100vh;
                border-radius: 0;
                border: none;
            }
            
            .sidebar.active {
                transform: translateX(0);
            }
        }
        .badge {
            margin-left: auto;
            background: var(--danger);
            color: white;
            font-size: 0.6rem;
            padding: 0.15rem 0.4rem;
            border-radius: 8px;
            font-weight: 600;
        }
    </style>
</head>
<body>
    <!-- Sidebar ZenQueue Agent -->
    <aside class="sidebar" id="sidebar" style=" width: 280px;">
        <div class="sidebar-header">
            <h2><i class="fas fa-store-alt"></i> <span>ZenQueue</span></h2>
        </div>
        
        <!-- Profile Section -->
        <div class="sidebar-profile">
            <div class="profile-avatar"><?php echo htmlspecialchars($initiales); ?></div>
<div class="profile-info">
    <div class="profile-name"><?php echo htmlspecialchars($user['nom']); ?></div>
    <div class="profile-role">Agent</div>
</div>

        </div>
        
        <!-- Menu -->
        <nav class="sidebar-nav">
            <a href="agent__TB.php" class="sidebar-item">
                <i class="fas fa-tachometer-alt"></i>
                <span>Tableau de bord</span>
            </a>
            <a href="agent_file.php" class="sidebar-item">
                <i class="fas fa-users"></i>
                <span>Gestion de file</span>
            </a>
             <a href="notif_agent.php" class="sidebar-item">
                <i class="fas fa-bell"></i>
                <span>Notifications</span>
                <?php if ($notifCount > 0): ?>
    <span class="badge"><?php echo $notifCount; ?></span>
<?php endif; ?>

            </a>
            <a href="histo_agent.php" class="sidebar-item">
                <i class="fas fa-history"></i>
                <span>Historique</span>
            </a>
            <a href="statistique.php" class="sidebar-item">
                <i class="fas fa-chart-bar"></i>
                <span>Statistiques</span>
            </a>
            <!--
            <a href="param_agent.php" class="sidebar-item">
                <i class="fas fa-cog"></i>
                <span>Paramètres</span>
            </a>
            -->
            <a href="profil_agent.php">
                <i class="fas fa-user"></i>
                <span>Mon Profil</span>
            </a>
        </nav>
        
        <!-- Footer -->
        <div class="sidebar-footer">
            <button class="logout-btn" id="logoutBtn">
                <i class="fas fa-sign-out-alt"></i>
                <span>Déconnexion</span>
            </button>
        </div>
    </aside>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Logout button
            const logoutBtn = document.getElementById('logoutBtn');
            logoutBtn.addEventListener('click', function() {
                 {
                    ;window.location.href = '../deconnexion.php';

                }
            });
            
            // Active menu item
            const currentPage = window.location.pathname.split('/').pop();
            const menuItems = document.querySelectorAll('.sidebar-nav a');
            
            menuItems.forEach(item => {
                if (item.getAttribute('href') === currentPage) {
                    item.classList.add('active');
                }
                
                item.addEventListener('click', function() {
                    menuItems.forEach(i => i.classList.remove('active'));
                    this.classList.add('active');
                    
                    if (window.innerWidth <= 992) {
                        document.getElementById('sidebar').classList.remove('active');
                    }
                });
            });
        });
    </script>
</body>
</html>