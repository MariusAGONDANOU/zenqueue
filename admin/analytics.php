<?php
include 'sidebar_admin.php';
require_once '../database.php'; // Fichier de configuration pour la connexion à la base de données

// Fonction pour récupérer les statistiques principales
function getMainStats($pdo) {
    $stats = [];
    
    // Clients servis (réservations traitées)
    $query = "SELECT COUNT(*) as count FROM reservations WHERE statut = 'traitée'";
    $stmt = $pdo->query($query);
    $stats['clients_servis'] = $stmt->fetchColumn();
    
    // Temps d'attente moyen (en minutes)
    $query = "SELECT AVG(temps_attente) as avg FROM reservations WHERE statut = 'traitée'";
    $stmt = $pdo->query($query);
    $stats['temps_attente_moyen'] = round($stmt->fetchColumn(), 1);
    
    // Taux de satisfaction (moyenne des notes)
    $query = "SELECT AVG(note) as avg FROM notes_service";
    $stmt = $pdo->query($query);
    $stats['taux_satisfaction'] = round(($stmt->fetchColumn() / 5) * 100, 0);
    
    // Agents actifs
    $query = "SELECT COUNT(*) as count FROM utilisateurs WHERE role = 'agent' AND est_supprime = 0";
    $stmt = $pdo->query($query);
    $stats['agents_actifs'] = $stmt->fetchColumn();
    
    return $stats;
}

// Fonction pour récupérer l'activité des clients par jour
function getDailyActivity($pdo, $days = 7) {
    $data = [];
    $labels = [];
    
    $endDate = date('Y-m-d');
    $startDate = date('Y-m-d', strtotime("-$days days"));
    
    $query = "SELECT DATE(date_creation) as day, COUNT(*) as count 
              FROM reservations 
              WHERE date_creation BETWEEN ? AND ? 
              GROUP BY DATE(date_creation) 
              ORDER BY day";
    $stmt = $pdo->prepare($query);
    $stmt->execute([$startDate, $endDate]);
    $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Créer un tableau complet pour tous les jours
    $currentDate = new DateTime($startDate);
    $endDateObj = new DateTime($endDate);
    
    while ($currentDate <= $endDateObj) {
        $day = $currentDate->format('Y-m-d');
        $dayLabel = $currentDate->format('D');
        
        $count = 0;
        foreach ($results as $row) {
            if ($row['day'] == $day) {
                $count = $row['count'];
                break;
            }
        }
        
        $labels[] = $dayLabel;
        $data[] = $count;
        
        $currentDate->modify('+1 day');
    }
    
    return ['labels' => $labels, 'data' => $data];
}

// Fonction pour récupérer la répartition par service
function getServiceDistribution($pdo) {
    $data = [];
    
    $query = "SELECT s.nom as service, COUNT(r.id) as count 
              FROM reservations r
              JOIN files_attente f ON r.file_attente_id = f.id
              JOIN services s ON f.service_id = s.id
              WHERE r.statut = 'traitée'
              GROUP BY s.nom";
    $stmt = $pdo->query($query);
    $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $services = [];
    $counts = [];
    
    foreach ($results as $row) {
        $services[] = $row['service'];
        $counts[] = $row['count'];
    }
    
    return ['services' => $services, 'counts' => $counts];
}

