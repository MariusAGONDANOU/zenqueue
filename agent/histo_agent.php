<?php

session_start();
require_once '../database.php';

// Vérifier que l'utilisateur est un agent connecté
if (!isset($_SESSION['user_id'])) {
    header('Location: ../connexion.php');
    exit();
}

// Récupérer les infos de l'agent
$stmt = $pdo->prepare("SELECT * FROM utilisateurs WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$agent = $stmt->fetch();

// Récupérer la liste des agents pour le filtre
$agents = $pdo->query("SELECT id, nom FROM utilisateurs WHERE role = 'agent' AND est_supprime = 0")->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>VODAHO - Historique Agent</title>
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
            font-family:  'Poppins', sans-serif;;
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


        /* En-tête */
        .content-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
        }

        .page-title h1 {
            font-size: 1.8rem;
            color: var(--primary);
            margin-bottom: 0.5rem;
        }

        .page-title p {
            color: var(--text-light);
            font-size: 0.9rem;
        }

        /* Filtres */
        .agent-filters {
            display: flex;
            gap: 1rem;
            margin-bottom: 2rem;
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
        }

        .apply-filters {
            background: var(--agro-color);
            color: white;
            border: none;
            padding: 0.8rem 1.5rem;
            border-radius: var(--border-radius);
            cursor: pointer;
            align-self: flex-end;
        }

        /* Carte agent */
        .agent-card {
            background: white;
            border-radius: var(--border-radius);
            box-shadow: var(--card-shadow);
            padding: 1.5rem;
            margin-bottom: 2rem;
            display: flex;
            align-items: center;
            gap: 1.5rem;
        }
        .dark-mode .agent-card {
            background: var(--dark);
            box-shadow: 0 5px 15px rgba(0,0,0,1);
        }

        .agent-avatar {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            background: linear-gradient(135deg, #FDC830, #F37335);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.8rem;
            font-weight: bold;
        }

        .agent-info h2 {
            font-size: 1.4rem;
            margin-bottom: 0.5rem;
        }

        .agent-meta {
            display: flex;
            gap: 1.5rem;
            color: var(--text-light);
            font-size: 0.9rem;
        }

        .agent-stats {
            display: flex;
            gap: 1.5rem;
            margin-top: 1rem;
        }

        .stat-item {
            text-align: center;
        }

        .stat-value {
            font-size: 1.5rem;
            font-weight: bold;
            color: var(--primary);
        }

        .stat-label {
            font-size: 0.8rem;
            color: var(--text-light);
        }

        /* Historique */
        .history-container {
            background: white;
            border-radius: var(--border-radius);
            box-shadow: var(--card-shadow);
            overflow: hidden;
        }

        .dark-mode .history-container {
            background: var(--dark);
            box-shadow: 0 5px 15px rgba(0,0,0,1);
        }
        .history-header {
            padding: 1rem 1.5rem;
            background: var(--agro-color);
            color: white;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .history-header h2 {
            font-size: 1.3rem;
        }

        .history-actions {
            display: flex;
            gap: 0.5rem;
        }

        .history-btn {
            background: rgba(255,255,255,0.2);
            color: white;
            border: none;
            padding: 0.5rem 1rem;
            border-radius: 20px;
            cursor: pointer;
            font-size: 0.8rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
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
            position: sticky;
            top: 0;
        }

        td {
            border-bottom: 1px solid #eee;
        }

        .client-cell {
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .client-avatar {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            background: #eee;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            color: var(--secondary);
        }

        .status-badge {
            display: inline-block;
            padding: 0.3rem 0.8rem;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 500;
        }

        .status-completed {
            background: #d4edda;
            color: #155724;
        }

        .status-cancelled {
            background: #f8d7da;
            color: #721c24;
        }

        .status-transferred {
            background: #fff3cd;
            color: #856404;
        }

        .pagination {
            display: flex;
            justify-content: center;
            padding: 1.5rem;
            background: white;
            border-top: 1px solid #eee;
        }

        .pagination-btn {
            padding: 0.5rem 1rem;
            margin: 0 0.3rem;
            border: 1px solid #ddd;
            background: white;
            cursor: pointer;
            border-radius: 4px;
        }

        .pagination-btn.active {
            background: var(--primary);
            color: white;
            border-color: var(--primary);
        }

        /* Responsive */
        @media (max-width: 768px) {
            .agent-card {
                flex-direction: column;
                text-align: center;
            }
            
            .agent-meta, .agent-stats {
                flex-direction: column;
                gap: 0.5rem;
            }
            
            .content-container {
                padding: 1rem;
            }
        }
         .app-container {
            display: flex;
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
            box-shadow: 0 5px 15px rgba(0,0,0,1);
        }
        

        .main-content {
            flex: 1;
            padding: 2rem;
            margin-left: 280px;
            background: var(--light);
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
            color: var(--primary);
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
            border: 2px solid var(--light);
            transition: var(--transition);
        }
    </style>
</head>
<body>
    <?php include 'sidebar_agent.php' ?>
    <div class="app-container">
        <main class="main-content">
            <div class="content-container">
                <div class="content-header">
                    <div class="page-title">
                        <h1>Historique des interventions</h1>
                        <p>Suivi des activités de l'agent</p>
                    </div>
                    <div class="header-actions">
                        <button class="header-btn notification-btn">
                            <i class="fas fa-bell"></i>
                            <span class="notification-badge" id="notificationBadge">0</span>
                        </button>
                        <button class="header-btn">
                            <i class="fas fa-question-circle"></i>
                        </button>
                        <button class="header-btn" id="themeToggle" title="Changer de thème">
                            <i class="fas fa-moon"></i>
                        </button>
                    </div>
                </div>

                <!-- Filtres -->
                <div class="agent-filters">
                    <div class="filter-group">
                        <label class="filter-label">Agent</label>
                        <select class="filter-select" id="agentFilter">
                            <?php foreach ($agents as $a): ?>
                                <option value="<?= $a['id'] ?>" <?= $a['id'] == $_SESSION['user_id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($a['nom']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="filter-group">
                        <label class="filter-label">Période</label>
                        <select class="filter-select" id="periodFilter">
                            <option value="today">Aujourd'hui</option>
                            <option value="week" selected>Cette semaine</option>
                            <option value="month">Ce mois</option>
                            <option value="custom">Personnalisée</option>
                        </select>
                    </div>
                    <div class="filter-group">
                        <label class="filter-label">Du</label>
                        <input type="date" class="filter-input" id="startDate" value="<?= date('Y-m-d', strtotime('-7 days')) ?>">
                    </div>
                    <div class="filter-group">
                        <label class="filter-label">Au</label>
                        <input type="date" class="filter-input" id="endDate" value="<?= date('Y-m-d') ?>">
                    </div>
                    <button class="apply-filters" id="applyFilters">Appliquer</button>
                </div>

                <!-- Carte agent -->
                <div class="agent-card">
                    <div class="agent-avatar"><?= substr($agent['nom'], 0, 1) ?></div>
                    <div class="agent-info">
                        <h2><?= htmlspecialchars($agent['nom']) ?></h2>
                        <div class="agent-meta">
                            <span><i class="fas fa-id-badge"></i> AG-<?= substr($agent['id'], 0, 4) ?></span>
                            <span><i class="fas fa-calendar-alt"></i> En poste depuis <?= date('m/Y', strtotime($agent['date_creation'])) ?></span>
                        </div>
                        <div class="agent-stats">
                            <div class="stat-item">
                                <div class="stat-value" id="satisfactionStat">0%</div>
                                <div class="stat-label">Satisfaction</div>
                            </div>
                            <div class="stat-item">
                                <div class="stat-value" id="avgTimeStat">0</div>
                                <div class="stat-label">Temps moyen (min)</div>
                            </div>
                            <div class="stat-item">
                                <div class="stat-value" id="resolutionStat">0%</div>
                                <div class="stat-label">Résolution</div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Historique -->
                <div class="history-container">
                    <div class="history-header">
                        <h2><i class="fas fa-history"></i> Dernières interventions</h2>
                        <div class="history-actions">
                            <button class="history-btn" id="exportBtn">
                                <i class="fas fa-download"></i> Exporter
                            </button>
                            <button class="history-btn" id="printBtn">
                                <i class="fas fa-print"></i> Imprimer
                            </button>
                        </div>
                    </div>
                    
                    <div style="overflow-x: auto;">
                        <table>
                            <thead>
                                <tr>
                                    <th>Date/Heure</th>
                                    <th>Client</th>
                                    <th>Service</th>
                                    <th>Durée</th>
                                    <th>Statut</th>
                                    <th>Satisfaction</th>
                                </tr>
                            </thead>
                            <tbody id="interventionsTableBody">
                                <!-- Rempli dynamiquement par JavaScript -->
                            </tbody>
                        </table>
                    </div>
                    
                    <!-- <div class="pagination">
                        <button class="pagination-btn" id="prevPage"><i class="fas fa-chevron-left"></i></button>
                        <button class="pagination-btn active">1</button>
                        <button class="pagination-btn">2</button>
                        <button class="pagination-btn">3</button>
                        <button class="pagination-btn" id="nextPage"><i class="fas fa-chevron-right"></i></button>
                    </div> -->
                </div>
            </div>
        </main>
    </div>

    <script>
        // Variables globales
        let currentPage = 1;
        const itemsPerPage = 10;

        // Fonction pour formater la date
        function formatDate(dateString) {
            const date = new Date(dateString);
            return date.toLocaleDateString('fr-FR') + ' ' + date.toLocaleTimeString('fr-FR', {hour: '2-digit', minute:'2-digit'});
        }

        // Fonction pour obtenir le texte du statut
        function getStatusText(status) {
            const statusMap = {
                'traitée': 'Terminé',
                'annulée': 'Annulé',
                'en attente': 'En attente',
                'traitement': 'En traitement',
                'absente': 'Absente'
            };
            return statusMap[status] || status;
        }

        // Fonction pour obtenir la classe CSS du statut
        function getStatusClass(status) {
            const classMap = {
                'traitée': 'status-completed',
                'annulée': 'status-cancelled',
                'en attente': 'status-pending',
                'traitement': 'status-processing',
                'absente': 'status-absent'
            };
            return classMap[status] || '';
        }

        // Fonction pour afficher les étoiles de satisfaction
        function renderRating(note) {
            if (!note) return '-';
            let stars = '';
            for (let i = 1; i <= 5; i++) {
                stars += `<i class="fas fa-star${i <= note ? '' : '-far'}" style="color: ${i <= note ? 'gold' : '#ddd'}"></i>`;
            }
            return stars + ` ${note}/5`;
        }

        // Fonction pour charger les données
        async function loadData() {
            const agentId = document.getElementById('agentFilter').value;
            const period = document.getElementById('periodFilter').value;
            let startDate = document.getElementById('startDate').value;
            let endDate = document.getElementById('endDate').value;

            // Ajuster les dates selon la période sélectionnée
            const today = new Date();
            if (period === 'today') {
                startDate = endDate = today.toISOString().split('T')[0];
            } else if (period === 'week') {
                const start = new Date(today);
                start.setDate(today.getDate() - 7);
                startDate = start.toISOString().split('T')[0];
                endDate = today.toISOString().split('T')[0];
            } else if (period === 'month') {
                const start = new Date(today.getFullYear(), today.getMonth(), 1);
                startDate = start.toISOString().split('T')[0];
                endDate = today.toISOString().split('T')[0];
            }

            try {
                const response = await fetch(`agent/historique_data.php?agent_id=${agentId}&start_date=${startDate}&end_date=${endDate}`);
                const data = await response.json();

                // Mettre à jour les statistiques
                document.getElementById('satisfactionStat').textContent = 
                    data.stats.satisfaction_moyenne ? Math.round(data.stats.satisfaction_moyenne * 20) + '%' : 'N/A';
                document.getElementById('avgTimeStat').textContent = 
                    data.stats.temps_moyen ? Math.round(data.stats.temps_moyen) : '0';
                document.getElementById('resolutionStat').textContent = 
                    data.stats.total_interventions ? 
                    Math.round((data.stats.interventions_terminees / data.stats.total_interventions) * 100) + '%' : '0%';

                // Afficher les interventions
                renderInterventions(data.interventions);
            } catch (error) {
                console.error('Erreur lors du chargement des données:', error);
                alert('Une erreur est survenue lors du chargement des données');
            }
        }

        // Fonction pour afficher les interventions
        function renderInterventions(interventions) {
            const tbody = document.getElementById('interventionsTableBody');
            tbody.innerHTML = '';

            if (interventions.length === 0) {
                tbody.innerHTML = '<tr><td colspan="6" class="text-center">Aucune intervention trouvée</td></tr>';
                return;
            }

            interventions.forEach(intervention => {
                const clientInitials = intervention.client_nom.split(' ').map(n => n[0]).join('');
                const row = document.createElement('tr');
                
                row.innerHTML = `
                    <td>${formatDate(intervention.date_intervention)}</td>
                    <td>
                        <div class="client-cell">
                            <div class="client-avatar">${clientInitials}</div>
                            <div>${intervention.client_nom}</div>
                        </div>
                    </td>
                    <td>${intervention.service_nom}</td>
                    <td>${intervention.temps_attente} min</td>
                    <td><span class="status-badge ${getStatusClass(intervention.statut)}">${getStatusText(intervention.statut)}</span></td>
                    <td>${renderRating(intervention.note)}</td>
                `;
                
                tbody.appendChild(row);
            });
        }

        // Gestion des événements
        document.getElementById('applyFilters').addEventListener('click', loadData);
        document.getElementById('periodFilter').addEventListener('change', function() {
            const today = new Date();
            const startDate = document.getElementById('startDate');
            const endDate = document.getElementById('endDate');

            if (this.value === 'today') {
                const todayStr = today.toISOString().split('T')[0];
                startDate.value = endDate.value = todayStr;
            } else if (this.value === 'week') {
                const start = new Date(today);
                start.setDate(today.getDate() - 7);
                startDate.value = start.toISOString().split('T')[0];
                endDate.value = today.toISOString().split('T')[0];
            } else if (this.value === 'month') {
                const start = new Date(today.getFullYear(), today.getMonth(), 1);
                startDate.value = start.toISOString().split('T')[0];
                endDate.value = today.toISOString().split('T')[0];
            }
        });

        document.getElementById('exportBtn').addEventListener('click', function() {
            alert('Export des données en cours...');
            // Implémenter l'export CSV/Excel ici
        });

        document.getElementById('printBtn').addEventListener('click', function() {
            window.print();
        });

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
        });

        // Vérifier le mode sombre au chargement
        if (localStorage.getItem('darkMode') === 'enabled') {
            document.body.classList.add('dark-mode');
            themeToggle.innerHTML = '<i class="fas fa-sun"></i>';
            themeToggle.title = 'Thème clair';
        }

        // Charger les données au démarrage
        document.addEventListener('DOMContentLoaded', loadData);
    </script>
</body>
</html>