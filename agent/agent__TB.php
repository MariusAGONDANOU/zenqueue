<?php
session_start();
require_once '../database.php';

// Vérifier que l'utilisateur est connecté et est un agent
if (!isset($_SESSION['user_id'])) {
    header('Location: ../connexion.php');
    exit();
}

// Récupérer les informations de l'agent
$stmt = $pdo->prepare("SELECT * FROM utilisateurs WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$agent = $stmt->fetch();

if ($agent['role'] !== 'agent') {
    header('Location: ../index.php');
    exit();
}

// Récupérer la file d'attente et l'agence de l'agent
$stmt = $pdo->prepare("
    SELECT f.id, f.nom as file_nom, a.nom as agence_nom 
    FROM files_attente f
    JOIN services s ON f.service_id = s.id
    JOIN agences a ON s.agence_id = a.id
    WHERE f.agent_id = ? AND f.est_supprime = 0 
    LIMIT 1
");
$stmt->execute([$_SESSION['user_id']]);
$fileAttente = $stmt->fetch();

if (!$fileAttente) {
    die("Aucune file d'attente ne vous a été assignée");
}

$fileAttenteId = $fileAttente['id'];
$fileName = $fileAttente['file_nom'];
$agencyName = $fileAttente['agence_nom'];

// Fonctions pour récupérer les statistiques
function getWaitingTicketsCount($pdo, $fileAttenteId) {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM reservations WHERE file_attente_id = ? AND statut = 'en attente'");
    $stmt->execute([$fileAttenteId]);
    return $stmt->fetchColumn();
}

function getProcessedTicketsCount($pdo, $fileAttenteId, $period = 'day') {
    $sql = "SELECT COUNT(*) FROM reservations WHERE file_attente_id = ? AND statut = 'traitée'";
    
    switch ($period) {
        case 'day':
            $sql .= " AND DATE(date_modification) = CURDATE()";
            break;
        case 'week':
            $sql .= " AND YEARWEEK(date_modification, 1) = YEARWEEK(CURDATE(), 1)";
            break;
        case 'month':
            $sql .= " AND YEAR(date_modification) = YEAR(CURDATE()) AND MONTH(date_modification) = MONTH(CURDATE())";
            break;
    }
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$fileAttenteId]);
    return $stmt->fetchColumn();
}

function getAbsentTicketsCount($pdo, $fileAttenteId, $period = 'day') {
    $sql = "SELECT COUNT(*) FROM reservations WHERE file_attente_id = ? AND statut = 'absente'";
    
    switch ($period) {
        case 'day':
            $sql .= " AND DATE(date_modification) = CURDATE()";
            break;
        case 'week':
            $sql .= " AND YEARWEEK(date_modification, 1) = YEARWEEK(CURDATE(), 1)";
            break;
        case 'month':
            $sql .= " AND YEAR(date_modification) = YEAR(CURDATE()) AND MONTH(date_modification) = MONTH(CURDATE())";
            break;
    }
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$fileAttenteId]);
    return $stmt->fetchColumn();
}

function getAverageProcessingTime($pdo, $fileAttenteId, $period = 'day') {
    $sql = "SELECT AVG(TIMESTAMPDIFF(MINUTE, heure_passage, date_modification)) 
            FROM reservations 
            WHERE file_attente_id = ? AND statut = 'traitée'";
    
    switch ($period) {
        case 'day':
            $sql .= " AND DATE(date_modification) = CURDATE()";
            break;
        case 'week':
            $sql .= " AND YEARWEEK(date_modification, 1) = YEARWEEK(CURDATE(), 1)";
            break;
        case 'month':
            $sql .= " AND YEAR(date_modification) = YEAR(CURDATE()) AND MONTH(date_modification) = MONTH(CURDATE())";
            break;
    }
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$fileAttenteId]);
    $avg = $stmt->fetchColumn();
    return $avg ? round($avg) . ' min' : 'N/A';
}

function getCancelledTicketsCount($pdo, $fileAttenteId, $period = 'day') {
    $sql = "SELECT COUNT(*) FROM reservations WHERE file_attente_id = ? AND statut = 'annulée'";
    
    switch ($period) {
        case 'day':
            $sql .= " AND DATE(date_creation) = CURDATE()";
            break;
        case 'week':
            $sql .= " AND YEARWEEK(date_creation, 1) = YEARWEEK(CURDATE(), 1)";
            break;
        case 'month':
            $sql .= " AND YEAR(date_creation) = YEAR(CURDATE()) AND MONTH(date_creation) = MONTH(CURDATE())";
            break;
    }
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$fileAttenteId]);
    return $stmt->fetchColumn();
}

