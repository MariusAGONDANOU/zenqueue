<?php

require_once '../database.php'; // Fichier de configuration pour la connexion à la base de données

// Récupérer l'ID de l'agent connecté (à adapter selon votre système d'authentification)
session_start();
$agent_id = $_SESSION['user_id'] ?? null;

if (!$agent_id) {
    die("Accès non autorisé");
}

// Fonctions pour récupérer les données statistiques
function getAgentStats($pdo, $agent_id) {
    $stats = [];
    
    // Clients servis
    $query = "SELECT COUNT(*) as count FROM reservations r 
              JOIN files_attente f ON r.file_attente_id = f.id 
              WHERE f.agent_id = ? AND r.statut = 'traitée'";
    $stmt = $pdo->prepare($query);
    $stmt->execute([$agent_id]);
    $stats['clients_servis'] = $stmt->fetchColumn();

    // Temps d'attente moyen
    $query = "SELECT AVG(temps_attente) as avg FROM reservations r 
              JOIN files_attente f ON r.file_attente_id = f.id 
              WHERE f.agent_id = ? AND r.statut = 'traitée'";
    $stmt = $pdo->prepare($query);
    $stmt->execute([$agent_id]);
    $stats['temps_attente_moyen'] = round($stmt->fetchColumn(), 0);

    // Taux de satisfaction
    $query = "SELECT AVG(note) as avg FROM notes_service WHERE agent_id = ?";
    $stmt = $pdo->prepare($query);
    $stmt->execute([$agent_id]);
    $stats['taux_satisfaction'] = round(($stmt->fetchColumn() / 5) * 100, 0);

    return $stats;
}

