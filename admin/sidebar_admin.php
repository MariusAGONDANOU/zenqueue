<?php

require_once '../database.php'; // ton fichier de connexion où $pdo est défini

$user_name = 'Administrateur';
$initiales = 'AD';

if (isset($_SESSION['user_id'])) {
    $id = intval($_SESSION['user_id']);
    $stmt = $pdo->prepare("SELECT nom FROM utilisateurs WHERE id = ? AND est_supprime = 0");
    $stmt->execute([$id]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user) {
        $user_name = htmlspecialchars($user['nom']);

        // Extraire les initiales
        $noms = explode(" ", trim($user['nom']));
        $initiales = '';
        foreach ($noms as $n) {
            $initiales .= strtoupper(mb_substr($n, 0, 1));
        }
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ZenQueue Admin</title>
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
            background: linear-gradient(135deg, #11998e, #38ef7d);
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
            background: linear-gradient(135deg, #11998e, #38ef7d);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 600;
            font-size: 0.9rem;
            box-shadow: 0 4px 8px rgba(17, 153, 142, 0.2);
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
            color: #11998e;
            font-weight: 500;
            background: rgba(17, 153, 142, 0.1);
            padding: 0.2rem 0.5rem;
            border-radius: 10px;
            display: inline-block;
        }

        .dark-mode .profile-role {
            background: rgba(17, 153, 142, 0.2);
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
            background: rgba(17, 153, 142, 0.08);
            transform: translateX(2px);
        }

        .sidebar-nav a.active {
            background: rgba(17, 153, 142, 0.1);
            color: #11998e;
            font-weight: 600;
        }

        .sidebar-nav a i {
            margin-right: 0.7rem;
            width: 18px;
            text-align: center;
            font-size: 0.85rem;
            color: #11998e;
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
    </style>
</head>
<body>
    <!-- Sidebar ZenQueue Admin -->
    <aside class="sidebar" id="sidebar" style="width: 280px;">
        <div class="sidebar-header">
            <h2><i class="fas fa-user-shield"></i> <span>ZenQueue Admin</span></h2>
        </div>
        
        <!-- Profile Section -->
        <div class="sidebar-profile">
            <div class="profile-avatar"><?php echo $initiales; ?></div>
            <div class="profile-info">
                <div class="profile-name"><?php echo $user_name; ?></div>
                <div class="profile-role">Super Admin</div>
            </div>
        </div>
        
        <!-- Menu -->
        <nav class="sidebar-nav">
            <a href="admin_TB.php" class="sidebar-item">
                <i class="fas fa-tachometer-alt"></i>
                <span>Tableau de bord</span>
            </a>
            <a href="gestion_agence.php" class="sidebar-item">
                <i class="fas fa-building"></i>
                <span>Agences & Services</span>
            </a>
            <a href="gestion_agents.php" class="sidebar-item">
                <i class="fas fa-users"></i>
                <span>Gestion des utilisateurs</span>
            </a>
            <a href="analytics.php" class="sidebar-item">
                <i class="fas fa-chart-line"></i>
                <span>Analytique</span>
            </a>
            <a href="profil_admin.php">
                <i class="fas fa-user"></i>
                <span>Mon Profil</span>
            </a>
        </nav>
        
        <!-- Footer -->
        <div class="sidebar-footer">
            <a href="../deconnexion.php" class="logout-btn" id="logoutBtn">
                <i class="fas fa-sign-out-alt"></i>
                <span>Déconnexion</span>
            </a>
        </div>
    </aside>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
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