// Fonction pour récupérer les agents les plus efficaces
function getTopAgents($pdo, $limit = 4) {
    $query = "SELECT u.id, u.nom, s.nom as service, COUNT(r.id) as count
              FROM utilisateurs u
              JOIN files_attente f ON u.id = f.agent_id
              JOIN reservations r ON f.id = r.file_attente_id
              JOIN services s ON f.service_id = s.id
              WHERE r.statut = 'traitée' AND u.role = 'agent' AND u.est_supprime = 0
              GROUP BY u.id
              ORDER BY count DESC
              LIMIT :limit";
    $stmt = $pdo->prepare($query);
    $stmt->bindValue(':limit', (int)$limit, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Fonction pour récupérer les agents avec la meilleure satisfaction
function getTopSatisfaction($pdo, $limit = 4) {
    $query = "SELECT u.id, u.nom, s.nom as service, AVG(n.note) as avg_note
              FROM utilisateurs u
              JOIN notes_service n ON u.id = n.agent_id
              JOIN services s ON n.service_id = s.id
              WHERE u.role = 'agent' AND u.est_supprime = 0
              GROUP BY u.id
              ORDER BY avg_note DESC
              LIMIT :limit";
    $stmt = $pdo->prepare($query);
    $stmt->bindValue(':limit', (int)$limit, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Fonction pour récupérer les activités récentes
function getRecentActivities($pdo, $limit = 4) {
    $query = "SELECT action, details, date_creation 
              FROM journal_actions 
              ORDER BY date_creation DESC 
              LIMIT :limit";
    $stmt = $pdo->prepare($query);
    $stmt->bindValue(':limit', (int)$limit, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Récupérer les données
try {
    $stats = getMainStats($pdo);
    $dailyActivity = getDailyActivity($pdo);
    $serviceDistribution = getServiceDistribution($pdo);
    $topAgents = getTopAgents($pdo);
    $topSatisfaction = getTopSatisfaction($pdo);
    $recentActivities = getRecentActivities($pdo);
} catch (PDOException $e) {
    die("Erreur de base de données : " . $e->getMessage());
}

// Préparer les données pour les graphiques
$activityChartData = json_encode([
    'labels' => $dailyActivity['labels'],
    'data' => $dailyActivity['data']
]);

$serviceChartData = json_encode([
    'labels' => $serviceDistribution['services'],
    'data' => $serviceDistribution['counts']
]);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>VODAHO - Analytique</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
     <style>
        :root {
            --primary: #6a11cb;
            --primary-light: rgba(106, 17, 203, 0.1);
            --secondary: #2575fc;
            --accent: #ff00cc;
            --text: #2c3e50;
            --text-light: #7f8c8d;
            --light: #f8f9fa;
            --dark: #16213e;
            --danger: #e74c3c;
            --success: #2ecc71;
            --warning: #f39c12;
            --info: #1abc9c;
            --border-radius: 12px;
            --card-shadow: 0 5px 15px rgba(0,0,0,0.05);
            --transition: all 0.3s ease;
            --btp-color: linear-gradient(135deg, #FF7E5F, #FEB47B);
            --commerce-color: linear-gradient(135deg, #6A11CB, #2575FC);
            --assurance-color: linear-gradient(135deg, #11998E, #38EF7D);
            --stylisme-color: linear-gradient(135deg, #FF00CC, #333399);
            --agro-color: linear-gradient(135deg, #FDC830, #F37335);
        }

        /* Dark Mode Variables */
        body.dark-mode {
            background-color: #121212;
            color: #f8f9fa;
            --light: #1e1e1e;
            --text: #f8f9fa;
            --text-light: #b0b0b0;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        body {
            background-color: var(--light);
            color: var(--text);
            transition: var(--transition);
        }

        .main-content {
            padding: 1.5rem;
            background: var(--light);
            transition: var(--transition);
            overflow-y: auto;
            margin-left: 290px;
        }

        .content-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
            background: white;
            padding: 1rem 1.5rem;
            border-radius: var(--border-radius);
            box-shadow: var(--card-shadow);
            transition: var(--transition);
        }

        .dark-mode .content-header {
            background: var(--dark);
        }

        .page-title h1 {
            font-size: 1.8rem;
            color: rgb(15, 190, 176);
            margin-bottom: 0.5rem;
            transition: var(--transition);
        }

        .dark-mode .page-title h1 {
            color: var(--secondary);
        }

        .page-title p {
            color: var(--text-light);
            font-size: 0.9rem;
            transition: var(--transition);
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
            color: rgb(15, 190, 176);
            transition: var(--transition);
        }

        .dark-mode .header-btn {
            background: rgba(255,255,255,0.1);
            color: white;
        }

        .header-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 10px rgba(0,0,0,0.1);
        }

        /* Analytics Dashboard */
        .analytics-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 1.5rem;
            margin-bottom: 1.5rem;
        }

        @media (max-width: 1200px) {
            .analytics-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (max-width: 768px) {
            .analytics-grid {
                grid-template-columns: 1fr;
            }
        }

        .stat-card {
            background: white;
            border-radius: var(--border-radius);
            padding: 1.5rem;
            box-shadow: var(--card-shadow);
            transition: var(--transition);
        }

        .dark-mode .stat-card {
            background: var(--dark);
        }

        .stat-card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1rem;
        }

        .stat-card-icon {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
        }

        .stat-card-icon.primary {
            background: var(--primary-light);
            color: var(--primary);
        }

        .stat-card-icon.success {
            background: rgba(46, 204, 113, 0.1);
            color: var(--success);
        }

        .stat-card-icon.warning {
            background: rgba(243, 156, 18, 0.1);
            color: var(--warning);
        }

        .stat-card-icon.danger {
            background: rgba(231, 76, 60, 0.1);
            color: var(--danger);
        }

        .stat-card-title {
            font-size: 0.9rem;
            color: var(--text-light);
            margin-bottom: 0.5rem;
        }

        .stat-card-value {
            font-size: 1.8rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
        }

        .stat-card-change {
            font-size: 0.9rem;
            display: flex;
            align-items: center;
            gap: 0.3rem;
        }

        .stat-card-change.positive {
            color: var(--success);
        }

        .stat-card-change.negative {
            color: var(--danger);
        }

        /* Charts Section */
        .charts-section {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 1.5rem;
            margin-bottom: 1.5rem;
        }

        @media (max-width: 1200px) {
            .charts-section {
                grid-template-columns: 1fr;
            }
        }

        .chart-card {
            background: white;
            border-radius: var(--border-radius);
            padding: 1.5rem;
            box-shadow: var(--card-shadow);
            transition: var(--transition);
        }

        .dark-mode .chart-card {
            background: var(--dark);
        }

        .chart-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
        }

        .chart-title {
            font-size: 1.2rem;
            font-weight: 600;
        }

        .chart-period-selector {
            display: flex;
            gap: 0.5rem;
        }

        .period-btn {
            padding: 0.5rem 1rem;
            border: none;
            border-radius: 20px;
            background: none;
            cursor: pointer;
            font-size: 0.8rem;
            transition: var(--transition);
        }

        .period-btn.active {
            background: rgb(15, 190, 176);
            color: white;
        }

        .chart-container {
            position: relative;
            height: 300px;
            width: 100%;
        }

        /* Top Agents Section */
        .top-agents-section {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1.5rem;
            margin-bottom: 1.5rem;
        }

        @media (max-width: 1200px) {
            .top-agents-section {
                grid-template-columns: 1fr;
            }
        }

        .agents-card {
            background: white;
            border-radius: var(--border-radius);
            padding: 1.5rem;
            box-shadow: var(--card-shadow);
            transition: var(--transition);
        }

        .dark-mode .agents-card {
            background: var(--dark);
        }

        .agents-card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
        }

        .agents-card-title {
            font-size: 1.2rem;
            font-weight: 600;
        }

        .agent-item {
            display: flex;
            align-items: center;
            padding: 1rem 0;
            border-bottom: 1px solid #eee;
        }

        .dark-mode .agent-item {
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }

        .agent-item:last-child {
            border-bottom: none;
        }

        .agent-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: var(--primary-light);
            display: flex;
            align-items: center;
            justify-content: center;
            color: rgb(15, 190, 176);
            font-weight: bold;
            margin-right: 1rem;
        }

        .agent-info {
            flex: 1;
        }

        .agent-name {
            font-weight: 500;
            margin-bottom: 0.2rem;
        }

        .agent-agency {
            font-size: 0.8rem;
            color: var(--text-light);
        }

        .agent-stats {
            text-align: right;
        }

        .agent-value {
            font-weight: 600;
            margin-bottom: 0.2rem;
        }

        .agent-change {
            font-size: 0.8rem;
            display: flex;
            align-items: center;
            justify-content: flex-end;
            gap: 0.3rem;
        }

        .agent-change.positive {
            color: var(--success);
        }

        .agent-change.negative {
            color: var(--danger);
        }

        /* Recent Activity */
        .activity-card {
            background: white;
            border-radius: var(--border-radius);
            padding: 1.5rem;
            box-shadow: var(--card-shadow);
            transition: var(--transition);
        }

        .dark-mode .activity-card {
            background: var(--dark);
        }

        .activity-card-header {
            margin-bottom: 1.5rem;
        }

        .activity-card-title {
            font-size: 1.2rem;
            font-weight: 600;
        }

        .activity-item {
            display: flex;
            padding: 1rem 0;
            border-bottom: 1px solid #eee;
        }

        .dark-mode .activity-item {
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }

        .activity-item:last-child {
            border-bottom: none;
        }

        .activity-icon {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: var(--primary-light);
            display: flex;
            align-items: center;
            justify-content: center;
            color: rgb(15, 190, 176);
            margin-right: 1rem;
            flex-shrink: 0;
        }

        .activity-info {
            flex: 1;
        }

        .activity-description {
            margin-bottom: 0.3rem;
        }

        .activity-time {
            font-size: 0.8rem;
            color: var(--text-light);
        }

        /* Responsive */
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
        }

        @media (max-width: 576px) {
            .main-content {
                padding: 1rem;
            }
            
            .chart-period-selector {
                flex-wrap: wrap;
                justify-content: flex-end;
            }
        }
    </style>
</head>
<body>
    <!-- Main Content -->
    <main class="main-content">
        <div class="content-header">
            <div class="page-title">
                <h1>Tableau de bord analytique</h1>
                <p>Statistiques et performances du système de file d'attente</p>
            </div>
            <div class="header-actions">
                <!-- <button class="header-btn notification-btn">
                    <i class="fas fa-bell"></i>
                    <span class="notification-badge">3</span>
                </button> -->
                <button class="header-btn">
                    <i class="fas fa-question-circle"></i>
                </button>
                <button class="header-btn" id="themeToggle">
                    <i class="fas fa-moon"></i>
                </button>
            </div>
        </div>

        <!-- Stats Overview -->
        <div class="analytics-grid">
            <div class="stat-card">
                <div class="stat-card-header">
                    <div>
                        <div class="stat-card-title">Clients servis</div>
                        <div class="stat-card-value"><?= $stats['clients_servis'] ?></div>
                        <div class="stat-card-change positive">
                            <i class="fas fa-arrow-up"></i> 12% vs semaine dernière
                        </div>
                    </div>
                    <div class="stat-card-icon primary">
                        <i class="fas fa-users"></i>
                    </div>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-card-header">
                    <div>
                        <div class="stat-card-title">Temps d'attente moyen</div>
                        <div class="stat-card-value"><?= $stats['temps_attente_moyen'] ?> min</div>
                        <div class="stat-card-change negative">
                            <i class="fas fa-arrow-down"></i> 5% vs semaine dernière
                        </div>
                    </div>
                    <div class="stat-card-icon warning">
                        <i class="fas fa-clock"></i>
                    </div>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-card-header">
                    <div>
                        <div class="stat-card-title">Taux de satisfaction</div>
                        <div class="stat-card-value"><?= $stats['taux_satisfaction'] ?>%</div>
                        <div class="stat-card-change positive">
                            <i class="fas fa-arrow-up"></i> 3% vs semaine dernière
                        </div>
                    </div>
                    <div class="stat-card-icon success">
                        <i class="fas fa-smile"></i>
                    </div>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-card-header">
                    <div>
                        <div class="stat-card-title">Agents actifs</div>
                        <div class="stat-card-value"><?= $stats['agents_actifs'] ?></div>
                        <div class="stat-card-change">
                            <i class="fas fa-equals"></i> stable
                        </div>
                    </div>
                    <div class="stat-card-icon danger">
                        <i class="fas fa-user-tie"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Charts Section -->
        <div class="charts-section">
            <div class="chart-card">
                <div class="chart-header">
                    <h3 class="chart-title">Activité des clients par jour</h3>
                    <div class="chart-period-selector">
                        <button class="period-btn active">7j</button>
                        <button class="period-btn">30j</button>
                        <button class="period-btn">90j</button>
                    </div>
                </div>
                <div class="chart-container">
                    <canvas id="activityChart"></canvas>
                </div>
            </div>
            
            <div class="chart-card">
                <div class="chart-header">
                    <h3 class="chart-title">Répartition par service</h3>
                </div>
                <div class="chart-container">
                    <canvas id="serviceChart"></canvas>
                </div>
            </div>
        </div>

        <!-- Top Agents Section -->
        <div class="top-agents-section">
            <div class="agents-card">
                <div class="agents-card-header">
                    <h3 class="agents-card-title">Agents les plus efficaces</h3>
                </div>
                
                <?php foreach ($topAgents as $agent): ?>
                <div class="agent-item">
                    <div class="agent-avatar"><?= getInitials($agent['nom']) ?></div>
                    <div class="agent-info">
                        <div class="agent-name"><?= $agent['nom'] ?></div>
                        <div class="agent-agency"><?= $agent['service'] ?></div>
                    </div>
                    <div class="agent-stats">
                        <div class="agent-value"><?= $agent['count'] ?> clients</div>
                        <div class="agent-change positive">
                            <i class="fas fa-arrow-up"></i> 15%
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            
            <div class="agents-card">
                <div class="agents-card-header">
                    <h3 class="agents-card-title">Meilleure satisfaction client</h3>
                </div>
                
                <?php foreach ($topSatisfaction as $agent): ?>
                <div class="agent-item">
                    <div class="agent-avatar"><?= getInitials($agent['nom']) ?></div>
                    <div class="agent-info">
                        <div class="agent-name"><?= $agent['nom'] ?></div>
                        <div class="agent-agency"><?= $agent['service'] ?></div>
                    </div>
                    <div class="agent-stats">
                        <div class="agent-value"><?= round(($agent['avg_note'] / 5) * 100) ?>%</div>
                        <div class="agent-change positive">
                            <i class="fas fa-arrow-up"></i> 5%
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Recent Activity -->
        <div class="activity-card">
            <div class="activity-card-header">
                <h3 class="activity-card-title">Activité récente</h3>
            </div>
            
            <?php foreach ($recentActivities as $activity): 
                $icon = getActivityIcon($activity['action']);
                $timeAgo = timeAgo($activity['date_creation']);
            ?>
            <div class="activity-item">
                <div class="activity-icon">
                    <i class="fas fa-<?= $icon ?>"></i>
                </div>
                <div class="activity-info">
                    <div class="activity-description">
                        <strong><?= $activity['action'] ?></strong> - <?= $activity['details'] ?>
                    </div>
                    <div class="activity-time"><?= $timeAgo ?></div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </main>

    <script>
        // Données des graphiques
        const activityData = <?= $activityChartData ?>;
        const serviceData = <?= $serviceChartData ?>;
        
        // Gestion du thème sombre/clair
        const themeToggle = document.getElementById('themeToggle');
        themeToggle.addEventListener('click', function() {
            document.body.classList.toggle('dark-mode');
            if (document.body.classList.contains('dark-mode')) {
                themeToggle.innerHTML = '<i class="fas fa-sun"></i>';
                localStorage.setItem('darkMode', 'enabled');
                updateChartsForDarkMode();
            } else {
                themeToggle.innerHTML = '<i class="fas fa-moon"></i>';
                localStorage.setItem('darkMode', 'disabled');
                updateChartsForLightMode();
            }
        });

        // Vérifier la préférence de thème au chargement
        if (localStorage.getItem('darkMode') === 'enabled') {
            document.body.classList.add('dark-mode');
            themeToggle.innerHTML = '<i class="fas fa-sun"></i>';
        }

        // Initialisation des graphiques
        let activityChart, serviceChart;

        function initCharts() {
            // Graphique d'activité
            const activityCtx = document.getElementById('activityChart').getContext('2d');
            activityChart = new Chart(activityCtx, {
                type: 'line',
                data: {
                    labels: activityData.labels,
                    datasets: [{
                        label: 'Clients servis',
                        data: activityData.data,
                        borderColor: '#6a11cb',
                        backgroundColor: 'rgba(106, 17, 203, 0.1)',
                        borderWidth: 2,
                        tension: 0.4,
                        fill: true
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'top',
                            labels: {
                                color: document.body.classList.contains('dark-mode') ? '#f8f9fa' : '#2c3e50'
                            }
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: {
                                color: document.body.classList.contains('dark-mode') ? '#b0b0b0' : '#7f8c8d'
                            },
                            grid: {
                                color: document.body.classList.contains('dark-mode') ? 'rgba(255,255,255,0.1)' : 'rgba(0,0,0,0.05)'
                            }
                        },
                        x: {
                            ticks: {
                                color: document.body.classList.contains('dark-mode') ? '#b0b0b0' : '#7f8c8d'
                            },
                            grid: {
                                color: document.body.classList.contains('dark-mode') ? 'rgba(255,255,255,0.1)' : 'rgba(0,0,0,0.05)'
                            }
                        }
                    }
                }
            });

            // Graphique de répartition par service
            const serviceCtx = document.getElementById('serviceChart').getContext('2d');
            serviceChart = new Chart(serviceCtx, {
                type: 'doughnut',
                data: {
                    labels: serviceData.labels,
                    datasets: [{
                        data: serviceData.data,
                        backgroundColor: [
                            '#F37335',
                            '#FF7E5F',
                            '#6A11CB',
                            '#11998E',
                            '#FF00CC'
                        ],
                        borderWidth: 0
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'right',
                            labels: {
                                color: document.body.classList.contains('dark-mode') ? '#f8f9fa' : '#2c3e50'
                            }
                        }
                    },
                    cutout: '70%'
                }
            });
        }

        // Mise à jour des graphiques pour le mode sombre
        function updateChartsForDarkMode() {
            if (activityChart) {
                activityChart.options.plugins.legend.labels.color = '#f8f9fa';
                activityChart.options.scales.y.ticks.color = '#b0b0b0';
                activityChart.options.scales.y.grid.color = 'rgba(255,255,255,0.1)';
                activityChart.options.scales.x.ticks.color = '#b0b0b0';
                activityChart.options.scales.x.grid.color = 'rgba(255,255,255,0.1)';
                activityChart.update();
            }
            
            if (serviceChart) {
                serviceChart.options.plugins.legend.labels.color = '#f8f9fa';
                serviceChart.update();
            }
        }

        // Mise à jour des graphiques pour le mode clair
        function updateChartsForLightMode() {
            if (activityChart) {
                activityChart.options.plugins.legend.labels.color = '#2c3e50';
                activityChart.options.scales.y.ticks.color = '#7f8c8d';
                activityChart.options.scales.y.grid.color = 'rgba(0,0,0,0.05)';
                activityChart.options.scales.x.ticks.color = '#7f8c8d';
                activityChart.options.scales.x.grid.color = 'rgba(0,0,0,0.05)';
                activityChart.update();
            }
            
            if (serviceChart) {
                serviceChart.options.plugins.legend.labels.color = '#2c3e50';
                serviceChart.update();
            }
        }

        // Gestion des périodes pour le graphique
        document.querySelectorAll('.period-btn').forEach(btn => {
            btn.addEventListener('click', function() {
                document.querySelector('.period-btn.active').classList.remove('active');
                this.classList.add('active');
                
                // Simuler le changement de données selon la période sélectionnée
                const period = this.textContent;
                let labels, data;
                
                if (period === '7j') {
                    fetchDailyActivity(7);
                } else if (period === '30j') {
                    fetchDailyActivity(30);
                } else if (period === '90j') {
                    fetchDailyActivity(90);
                }
            });
        });

        // Fonction pour charger les données d'activité
        function fetchDailyActivity(days) {
            fetch(`api/get_daily_activity.php?days=${days}`)
                .then(response => response.json())
                .then(data => {
                    activityChart.data.labels = data.labels;
                    activityChart.data.datasets[0].data = data.data;
                    activityChart.update();
                });
        }

        // Initialiser les graphiques lorsque la page est chargée
        window.addEventListener('DOMContentLoaded', initCharts);
    </script>
</body>
</html>

<?php
// Fonction utilitaire pour obtenir les initiales d'un nom
function getInitials($name) {
    $parts = explode(' ', $name);
    $initials = '';
    foreach ($parts as $part) {
        $initials .= strtoupper(substr($part, 0, 1));
    }
    return substr($initials, 0, 2);
}

// Fonction utilitaire pour obtenir l'icône appropriée pour une activité
function getActivityIcon($action) {
    $icons = [
        'Nouvel agent' => 'user-plus',
        'Record journalier' => 'chart-line',
        'Problème résolu' => 'exclamation-triangle',
        'Maintenance programmée' => 'calendar-alt'
    ];
    
    foreach ($icons as $key => $icon) {
        if (strpos($action, $key) !== false) {
            return $icon;
        }
    }
    
    return 'info-circle';
}

// Fonction utilitaire pour afficher "il y a X temps"
function timeAgo($datetime) {
    $time = strtotime($datetime);
    $timeDiff = time() - $time;
    
    if ($timeDiff < 60) {
        return 'Il y a quelques secondes';
    } elseif ($timeDiff < 3600) {
        $mins = floor($timeDiff / 60);
        return "Il y a $mins minute" . ($mins > 1 ? 's' : '');
    } elseif ($timeDiff < 86400) {
        $hours = floor($timeDiff / 3600);
        return "Il y a $hours heure" . ($hours > 1 ? 's' : '');
    } elseif ($timeDiff < 2592000) {
        $days = floor($timeDiff / 86400);
        return "Il y a $days jour" . ($days > 1 ? 's' : '');
    } else {
        return date('d/m/Y H:i', $time);
    }
}
?>