function getDailyActivity($pdo, $agent_id, $days = 30) {
    $endDate = date('Y-m-d');
    $startDate = date('Y-m-d', strtotime("-$days days"));
    
    $query = "SELECT DATE(r.date_creation) as day, COUNT(*) as count 
              FROM reservations r 
              JOIN files_attente f ON r.file_attente_id = f.id 
              WHERE f.agent_id = ? AND r.date_creation BETWEEN ? AND ? 
              GROUP BY DATE(r.date_creation) 
              ORDER BY day";
    $stmt = $pdo->prepare($query);
    $stmt->execute([$agent_id, $startDate, $endDate]);
    
    $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Créer un tableau complet pour tous les jours
    $data = [];
    $labels = [];
    $currentDate = new DateTime($startDate);
    $endDateObj = new DateTime($endDate);
    
    while ($currentDate <= $endDateObj) {
        $day = $currentDate->format('Y-m-d');
        $dayLabel = $currentDate->format('j M');
        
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

function getServiceDistribution($pdo, $agent_id) {
    $query = "SELECT s.nom as service, COUNT(r.id) as count 
              FROM reservations r
              JOIN files_attente f ON r.file_attente_id = f.id
              JOIN services s ON f.service_id = s.id
              WHERE f.agent_id = ? AND r.statut = 'traitée'
              GROUP BY s.nom";
    $stmt = $pdo->prepare($query);
    $stmt->execute([$agent_id]);
    
    $services = [];
    $counts = [];
    
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $services[] = $row['service'];
        $counts[] = $row['count'];
    }
    
    return ['services' => $services, 'counts' => $counts];
}

function getAgentPerformance($pdo, $agent_id) {
    $query = "SELECT 
                u.nom as agent,
                COUNT(r.id) as clients_traites,
                AVG(r.temps_attente) as temps_moyen,
                (SELECT AVG(note) FROM notes_service WHERE agent_id = u.id) as satisfaction
              FROM utilisateurs u
              JOIN files_attente f ON u.id = f.agent_id
              JOIN reservations r ON f.id = r.file_attente_id
              WHERE u.role = 'agent' AND u.est_supprime = 0
              GROUP BY u.id
              ORDER BY clients_traites DESC";
    $stmt = $pdo->query($query);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Récupérer les données
try {
    $stats = getAgentStats($pdo, $agent_id);
    $dailyActivity = getDailyActivity($pdo, $agent_id);
    $serviceDistribution = getServiceDistribution($pdo, $agent_id);
    $performanceData = getAgentPerformance($pdo, $agent_id);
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
    <title>VODAHO - Statistiques</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
     <style>
        /* Réutilisez vos variables CSS existantes */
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
            font-family: 'Poppins', sans-serif;
        }

        body {
            background-color: #f5f7fa;
            color: var(--text);
        }

        body.dark-mode {
            background-color: #121212;
            color: #f8f9fa;
            --light: #1e1e1e;
            --text: #f8f9fa;
        }

        /* Contenu principal */
        .content-container {
            background: white;
            border-radius: var(--border-radius);
            padding: 1.5rem;
            box-shadow: var(--card-shadow);
            margin-bottom: 1.5rem;
            
        }
        


        /* En-tête */
        .content-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
            background: var(--agro-color);
            padding: 1rem 1.5rem;
            border-radius: var(--border-radius);
            box-shadow: var(--card-shadow);
            transition: var(--transition);
        }

        .dark-mode .content-header {
            background: var(--dark);
            box-shadow: 0 5px 15px rgba(0,0,0,1);
        }

        .page-title h1 {
            font-size: 1.8rem;
            color: white;
            margin-bottom: 0.5rem;
        }

        .page-title p {
            color: white;
            font-size: 0.9rem;
        }

        /* Filtres statistiques */
        .stats-filters {
            display: flex;
            gap: 1rem;
            margin-bottom: 1.5rem;
            flex-wrap: wrap;
        }

        .filter-group {
            flex: 1;
            min-width: 200px;
        }

        .filter-label {
            display: block;
            margin-bottom: 0.5rem;
            color: var(--text-light);
            font-size: 0.9rem;
        }

        .filter-select, .filter-input {
            width: 100%;
            padding: 0.8rem;
            border: 1px solid #ddd;
            border-radius: var(--border-radius);
            background: white;
            transition: var(--transition);
        }

        .dark-mode .filter-select, 
        .dark-mode .filter-input {
            background: rgba(255,255,255,0.1);
            border-color: rgba(255,255,255,0.2);
            color: white;
            box-shadow: 0 5px 15px rgba(0,0,0,1);
        }

        .apply-filters {
            background: var(--agro-color);
            color: white;
            border: none;
            padding: 0.8rem 1.5rem;
            border-radius: var(--border-radius);
            cursor: pointer;
            transition: var(--transition);
            align-self: flex-end;
        }

        .apply-filters:hover {
            opacity: 0.9;
        }

        /* Cartes de statistiques */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
            gap: 1.5rem;
            margin-bottom: 1.5rem;
        }

        .stat-card {
            background: white;
            border-radius: var(--border-radius);
            box-shadow: var(--card-shadow);
            padding: 1.5rem;
            transition: var(--transition);
        }

        .dark-mode .stat-card {
            background: var(--dark);
            box-shadow: 0 5px 15px rgba(0,0,0,1);
        }

        .stat-card h3 {
            font-size: 1rem;
            color: var(--text-light);
            margin-bottom: 1rem;
        }

        .stat-value {
            font-size: 2rem;
            font-weight: bold;
            color: var(--primary);
            margin-bottom: 0.5rem;
        }

        .stat-change {
            display: flex;
            align-items: center;
            font-size: 0.9rem;
        }

        .change-up {
            color: var(--success);
        }

        .change-down {
            color: var(--danger);
        }

        /* Graphiques */
        .charts-container {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1.5rem;
            margin-bottom: 1.5rem;
        }

        @media (max-width: 900px) {
            .charts-container {
                grid-template-columns: 1fr;
            }
        }

        .chart-card {
            background: white;
            border-radius: var(--border-radius);
            box-shadow: var(--card-shadow);
            padding: 1.5rem;
            transition: var(--transition);
        }

        .dark-mode .chart-card {
            background: var(--dark);
            box-shadow: 0 5px 15px rgba(0,0,0,1);
        }

        .chart-card h2 {
            font-size: 1.2rem;
            margin-bottom: 1rem;
            color: var(--primary);
        }

        .chart-container {
            position: relative;
            height: 300px;
            width: 100%;
        }

        /* Tableau des performances */
        .performance-table {
            background: white;
            border-radius: var(--border-radius);
            box-shadow: var(--card-shadow);
            overflow: hidden;
            transition: var(--transition);
        }

        .dark-mode .performance-table {
            background: var(--dark);
            box-shadow: 0 5px 15px rgba(0,0,0,1);
        }

        .table-header {
            padding: 1rem 1.5rem;
            background: var(--agro-color);
            color: white;
        }

        .table-header h2 {
            font-size: 1.3rem;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th, td {
            padding: 1rem 1.5rem;
            text-align: left;
        }

        th {
            background: var(--light);
            color: var(--text-light);
            font-weight: 500;
            font-size: 0.9rem;
        }

        .dark-mode th {
            background: rgba(255,255,255,0.05);
        }

        td {
            border-bottom: 1px solid #eee;
        }

        .dark-mode td {
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }

        .badge {
            display: inline-block;
            padding: 0.3rem 0.6rem;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 500;
        }

        .badge-success {
            background: #d4edda;
            color: #155724;
        }

        .badge-warning {
            background: #fff3cd;
            color: #856404;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .content-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 1rem;
            }
            
            .stats-filters {
                flex-direction: column;
            }
        }
        .dark-mode .header-btn {
            background: var(--dark);
            box-shadow: 0 2px 8px rgba(0,0,0,1)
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
         .dark-mode .content-container {
            background: var(--dark);
            box-shadow: 0 5px 15px rgba(0,0,0,1);
        }
         /* Layout */
        .app-container {
            display: flex;
            min-height: 100vh;
        }

        .main-content {
            flex: 1;
            padding: 2rem;
            margin-left: 280px;
            background: var(--light);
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
                        <h1>Tableau de bord statistique</h1>
                        <p><?= htmlspecialchars($_SESSION['user_nom'] ?? 'Agent') ?> - Analyse des performances</p>
                    </div>
                    <div class="header-actions">
                        <button class="header-btn">
                            <i class="fas fa-download"></i>
                        </button>
                        <button class="header-btn">
                            <i class="fas fa-print"></i>
                        </button>
                        <button class="header-btn" id="themeToggle" title="Changer de thème">
                            <i class="fas fa-moon"></i>
                        </button>
                    </div>
                </div>

                <!-- Filtres -->
                <div class="stats-filters">
                    <div class="filter-group">
                        <label class="filter-label">Période</label>
                        <select class="filter-select" id="periodSelect">
                            <option value="7">7 derniers jours</option>
                            <option value="30" selected>30 derniers jours</option>
                            <option value="90">3 derniers mois</option>
                            <option value="365">Cette année</option>
                        </select>
                    </div>
                    <div class="filter-group">
                        <label class="filter-label">Service</label>
                        <select class="filter-select" id="serviceSelect">
                            <option value="0">Tous les services</option>
                            <?php foreach ($serviceDistribution['services'] as $service): ?>
                                <option value="<?= htmlspecialchars($service) ?>"><?= htmlspecialchars($service) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <button class="apply-filters" id="applyFilters">Appliquer</button>
                </div>

                <!-- Cartes de stats -->
                <div class="stats-grid">
                    <div class="stat-card">
                        <h3>Clients traités</h3>
                        <div class="stat-value"><?= $stats['clients_servis'] ?></div>
                        <div class="stat-change change-up">
                            <i class="fas fa-arrow-up"></i> 12% vs période précédente
                        </div>
                    </div>
                    <div class="stat-card">
                        <h3>Temps d'attente moyen</h3>
                        <div class="stat-value"><?= $stats['temps_attente_moyen'] ?> min</div>
                        <div class="stat-change change-down">
                            <i class="fas fa-arrow-down"></i> 8% vs période précédente
                        </div>
                    </div>
                    <div class="stat-card">
                        <h3>Taux de satisfaction</h3>
                        <div class="stat-value"><?= $stats['taux_satisfaction'] ?>%</div>
                        <div class="stat-change change-up">
                            <i class="fas fa-arrow-up"></i> 3% vs période précédente
                        </div>
                    </div>
                </div>

                <!-- Graphiques -->
                <div class="charts-container">
                    <div class="chart-card">
                        <h2>Activité quotidienne</h2>
                        <div class="chart-container">
                            <canvas id="dailyActivityChart"></canvas>
                        </div>
                    </div>
                    <div class="chart-card">
                        <h2>Répartition par service</h2>
                        <div class="chart-container">
                            <canvas id="serviceDistributionChart"></canvas>
                        </div>
                    </div>
                </div>

                <!-- Tableau des performances -->
                <div class="performance-table">
                    <div class="table-header">
                        <h2><i class="fas fa-chart-line"></i> Performance des agents</h2>
                    </div>
                    <table>
                        <thead>
                            <tr>
                                <th>Agent</th>
                                <th>Clients traités</th>
                                <th>Temps moyen</th>
                                <th>Satisfaction</th>
                                <th>Performance</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($performanceData as $agent): 
                                $performance = '';
                                $badgeClass = '';
                                
                                if ($agent['clients_traites'] > 30 && $agent['satisfaction'] > 4) {
                                    $performance = 'Excellent';
                                    $badgeClass = 'badge-success';
                                } elseif ($agent['clients_traites'] > 20 && $agent['satisfaction'] > 3) {
                                    $performance = 'Bon';
                                    $badgeClass = 'badge-success';
                                } elseif ($agent['clients_traites'] > 10) {
                                    $performance = 'Moyen';
                                    $badgeClass = 'badge-warning';
                                } else {
                                    $performance = 'À améliorer';
                                    $badgeClass = 'badge-warning';
                                }
                            ?>
                            <tr <?= ($agent['agent'] == $_SESSION['user_nom']) ? 'style="background-color: rgba(106, 17, 203, 0.1);"' : '' ?>>
                                <td><?= htmlspecialchars($agent['agent']) ?></td>
                                <td><?= $agent['clients_traites'] ?></td>
                                <td><?= round($agent['temps_moyen']) ?> min</td>
                                <td><?= round(($agent['satisfaction'] / 5) * 100) ?>%</td>
                                <td><span class="badge <?= $badgeClass ?>"><?= $performance ?></span></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>

    <script>
        // Données des graphiques
        const activityData = <?= $activityChartData ?>;
        const serviceData = <?= $serviceChartData ?>;
        
        // Initialisation des graphiques
        let dailyActivityChart, serviceDistributionChart;

        function initCharts() {
            // Graphique d'activité quotidienne
            const dailyCtx = document.getElementById('dailyActivityChart').getContext('2d');
            dailyActivityChart = new Chart(dailyCtx, {
                type: 'line',
                data: {
                    labels: activityData.labels,
                    datasets: [{
                        label: 'Clients servis',
                        data: activityData.data,
                        borderColor: '#6a11cb',
                        backgroundColor: 'rgba(106, 17, 203, 0.1)',
                        tension: 0.3,
                        fill: true
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'top',
                        },
                        tooltip: {
                            mode: 'index',
                            intersect: false,
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true
                        }
                    }
                }
            });

            // Graphique de répartition par service
            const serviceCtx = document.getElementById('serviceDistributionChart').getContext('2d');
            serviceDistributionChart = new Chart(serviceCtx, {
                type: 'doughnut',
                data: {
                    labels: serviceData.labels,
                    datasets: [{
                        data: serviceData.data,
                        backgroundColor: [
                            'rgba(106, 17, 203, 0.7)',
                            'rgba(37, 117, 252, 0.7)',
                            'rgba(252, 186, 3, 0.7)',
                            'rgba(46, 204, 113, 0.7)'
                        ],
                        borderColor: [
                            'rgba(106, 17, 203, 1)',
                            'rgba(37, 117, 252, 1)',
                            'rgba(252, 186, 3, 1)',
                            'rgba(46, 204, 113, 1)'
                        ],
                        borderWidth: 1
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'right',
                        },
                        tooltip: {
                            callbacks: {
                                label: function(context) {
                                    const label = context.label || '';
                                    const value = context.raw || 0;
                                    const total = context.dataset.data.reduce((a, b) => a + b, 0);
                                    const percentage = Math.round((value / total) * 100);
                                    return `${label}: ${value} (${percentage}%)`;
                                }
                            }
                        }
                    }
                }
            });
        }

        // Gestion du thème sombre/clair
        const themeToggle = document.getElementById('themeToggle');
        themeToggle.addEventListener('click', function() {
            document.body.classList.toggle('dark-mode');
            if (document.body.classList.contains('dark-mode')) {
                themeToggle.innerHTML = '<i class="fas fa-sun"></i>';
                themeToggle.title = 'Thème clair';
                localStorage.setItem('darkMode', 'enabled');
            } else {
                themeToggle.innerHTML = '<i class="fas fa-moon"></i>';
                themeToggle.title = 'Thème sombre';
                localStorage.setItem('darkMode', 'disabled');
            }
            
            // Re-créer les graphiques pour appliquer le nouveau thème
            dailyActivityChart.destroy();
            serviceDistributionChart.destroy();
            initCharts();
        });

        // Vérifier la préférence de thème au chargement
        if (localStorage.getItem('darkMode') === 'enabled') {
            document.body.classList.add('dark-mode');
            themeToggle.innerHTML = '<i class="fas fa-sun"></i>';
            themeToggle.title = 'Thème clair';
        }

        // Gestion des filtres
        document.getElementById('applyFilters').addEventListener('click', function() {
            const period = document.getElementById('periodSelect').value;
            const service = document.getElementById('serviceSelect').value;
            
            // Ici, vous feriez une requête AJAX pour récupérer les données filtrées
            fetch(`agent/stats.php?agent_id=<?= $agent_id ?>&days=${period}&service=${encodeURIComponent(service)}`)
                .then(response => response.json())
                .then(data => {
                    // Mettre à jour les graphiques avec les nouvelles données
                    dailyActivityChart.data.labels = data.activity.labels;
                    dailyActivityChart.data.datasets[0].data = data.activity.data;
                    dailyActivityChart.update();
                    
                    serviceDistributionChart.data.labels = data.services.labels;
                    serviceDistributionChart.data.datasets[0].data = data.services.counts;
                    serviceDistributionChart.update();
                    
                    // Mettre à jour les cartes de stats
                    document.querySelectorAll('.stat-value')[0].textContent = data.stats.clients_servis;
                    document.querySelectorAll('.stat-value')[1].textContent = data.stats.temps_attente_moyen + ' min';
                    document.querySelectorAll('.stat-value')[2].textContent = data.stats.taux_satisfaction + '%';
                });
        });

        // Initialiser les graphiques au chargement
        window.addEventListener('DOMContentLoaded', initCharts);
    </script>
</body>
</html>