function getUnreadNotificationsCount($pdo, $userId) {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND est_lue = 0 AND est_supprimee = 0");
    $stmt->execute([$userId]);
    return $stmt->fetchColumn();
}

// Récupérer les données pour la période actuelle
$period = isset($_GET['period']) ? $_GET['period'] : 'day';
$waitingTickets = getWaitingTicketsCount($pdo, $fileAttenteId);
$processedTickets = getProcessedTicketsCount($pdo, $fileAttenteId, $period);
$absentTickets = getAbsentTicketsCount($pdo, $fileAttenteId, $period);
$averageTime = getAverageProcessingTime($pdo, $fileAttenteId, $period);
$cancelledTickets = getCancelledTicketsCount($pdo, $fileAttenteId, $period);
$unreadNotifications = getUnreadNotificationsCount($pdo, $_SESSION['user_id']);

// Calculer les pourcentages de variation
$yesterdayProcessed = getProcessedTicketsCount($pdo, $fileAttenteId, 'day', true);
$processedChange = $yesterdayProcessed > 0 
    ? round(($processedTickets - $yesterdayProcessed) / $yesterdayProcessed * 100) 
    : 0;

$yesterdayCancelled = getCancelledTicketsCount($pdo, $fileAttenteId, 'day', true);
$cancelledChange = $yesterdayCancelled > 0 
    ? round(($cancelledTickets - $yesterdayCancelled) / $yesterdayCancelled * 100) 
    : 0;
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tableau de bord Agent - <?= htmlspecialchars($agencyName) ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
   
     <style>
        :root {
             --primary: #6a11cb;
            --secondary: #2575fc;
            --accent: #ff00cc;
            --text: #2c3e50;
            --light: #f8f9fa;
            --dark: #16213e;
            --danger: #e74c3c;
            --success: #2ecc71;
            --warning: #f39c12;
            --btp-color: linear-gradient(135deg, #FF7E5F, #FEB47B);
            --commerce-color: linear-gradient(135deg, #6A11CB, #2575FC);
            --assurance-color: linear-gradient(135deg, #11998E, #38EF7D);
            --stylisme-color: linear-gradient(135deg, #FF00CC, #333399);
            --agro-color: linear-gradient(135deg, #FDC830, #F37335);
            --sidebar-width: 280px;
            --border-radius: 12px;
            --card-shadow: 0 5px 15px rgba(0,0,0,0.05);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        body {
            background-color: #f5f7fa;
            color: #333;
            overflow-x: hidden;
        }
         body.dark-mode {
            background-color: #121212;
            color: #f8f9fa;
            --light: #1e1e1e;
            --text: #f8f9fa;
        }

       .app-container {
            display: flex;
            min-height: 100vh;
        }

        /* Contenu principal */
        .main-content {
            flex: 1;
            padding: 1.5rem;
            margin-left: var(--sidebar-width);
            background: var(--light);
            transition: all 0.3s ease;
            min-height: 100vh;
        }

        .content-container {
            background: white;
            border-radius: var(--border-radius);
            padding: 1.5rem;
            box-shadow: var(--card-shadow);
            margin-bottom: 1.5rem;
        }

        .dark-mode .content-container {
            background: var(--dark);
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        .dark-mode .header-btn {
            background: var(--dark);
            box-shadow: 0 2px 8px rgba(0,0,0,1)
        }
        .dark-mode .stat-card {
            background: var(--dark);
            box-shadow: 0 2px 8px rgba(0,0,0,1);
        }
        .dark-mode .summary-section {
            background: var(--dark);
            box-shadow: 0 2px 8px rgba(0,0,0,1)
        }

        /* Header */
        .content-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
        }

        .page-title h1 {
            font-size: 1.8rem;
            color: var(--secondary);
            margin-bottom: 0.5rem;
        }

        .page-title p {
            color: #7f8c8d;
            font-size: 0.9rem;
        }

        .header-actions {
            display: flex;
            gap: 0.8rem;
        }

        .header-btn {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            border: none;
            background: white;
            box-shadow: var(--card-shadow);
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--secondary);
            transition: all 0.3s;
        }

        .header-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 10px rgba(0,0,0,0.1);
        }

        .notification-btn {
            position: relative;
        }

        .notification-badge {
            position: absolute;
            top: -5px;
            right: -5px;
            width: 18px;
            height: 18px;
            background: var(--danger);
            color: white;
            border-radius: 50%;
            font-size: 0.6rem;
            display: flex;
            align-items: center;
            justify-content: center;
            border: 2px solid #f5f7fa;
        }

        /* Stats Cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(240px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .stat-card {
            background: white;
            border-radius: var(--border-radius);
            padding: 1.5rem;
            box-shadow: var(--card-shadow);
            transition: all 0.3s;
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 20px rgba(0,0,0,0.1);
        }

        .stat-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1rem;
        }

        .stat-icon {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.2rem;
            color: white;
        }

        .stat-title {
            font-size: 0.9rem;
            color: #7f8c8d;
            margin-bottom: 0.5rem;
        }

        .stat-value {
            font-size: 1.8rem;
            font-weight: bold;
            color: var(--secondary);
        }

        .stat-change {
            display: flex;
            align-items: center;
            font-size: 0.8rem;
            margin-top: 0.5rem;
        }

        .stat-change.up {
            color: var(--success);
        }

        .stat-change.down {
            color: var(--danger);
        }

        /* Daily Summary */
        .summary-section {
            background: white;
            border-radius: var(--border-radius);
            padding: 1.5rem;
            box-shadow: var(--card-shadow);
        }

        .section-title {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
        }

        .section-title h2 {
            font-size: 1.3rem;
            color: var(--secondary);
        }

        .time-filter {
            display: flex;
            gap: 0.5rem;
        }

        .filter-btn {
            padding: 0.5rem 1rem;
            border: 1px solid #ddd;
            background: none;
            border-radius: 20px;
            font-size: 0.8rem;
            cursor: pointer;
            transition: all 0.3s;
        }

        .filter-btn.active {
            background: var(--primary);
            color: white;
            border-color: var(--primary);
        }

        /* Queue Summary Card */
        .queue-summary-card {
            border-radius: var(--border-radius);
            padding: 1.5rem;
            color: white;
            position: relative;
            overflow: hidden;
            background: var(--agro-color);
        }

        .queue-summary-card::before {
            content: '';
            position: absolute;
            top: 0;
            right: 0;
            width: 100px;
            height: 100px;
            background: rgba(255,255,255,0.1);
            border-radius: 50%;
            transform: translate(30%, -30%);
        }

        .queue-title {
            font-size: 1.5rem;
            margin-bottom: 1.5rem;
            position: relative;
            display: flex;
            align-items: center;
            gap: 0.8rem;
        }

        .queue-title i {
            font-size: 1.8rem;
            opacity: 0.8;
        }

        .queue-stats {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 1.5rem;
        }

        .queue-stat {
            background: rgba(255,255,255,0.15);
            border-radius: var(--border-radius);
            padding: 1rem;
            backdrop-filter: blur(5px);
        }

        .queue-stat h4 {
            font-size: 0.9rem;
            opacity: 0.9;
            margin-bottom: 0.5rem;
        }

        .queue-stat p {
            font-size: 1.5rem;
            font-weight: bold;
        }

        /* Responsive */
        @media (max-width: 1200px) {
            .stats-grid {
                grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            }
        }

        @media (max-width: 768px) {
            .content-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 1rem;
            }
            
            .header-actions {
                width: 100%;
                justify-content: flex-end;
            }

            .queue-stats {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 576px) {
            .stats-grid {
                grid-template-columns: 1fr;
            }
            
            .sidebar-placeholder {
                width: 0;
            }
        }
    </style> 
</head>
<body>
    <?php include 'sidebar_agent.php'; ?>

    <div class="app-container">
        <main class="main-content">
            <div class="content-container">
                <div class="content-header">
                    <div class="page-title">
                        <h1>Tableau de bord Agent</h1>
                        <p><?= htmlspecialchars($agencyName) ?> - <?= htmlspecialchars($fileName) ?></p>
                    </div>
                    <div class="header-actions">
                        <button class="header-btn notification-btn">
                            <i class="fas fa-bell"></i>
                            <span class="notification-badge"><?= $unreadNotifications ?></span>
                        </button>
                        <button class="header-btn" id="themeToggle" title="Changer de thème">
                            <i class="fas fa-moon"></i>
                        </button>
                    </div>
                </div>

                <!-- Statistiques principales -->
                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-header">
                            <div>
                                <div class="stat-title">Tickets à traiter</div>
                                <div class="stat-value" id="waiting-tickets"><?= $waitingTickets ?></div>
                                <div class="stat-change up">
                                    <i class="fas fa-arrow-up"></i> 12% vs hier
                                </div>
                            </div>
                            <div class="stat-icon" style="background: var(--primary);">
                                <i class="fas fa-ticket-alt"></i>
                            </div>
                        </div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-header">
                            <div>
                                <div class="stat-title">Clients traités</div>
                                <div class="stat-value" id="processed-clients"><?= $processedTickets ?></div>
                                <div class="stat-change <?= $processedChange >= 0 ? 'up' : 'down' ?>">
                                    <i class="fas fa-arrow-<?= $processedChange >= 0 ? 'up' : 'down' ?>"></i> 
                                    <?= abs($processedChange) ?>% vs hier
                                </div>
                            </div>
                            <div class="stat-icon" style="background: var(--success);">
                                <i class="fas fa-user-check"></i>
                            </div>
                        </div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-header">
                            <div>
                                <div class="stat-title">Temps moyen</div>
                                <div class="stat-value" id="average-time"><?= $averageTime ?></div>
                                <div class="stat-change down">
                                    <i class="fas fa-arrow-down"></i> 2 min vs hier
                                </div>
                            </div>
                            <div class="stat-icon" style="background: var(--warning);">
                                <i class="fas fa-clock"></i>
                            </div>
                        </div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-header">
                            <div>
                                <div class="stat-title">Tickets annulés</div>
                                <div class="stat-value" id="cancelled-tickets"><?= $cancelledTickets ?></div>
                                <div class="stat-change <?= $cancelledChange >= 0 ? 'up' : 'down' ?>">
                                    <i class="fas fa-arrow-<?= $cancelledChange >= 0 ? 'up' : 'down' ?>"></i> 
                                    <?= abs($cancelledChange) ?>% vs hier
                                </div>
                            </div>
                            <div class="stat-icon" style="background: var(--danger);">
                                <i class="fas fa-times-circle"></i>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Récapitulatif de la file -->
                <section class="summary-section">
                    <div class="section-title">
                        <h2>Récapitulatif de votre file</h2>
                        <div class="time-filter">
                            <button class="filter-btn <?= $period === 'day' ? 'active' : '' ?>" data-period="day">Aujourd'hui</button>
                            <button class="filter-btn <?= $period === 'week' ? 'active' : '' ?>" data-period="week">Semaine</button>
                            <button class="filter-btn <?= $period === 'month' ? 'active' : '' ?>" data-period="month">Mois</button>
                        </div>
                    </div>
                    
                    <div class="queue-summary-card">
                        <div class="queue-title">
                            <i class="fas fa-list-ol"></i>
                            <span><?= htmlspecialchars($fileName) ?></span>
                        </div>
                        
                        <div class="queue-stats">
                            <div class="queue-stat">
                                <h4>Clients en attente</h4>
                                <p id="queue-waiting"><?= $waitingTickets ?></p>
                            </div>
                            <div class="queue-stat">
                                <h4>Traités</h4>
                                <p id="queue-processed"><?= $processedTickets ?></p>
                            </div>
                            <div class="queue-stat">
                                <h4>Absents</h4>
                                <p id="queue-absent"><?= $absentTickets ?></p>
                            </div>
                            <div class="queue-stat">
                                <h4>Annulés</h4>
                                <p id="queue-cancelled"><?= $cancelledTickets ?></p>
                            </div>
                        </div>
                    </div>
                </section>
            </div>
        </main>
    </div>

    <script>
        // Gestion des filtres de temps
        document.querySelectorAll('.filter-btn').forEach(btn => {
            btn.addEventListener('click', function() {
                const period = this.dataset.period;
                window.location.href = `?period=${period}`;
            });
        });

        // Gestion du thème sombre/clair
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

        // Vérifier le thème au chargement
        if (localStorage.getItem('darkMode') === 'enabled') {
            document.body.classList.add('dark-mode');
            themeToggle.innerHTML = '<i class="fas fa-sun"></i>';
        }

        // Actualisation automatique toutes les 5 minutes
        setTimeout(() => {
            window.location.reload();
        }, 300000); // 5 minutes
    </script>
</body>
</html>