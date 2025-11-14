<?php
// Lancer la session si ce n'est pas déjà fait
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once '../database.php'; // Adapte le chemin si nécessaire

$user_name = 'Utilisateur';
$initiales = 'US';
$unreadCount = 0;

if (isset($_SESSION['user_id'])) {
    $id = intval($_SESSION['user_id']);

    // Récupérer le nom de l'utilisateur
    $stmt = $pdo->prepare("SELECT nom FROM utilisateurs WHERE id = ? AND est_supprime = 0");
    $stmt->execute([$id]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user && !empty($user['nom'])) {
        $user_name = htmlspecialchars($user['nom']);

        // Générer les initiales
        $initiales = '';
        $noms = explode(' ', $user['nom']);
        foreach ($noms as $part) {
            $initiales .= strtoupper(mb_substr($part, 0, 1));
        }
    }

    // Compter les notifications non lues
    $notifStmt = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND est_lue = 0 AND est_supprimee = 0");
    $notifStmt->execute([$id]);
    $unreadCount = $notifStmt->fetchColumn();
}
?>


<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ZenQueue Sidebar</title>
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
            background: linear-gradient(135deg, #FF00CC, #333399);
        }

        .logo-container h2 {
            font-size: 1.1rem;
            font-weight: 700;
            color: var(--primary);
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            letter-spacing: 0.5px;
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
        .sidebar-menu {
            flex: 1;
            padding: 0.8rem 0;
        }

        .sidebar-menu ul {
            list-style: none;
            padding: 0 0.5rem;
        }

        .sidebar-menu li {
            margin-bottom: 0.3rem;
        }

        .sidebar-menu li a {
            display: flex;
            align-items: center;
            padding: 0.65rem 0.8rem;
            color: var(--text);
            text-decoration: none;
            transition: all 0.2s;
            font-size: 0.85rem;
            font-weight: 500;
            border-radius: 6px;
            margin: 0 0.3rem;
        }

        .sidebar-menu li a:hover {
            background: rgba(106, 17, 203, 0.08);
            transform: translateX(2px);
        }

        .sidebar-menu li.active a {
            background: rgba(106, 17, 203, 0.1);
            color: var(--primary);
            font-weight: 600;
        }

        .sidebar-menu li a i {
            margin-right: 0.7rem;
            width: 18px;
            text-align: center;
            font-size: 0.85rem;
            color: var(--primary);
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
    <!-- Sidebar ZenQueue -->
    <aside class="sidebar" id="sidebar" style=" width: 280px;">
        <div class="sidebar-header">
            <div class="logo-container">
                <h2>ZenQueue</h2>
            </div>
        </div>
        
        <!-- Profile Section -->
       <div class="sidebar-profile">
    <div class="profile-avatar"><?php echo $initiales; ?></div>
    <div class="profile-info">
        <div class="profile-name"><?php echo $user_name; ?></div>
        <div class="profile-role">Usager</div>
    </div>
</div>
        
        <!-- Menu -->
        <nav class="sidebar-menu">
            <ul>
                <li>
                    <a href="accueil.php">
                        <i class="fas fa-home"></i>
                        <span>Accueil</span>
                    </a>
                </li>
                <li>
                    <a href="réservation.php">
                        <i class="fas fa-ticket-alt"></i>
                        <span>Réservations</span>
                    </a>
                </li>
                <li>
                   
                        <a href="notification.php">
                        <i class="fas fa-bell"></i>
                        <span>Notifications</span>
                            <span class="badge"><?= $unreadCount ?></span> 
                       </a>
                   
                </li>
                <li>
                    <a href="aide.php">
                        <i class="fas fa-question-circle"></i>
                        <span>Aide</span>
                    </a>
                </li>
                <!--
                <li>
                    <a href="parametre.php">
                        <i class="fas fa-cog"></i>
                        <span>Paramètres</span>
                    </a>
                </li>
                -->
                <li>
                    <a href="profil_usager.php">
                        <i class="fas fa-user"></i>
                        <span>Mon Profil</span>
                    </a>
                </li>
            </ul>
        </nav>
        
        <!-- Footer -->
       <div class="sidebar-footer">
    <a href="../deconnexion.php" class="logout-btn">
        <i class="fas fa-sign-out-alt"></i>
        <span>Déconnexion</span>
    </a>
</div>
    </aside>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Logout button
            
            
            // Active menu item
            const currentPage = window.location.pathname.split('/').pop();
            const menuItems = document.querySelectorAll('.sidebar-menu a');
            
            menuItems.forEach(item => {
                if (item.getAttribute('href') === currentPage) {
                    item.parentElement.classList.add('active');
                }
                
                item.addEventListener('click', function() {
                    menuItems.forEach(i => i.parentElement.classList.remove('active'));
                    this.parentElement.classList.add('active');
                    
                    if (window.innerWidth <= 992) {
                        document.getElementById('sidebar').classList.remove('active');
                    }
                });
            });
        });
    </script>
</body>
</html>