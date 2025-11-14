<?php
session_start();
require_once '../database.php';

// Vérification de l'authentification et du rôle
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header('Location: ../connexion.php');
    exit();
}

// Récupération des informations de l'administrateur
$stmt = $pdo->prepare("SELECT * FROM utilisateurs WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$admin = $stmt->fetch();

// Récupération des statistiques
$stats = [
    'total_users' => $pdo->query("SELECT COUNT(*) FROM utilisateurs WHERE est_supprime = 0")->fetchColumn(),
    'total_clients' => $pdo->query("SELECT COUNT(*) FROM utilisateurs WHERE role = 'client' AND est_supprime = 0")->fetchColumn(),
    'total_agents' => $pdo->query("SELECT COUNT(*) FROM utilisateurs WHERE role = 'agent' AND est_supprime = 0")->fetchColumn(),
    'total_admins' => $pdo->query("SELECT COUNT(*) FROM utilisateurs WHERE role = 'admin' AND est_supprime = 0")->fetchColumn(),
    'total_agences' => $pdo->query("SELECT COUNT(*) FROM agences WHERE est_supprime = 0")->fetchColumn(),
    'total_services' => $pdo->query("SELECT COUNT(*) FROM services WHERE est_supprime = 0")->fetchColumn(),
    'total_files' => $pdo->query("SELECT COUNT(*) FROM files_attente")->fetchColumn()
];

// Récupération des agences
$agences = $pdo->query("SELECT * FROM agences WHERE est_supprime = 0")->fetchAll();

// Configuration des types d'agences
$agencyTypes = [
    'BTP' => ['color' => 'var(--btp-color)', 'icon' => 'fa-hard-hat'],
    'Commerce' => ['color' => 'var(--commerce-color)', 'icon' => 'fa-shopping-cart'],
    'Assurance' => ['color' => 'var(--assurance-color)', 'icon' => 'fa-shield-alt'],
    'Stylisme' => ['color' => 'var(--stylisme-color)', 'icon' => 'fa-tshirt'],
    'Agro-Business' => ['color' => 'var(--agro-color)', 'icon' => 'fa-tractor']
];
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>VODAHO - Administration</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="app-container">
        <?php include 'sidebar_admin.php'; ?>
        <main class="main-content">
            <div class="content-header">
                <div class="page-title">
                    <h1>Tableau de bord Administrateur</h1>
                    <p>Vue d'ensemble du système et des agences</p>
                </div>
                <div class="header-actions">
                    <!-- <button class="header-btn notification-btn">
                        <i class="fas fa-bell"></i>
                        <span class="notification-badge">5</span>
                    </button> -->
                    <button class="header-btn">
                        <i class="fas fa-question-circle"></i>
                    </button>
                    <button class="header-btn" id="themeToggle">
                        <i class="fas fa-moon"></i>
                    </button>
                </div>
            </div>

            <div class="stats-grid">
                <div class="stat-card" style="border-left: 4px solid #3b82f6;">
                    <div class="stat-header">
                        <div>
                            <div class="stat-title">Utilisateurs</div>
                            <div class="stat-value"><?php echo $stats['total_users']; ?></div>
                        </div>
                        <div class="stat-icon" style="background: #3b82f6;">
                            <i class="fas fa-users"></i>
                        </div>
                    </div>
                    <div class="stat-details">
                        <span class="stat-badge" style="background: #d1fae5; color: #065f46;">Clients: <?php echo $stats['total_clients']; ?></span>
                        <span class="stat-badge" style="background:rgb(250, 244, 209); color:rgb(231, 130, 14);">Agents: <?php echo $stats['total_agents']; ?></span>
                        <span class="stat-badge" style="background:rgb(254, 233, 236); color:rgb(233, 26, 36);">Admins: <?php echo $stats['total_admins']; ?></span>
                    </div>
                </div>
                <div class="stat-card" style="border-left: 4px solid #10b981;">
                    <div class="stat-header">
                        <div>
                            <div class="stat-title">Agences</div>
                            <div class="stat-value"><?php echo $stats['total_agences']; ?></div>
                        </div>
                        <div class="stat-icon" style="background: #10b981;">
                            <i class="fas fa-building"></i>
                        </div>
                    </div>
                </div>
                <div class="stat-card" style="border-left: 4px solid #f59e0b;">
                    <div class="stat-header">
                        <div>
                            <div class="stat-title">Services</div>
                            <div class="stat-value"><?php echo $stats['total_services']; ?></div>
                        </div>
                        <div class="stat-icon" style="background: #f59e0b;">
                            <i class="fas fa-concierge-bell"></i>
                        </div>
                    </div>
                </div>
                <div class="stat-card" style="border-left: 4px solid #ef4444;">
                    <div class="stat-header">
                        <div>
                            <div class="stat-title">Files d'attente</div>
                            <div class="stat-value"><?php echo $stats['total_files']; ?></div>
                        </div>
                        <div class="stat-icon" style="background: #ef4444;">
                            <i class="fas fa-list-ol"></i>
                        </div>
                    </div>
                </div>
            </div>

            <h2 style="margin-bottom: 1.5rem; color: #11998E;">Statut des agences</h2>
            <div class="agency-status">
                <?php foreach ($agences as $agence): 
                    $type = $agencyTypes[$agence['nom']] ?? ['color' => 'var(--primary)', 'icon' => 'fa-building'];
                ?>
                <div class="agency-card">
                    <div class="agency-header">
                        <div class="agency-icon" style="background: <?php echo $type['color']; ?>;">
                            <i class="fas <?php echo $type['icon']; ?>"></i>
                        </div>
                        <div class="agency-name"><?php echo htmlspecialchars($agence['nom']); ?></div>
                    </div>
                    <div class="agency-stats">
                        <div class="agency-stat">
                            <div class="agency-stat-value"><?php 
                                $reservations = $pdo->query("SELECT COUNT(*) FROM reservations r JOIN files_attente f ON r.file_attente_id = f.id JOIN services s ON f.service_id = s.id WHERE s.agence_id = {$agence['id']} AND DATE(r.date_creation) = CURDATE()")->fetchColumn();
                                echo $reservations;
                            ?></div>
                            <div class="agency-stat-label">Clients aujourd'hui</div>
                        </div>
                        <div class="agency-stat">
                            <div class="agency-stat-value"><?php 
                                $services = $pdo->query("SELECT COUNT(*) FROM services WHERE agence_id = {$agence['id']} AND est_supprime = 0")->fetchColumn();
                                echo $services;
                            ?></div>
                            <div class="agency-stat-label">Services</div>
                        </div>
                        <div class="agency-stat">
                            <div class="agency-stat-value"><?php 
                                $files = $pdo->query("SELECT COUNT(*) FROM files_attente f JOIN services s ON f.service_id = s.id WHERE s.agence_id = {$agence['id']}")->fetchColumn();
                                echo $files;
                            ?></div>
                            <div class="agency-stat-label">Files d'attente</div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </main>
    </div>
    <script>
        const themeToggle = document.getElementById('themeToggle');
        themeToggle.addEventListener('click', function() {
            document.body.classList.toggle('dark-mode');
            if (document.body.classList.contains('dark-mode')) {
                themeToggle.innerHTML = '<i class="fas fa-sun"></i>';
                localStorage.setItem('darkMode', 'enabled');
            } else {
                themeToggle.innerHTML = '<i class="fas fa-moon"></i>';
                localStorage.setItem('darkMode', 'disabled');
            }
        });
        if (localStorage.getItem('darkMode') === 'enabled') {
            document.body.classList.add('dark-mode');
            themeToggle.innerHTML = '<i class="fas fa-sun"></i>';
        }
    </script>
</body>
</html>
