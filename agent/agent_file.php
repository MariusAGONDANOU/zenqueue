<?php
session_start();
require_once '../database.php';

// Vérification de l'authentification et du rôle
if (!isset($_SESSION['user_id'])) {
    header('Location: ../connexion.php');
    exit();
}

// Récupération des informations de l'agent
$stmt = $pdo->prepare("SELECT * FROM utilisateurs WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$agent = $stmt->fetch();

// Vérification que l'utilisateur est bien un agent
if ($agent['role'] !== 'agent') {
    header('Location: ../index.php');
    exit();
}

// Récupération de la file d'attente gérée par l'agent
$stmt = $pdo->prepare("
    SELECT f.*, s.nom as service_nom, a.nom as agence_nom,
           COUNT(r.id) as nb_reservations_du_jour
    FROM files_attente f
    JOIN services s ON f.service_id = s.id
    JOIN agences a ON s.agence_id = a.id
    LEFT JOIN reservations r ON f.id = r.file_attente_id 
        AND (
            (r.date_souhaitee IS NULL AND DATE(r.date_creation) = CURDATE()) 
            OR 
            (r.date_souhaitee = CURDATE())
        )
        AND r.statut IN ('en attente', 'traitement')
    WHERE f.agent_id = ? AND f.est_supprime = 0
    GROUP BY f.id
");
$stmt->execute([$_SESSION['user_id']]);
$fileAttente = $stmt->fetch();

if (!$fileAttente) {
    die("Aucune file d'attente ne vous a été assignée");
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Interface Agent - ZenQueue</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
      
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
            --transition: all 0.3s ease;
        }

        /* Dark Mode Variables */
        body.dark-mode {
            background-color: #121212;
            color: #f8f9fa;
            --light: #1e1e1e;
            --text: #f8f9fa;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        body {
            background-color: #f5f7fa;
            color: var(--text);
            transition: background 0.3s ease;
            overflow-x: hidden;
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

        /* Header */
        .content-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
        }

        .dark-mode .content-header {
            background: var(--dark);
        }

        .page-title h1 {
            font-size: 1.8rem;
            color: var(--secondary);
            margin-bottom: 0.5rem;
            transition: var(--transition);
        }

        .dark-mode .page-title h1 {
            color: white;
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

        /* Queue Management */
        .queue-management {
            display: grid;
            grid-template-columns: 1fr 350px;
            gap: 1.5rem;
            align-items: start;
        }

        @media (max-width: 1100px) {
            .queue-management {
                grid-template-columns: 1fr;
            }
        }

        /* Client List */
        .client-list {
            background: white;
            border-radius: var(--border-radius);
            box-shadow: var(--card-shadow);
            overflow: hidden;
            transition: var(--transition);
            height: 100%;
            display: flex;
            flex-direction: column;
        }

        .dark-mode .client-list {
            background: var(--dark);
            box-shadow: 0 5px 15px rgba(0,0,0,1);
        }

        .list-header {
            padding: 1rem 1.5rem;
            background: var(--agro-color);
            color: white;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .list-header h2 {
            font-size: 1.3rem;
            display: flex;
            align-items: center;
            gap: 0.8rem;
        }

        .search-filter {
            display: flex;
            gap: 0.8rem;
        }

        .search-box {
            padding: 0.5rem 1rem;
            border: none;
            border-radius: 20px;
            background: rgba(255,255,255,0.2);
            color: white;
            width: 200px;
            transition: var(--transition);
        }

        .search-box::placeholder {
            color: rgba(255,255,255,0.7);
        }

        .filter-btn {
            padding: 0.5rem;
            border: none;
            background: rgba(255,255,255,0.2);
            color: white;
            border-radius: 50%;
            width: 36px;
            height: 36px;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: var(--transition);
        }

        .filter-btn:hover {
            background: rgba(255,255,255,0.3);
        }

        .table-container {
            overflow-y: auto;
            flex: 1;
        }

        .client-table {
            width: 100%;
            border-collapse: collapse;
        }

        .client-table th {
            text-align: left;
            padding: 1rem 1.5rem;
            background: var(--light);
            color: var(--text-light);
            font-weight: 500;
            font-size: 0.9rem;
            transition: var(--transition);
            position: sticky;
            top: 0;
        }

        .dark-mode .client-table th {
            background: rgba(255,255,255,0.05);
        }

        .client-table td {
            padding: 1rem 1.5rem;
            border-bottom: 1px solid #eee;
            transition: var(--transition);
        }

        .dark-mode .client-table td {
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }

        .client-row {
            transition: var(--transition);
        }

        .client-row:hover {
            background: var(--light);
        }

        .dark-mode .client-row:hover {
            background: rgba(255,255,255,0.05);
        }

        .client-info {
            display: flex;
            align-items: center;
            gap: 0.8rem;
        }

        .client-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: #eee;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--secondary);
            font-weight: bold;
            transition: var(--transition);
        }

        .dark-mode .client-avatar {
            background: rgba(255,255,255,0.1);
        }

        .client-name {
            font-weight: 500;
            transition: var(--transition);
        }

        .client-service {
            font-size: 0.9rem;
            color: var(--text-light);
            transition: var(--transition);
        }

        .client-status {
            display: inline-block;
            padding: 0.3rem 0.6rem;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 500;
        }

        .status-waiting {
            background: #fff3cd;
            color: #856404;
        }

        .status-arrived {
            background: #d1ecf1;
            color: #0c5460;
        }

        .status-processing {
            background: #d4edda;
            color: #155724;
        }

        .client-priority {
            font-weight: bold;
            color: var(--primary);
            transition: var(--transition);
        }

        .action-btn {
            padding: 0.5rem 1rem;
            border: none;
            border-radius: 20px;
            background: var(--primary);
            color: white;
            cursor: pointer;
            font-size: 0.8rem;
            transition: var(--transition);
            margin: 0.2rem;
        }

        .action-btn:hover {
            opacity: 0.9;
            transform: translateY(-1px);
        }

        .action-btn.call {
            background: var(--success);
        }

        .action-btn.transfer {
            background: var(--warning);
        }

        .action-btn.cancel {
            background: var(--danger);
        }

        /* Current Client Panel */
        .current-client-panel {
            background: white;
            border-radius: var(--border-radius);
            box-shadow: var(--card-shadow);
            overflow: hidden;
            transition: var(--transition);
            height: 100%;
            display: flex;
            flex-direction: column;
        }

        .dark-mode .current-client-panel {
            background: var(--dark);
            box-shadow: 0 5px 15px rgba(0,0,0,1);
        }

        .panel-header {
            padding: 1rem 1.5rem;
            background: var(--agro-color);
            color: white;
            text-align: center;
        }

        .panel-header h2 {
            font-size: 1.3rem;
        }

        .panel-body {
            padding: 1.5rem;
            display: flex;
            flex-direction: column;
            align-items: center;
            flex: 1;
        }

        .current-client-avatar {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            background: #eee;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--secondary);
            font-size: 1.5rem;
            font-weight: bold;
            margin-bottom: 1rem;
            transition: var(--transition);
        }

        .dark-mode .current-client-avatar {
            background: rgba(255,255,255,0.1);
        }

        .current-client-name {
            font-size: 1.3rem;
            font-weight: 500;
            margin-bottom: 0.5rem;
            transition: var(--transition);
        }

        .current-client-service {
            color: var(--secondary);
            font-weight: 500;
            margin-bottom: 1.5rem;
            transition: var(--transition);
        }

        .client-details {
            width: 100%;
            margin-bottom: 1.5rem;
        }

        .detail-row {
            display: flex;
            justify-content: space-between;
            padding: 0.8rem 0;
            border-bottom: 1px solid #eee;
            transition: var(--transition);
        }

        .dark-mode .detail-row {
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }

        .detail-label {
            color: var(--text-light);
            transition: var(--transition);
        }

        .detail-value {
            font-weight: 500;
            transition: var(--transition);
        }

        .panel-actions {
            display: flex;
            gap: 0.8rem;
            width: 100%;
            margin-top: auto;
        }

        .panel-btn {
            flex: 1;
            padding: 0.8rem;
            border: none;
            border-radius: var(--border-radius);
            color: white;
            font-weight: 500;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            transition: var(--transition);
        }

        .panel-btn:hover {
            opacity: 0.9;
            transform: translateY(-2px);
        }

        .panel-btn.call {
            background: var(--success);
        }

        .panel-btn.transfer {
            background: var(--warning);
        }

        .panel-btn.complete {
            background: var(--primary);
        }

        /* QR Code Section */
        .qr-section {
            margin: 1rem 0;
            text-align: center;
        }

        .qr-code {
            width: 120px;
            height: 120px;
            margin: 0 auto;
            padding: 0.5rem;
            background: white;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        .qr-code img {
            width: 100%;
            height: 100%;
        }

        .qr-text {
            margin-top: 0.5rem;
            font-size: 0.9rem;
            color: var(--text-light);
        }

        /* Pagination */
        .pagination {
            display: flex;
            justify-content: center;
            padding: 1rem;
            background: white;
            border-top: 1px solid #eee;
        }

        .pagination-btn {
            padding: 0.5rem 1rem;
            margin: 0 0.2rem;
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

        .pagination-btn:hover:not(.active) {
            background: #f1f1f1;
        }

        /* Responsive */
        @media (max-width: 900px) {
            .queue-management {
                grid-template-columns: 1fr;
            }
            
            .sidebar {
                width: 80px;
                overflow: hidden;
            }
            
            .content-container {
                max-width: calc(100% - 80px);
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
        }

        @media (max-width: 576px) {
            .list-header {
                flex-direction: column;
                gap: 1rem;
                align-items: flex-start;
            }
            
            .search-filter {
                width: 100%;
            }
            
            .search-box {
                flex: 1;
            }
            
            .client-table th, 
            .client-table td {
                padding: 0.8rem;
            }
            
            .panel-actions {
                flex-direction: column;
            }
            
            .sidebar {
                position: fixed;
                bottom: 0;
                left: 0;
                right: 0;
                top: auto;
                width: 100%;
                height: auto;
                flex-direction: row;
                padding: 0.5rem;
                z-index: 1000;
            }
            
            .content-container {
                max-width: 100%;
                padding-bottom: 70px;
            }
        }
         .action-btn {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            background: white;
            border: none;
            cursor: pointer;
            transition: all 0.3s;
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
            color: var(--text);
        }

       
        
      
        /* Modal Styles */
        .modal {
            display: none;
            position: fixed;
            z-index: 1001;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.5);
            overflow: auto;
        }

        .modal-content {
            background-color: white;
            margin: 10% auto;
            padding: 1.5rem;
            border-radius: var(--border-radius);
            width: 90%;
            max-width: 500px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.2);
            position: relative;
        }

        .dark-mode .modal-content {
            background-color: var(--dark);
        }

        .close-modal {
            position: absolute;
            top: 1rem;
            right: 1rem;
            font-size: 1.5rem;
            cursor: pointer;
        }

        .modal-title {
            font-size: 1.3rem;
            margin-bottom: 1.5rem;
            color: var(--primary);
        }

        .form-group {
            margin-bottom: 1rem;
        }

        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 500;
        }

        .form-control {
            width: 100%;
            padding: 0.8rem;
            border: 1px solid #ddd;
            border-radius: var(--border-radius);
            font-size: 1rem;
            transition: var(--transition);
        }

        .dark-mode .form-control {
            background-color: rgba(255,255,255,0.1);
            border-color: rgba(255,255,255,0.2);
            color: white;
        }

        .form-control:focus {
            border-color: var(--primary);
            outline: none;
        }

        .modal-actions {
            display: flex;
            justify-content: flex-end;
            gap: 0.8rem;
            margin-top: 1.5rem;
        }

        /* File Control Buttons */
        .file-controls {
            display: flex;
            gap: 0.8rem;
            margin-bottom: 1rem;
        }

        .control-btn {
            padding: 0.5rem 1rem;
            border: none;
            border-radius: var(--border-radius);
            color: white;
            font-weight: 500;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            transition: var(--transition);
        }

        .control-btn.pause {
            background: var(--warning);
        }

        .control-btn.close {
            background: var(--danger);
        }

        .control-btn.reorder {
            background: var(--success);
        }

        /* Drag and Drop Styles */
        .client-row.dragging {
            opacity: 0.5;
            background: rgba(106, 17, 203, 0.1);
        }

        .client-row.over {
            border-top: 2px solid var(--primary);
        }

        /* Service Badges */
        .service-badge {
            display: inline-block;
            padding: 0.3rem 0.6rem;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 500;
            color: white;
        }

        .badge-btp {
            background: var(--btp-color);
        }

        .badge-commerce {
            background: var(--commerce-color);
        }

        .badge-assurance {
            background: var(--assurance-color);
        }

        .badge-stylisme {
            background: var(--stylisme-color);
        }

        .badge-agro {
            background: var(--agro-color);
        }
        .panel-actions {
    display: flex;
    gap: 12px;
    margin-top: 16px;
}

/* Boutons généraux */
.panel-btn {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 10px 16px;
    font-size: 14px;
    font-weight: 600;
    border: none;
    border-radius: 6px;
    cursor: pointer;
    transition: background-color 0.3s ease;
    color: #fff;
}

/* Bouton "Traiter" */
.panel-btn.process {
    background-color: #16a34a; /* vert */
}

.panel-btn.process:hover {
    background-color: #15803d;
}

/* Bouton "Absent" */
.panel-btn.absent {
    background-color: #dc2626; /* rouge */
}

.panel-btn.absent:hover {
    background-color: #b91c1c;
}

    </style>
</head>
<body>
    <?php include 'sidebar_agent.php'?>
    <div class="app-container">
        <main class="main-content">
            <div class="content-container">
                <div class="content-header">
                    <div class="page-title">
                        <h1>Gestion de file d'attente</h1>
                        <p><?php echo htmlspecialchars($fileAttente['service_nom']); ?> - <?php echo htmlspecialchars($fileAttente['agence_nom']); ?></p>
                    </div>
                    <div class="header-actions">
                        <button class="header-btn notification-btn">
                            <i class="fas fa-bell"></i>
                            <span class="notification-badge">3</span>
                        </button>
                        <button class="header-btn" id="themeToggle" title="Changer de thème">
                            <i class="fas fa-moon"></i>
                        </button>
                    </div>
                </div>

                <div class="queue-management">
                    <!-- Liste des clients en attente -->
                    <div class="client-list">
                        <div class="list-header">
                            <h2><i class="fas fa-users"></i> Clients en attente</h2>
                            <div class="search-filter">
                                <input type="text" class="search-box" placeholder="Rechercher...">
                                <button class="filter-btn">
                                    <i class="fas fa-sliders-h"></i>
                                </button>
                            </div>
                        </div>
                        
                        <div class="table-container">
                            <table class="client-table" id="queueTable">
                                <thead>
                                    <tr>
                                        <th>Client</th>
                                        <th>Service</th>
                                        <th>Statut</th>
                                        <th>Position</th>
                                        <th>Temps restant</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody id="waiting-reservations">
                                    <!-- Les lignes de clients seront générées dynamiquement -->
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Panneau client actuel -->
                    <div class="current-client-panel">
                        <div class="panel-header">
                            <h2><i class="fas fa-user-tie"></i> Client actuel</h2>
                        </div>
                        <div class="panel-body">
                            <div class="current-client-avatar">--</div>
                            <div class="current-client-name">Aucun client</div>
                            <div class="current-client-service">Sélectionnez un client</div>
                            
                            <div class="client-details">
                                <div class="detail-row">
                                    <span class="detail-label">Statut:</span>
                                    <span class="detail-value">--</span>
                                </div>
                                <div class="detail-row">
                                    <span class="detail-label">Heure d'arrivée:</span>
                                    <span class="detail-value">--</span>
                                </div>
                                <div class="detail-row">
                                    <span class="detail-label">Temps d'attente:</span>
                                    <span class="detail-value">--</span>
                                </div>
                                <div class="detail-row">
                                    <span class="detail-label">Numéro de ticket:</span>
                                    <span class="detail-value">--</span>
                                </div>
                            </div>
                            
                            <div class="panel-actions">
                                <button class="panel-btn process" id="processClientBtn">
                                    <i class="fas fa-check"></i> Traiter
                                </button>
                                <button class="panel-btn absent" id="absentClientBtn">
                                    <i class="fas fa-user-times"></i> Absent
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <script>
    // Variables d'état
    let currentClient = null;
    let currentReservationId = null;
    let currentTicketNumber = null;

    // Fonction pour charger les réservations
    function loadReservations() {
        $.get('agent/get_reservations.php', { file_attente_id: <?php echo $fileAttente['id']; ?> }, function(data) {
            // Afficher les réservations en attente
            $('#waiting-reservations').empty();
            
            data.waiting.forEach(function(reservation) {
                const clientInitials = getInitials(reservation.client_nom);
                const row = `
                    <tr class="client-row" data-id="${reservation.id}" data-ticket="${reservation.numero_ticket || ''}">
                        <td>
                            <div class="client-info">
                                <div class="client-avatar">${clientInitials}</div>
                                <div>
                                    <div class="client-name">${reservation.client_nom}</div>
                                </div>
                            </div>
                        </td>
                        <td><span class="service-badge badge-agro"><?php echo htmlspecialchars($fileAttente['service_nom']); ?></span></td>
                        <td><span class="client-status status-waiting">En attente</span></td>
                        <td class="client-priority">${reservation.position}</td>
                        <td>${reservation.temps_restant} min</td>
                        <td>
                            <button class="action-btn call" onclick="callClient(
                                ${reservation.id}, 
                                '${reservation.client_nom.replace(/'/g, "\\'")}', 
                                '${clientInitials}',
                                '${reservation.numero_ticket || ''}'
                            )">
                                <i class="fas fa-bullhorn"></i>
                            </button>
                        </td>
                    </tr>
                `;
                $('#waiting-reservations').append(row);
            });

            // Afficher les réservations à traiter (si le temps est écoulé)
            if (data.to_process && data.to_process.length > 0) {
                // Si aucun client actuel n'est sélectionné, prendre le premier à traiter
                if (!currentClient) {
                    const firstToProcess = data.to_process[0];
                    callClient(
                        firstToProcess.id, 
                        firstToProcess.client_nom, 
                        getInitials(firstToProcess.client_nom),
                        firstToProcess.numero_ticket || '',
                        true // isAutoCalled
                    );
                }
            }
        }, 'json');
    }

    // Fonction pour obtenir les initiales d'un nom
    function getInitials(name) {
        return name.split(' ').map(part => part[0]).join('').toUpperCase();
    }

    // Fonction pour appeler un client
function callClient(reservationId, clientName, clientInitials, ticketNumber, isAutoCalled = false) {
    currentClient = clientName;
    currentReservationId = reservationId;
    currentTicketNumber = ticketNumber;
    
    // Mettre à jour le panneau client
    updateCurrentClientPanel(clientName, clientInitials, ticketNumber);
    
    if (!isAutoCalled) {
        Swal.fire({
            title: 'Client appelé',
            text: `Client ${clientName} appelé avec succès`,
            icon: 'success',
            confirmButtonText: 'OK',
            timer: 3000,
            timerProgressBar: true
        });
    }
}

    // Fonction pour mettre à jour le panneau client
    function updateCurrentClientPanel(clientName, clientInitials, ticketNumber) {
        const panel = document.querySelector('.current-client-panel');
        
        panel.querySelector('.current-client-avatar').textContent = clientInitials;
        panel.querySelector('.current-client-name').textContent = clientName;
        panel.querySelector('.current-client-service').textContent = '<?php echo htmlspecialchars($fileAttente['service_nom']); ?>';
        
        // Mettre à jour les détails
        const now = new Date();
        const hours = now.getHours().toString().padStart(2, '0');
        const minutes = now.getMinutes().toString().padStart(2, '0');
        
        const details = panel.querySelectorAll('.detail-value');
        details[0].textContent = 'En traitement';
        details[1].textContent = `${hours}:${minutes}`;
        details[2].textContent = 'Calcul en cours...';
        details[3].textContent = currentTicketNumber || '--';
        
        // Calculer le temps d'attente après un délai (simulation)
        setTimeout(() => {
            const waitTime = Math.floor(Math.random() * 15) + 5;
            details[2].textContent = `${waitTime} min`;
        }, 1000);
    }

   // Fonction pour traiter le client actuel
function processCurrentClient() {
    if (!currentClient) {
        Swal.fire({
            title: 'Aucun client',
            text: 'Aucun client en cours de traitement',
            icon: 'warning',
            confirmButtonText: 'OK'
        });
        return;
    }

    Swal.fire({
        title: 'Confirmation',
        text: `Marquer ${currentClient} comme traité ?`,
        icon: 'question',
        showCancelButton: true,
        confirmButtonText: 'Oui, marquer comme traité',
        cancelButtonText: 'Annuler'
    }).then((result) => {
        if (result.isConfirmed) {
            // Envoyer la requête au serveur pour marquer comme traité
            $.post('agent/process_reservation.php', { 
                reservation_id: currentReservationId,
                new_status: 'traitée'
            }, function(response) {
                if (response.success) {
                    Swal.fire({
                        title: 'Succès',
                        text: 'Client marqué comme traité avec succès',
                        icon: 'success',
                        confirmButtonText: 'OK',
                        timer: 3000,
                        timerProgressBar: true
                    });
                    resetCurrentClient();
                    loadReservations();
                } else {
                    Swal.fire({
                        title: 'Erreur',
                        text: response.message,
                        icon: 'error',
                        confirmButtonText: 'OK'
                    });
                }
            }, 'json');
        }
    });
}


    // Fonction pour marquer le client comme absent
function markClientAsAbsent() {
    if (!currentClient) {
        Swal.fire({
            title: 'Aucun client',
            text: 'Aucun client en cours de traitement',
            icon: 'warning',
            confirmButtonText: 'OK'
        });
        return;
    }

    Swal.fire({
        title: 'Confirmation',
        text: `Marquer ${currentClient} comme absent ?`,
        icon: 'question',
        showCancelButton: true,
        confirmButtonText: 'Oui, marquer comme absent',
        cancelButtonText: 'Annuler',
        confirmButtonColor: '#dc2626'
    }).then((result) => {
        if (result.isConfirmed) {
            // Envoyer la requête au serveur pour marquer comme absent
            $.post('agent/process_reservation.php', { 
                reservation_id: currentReservationId,
                new_status: 'absente'
            }, function(response) {
                if (response.success) {
                    Swal.fire({
                        title: 'Succès',
                        text: 'Client marqué comme absent avec succès',
                        icon: 'success',
                        confirmButtonText: 'OK',
                        timer: 3000,
                        timerProgressBar: true
                    });
                    resetCurrentClient();
                    loadReservations();
                } else {
                    Swal.fire({
                        title: 'Erreur',
                        text: response.message,
                        icon: 'error',
                        confirmButtonText: 'OK'
                    });
                }
            }, 'json');
        }
    });
}

    // Fonction pour réinitialiser le panneau client
    function resetCurrentClient() {
        currentClient = null;
        currentReservationId = null;
        currentTicketNumber = null;
        
        const panel = document.querySelector('.current-client-panel');
        panel.querySelector('.current-client-avatar').textContent = '--';
        panel.querySelector('.current-client-name').textContent = 'Aucun client';
        panel.querySelector('.current-client-service').textContent = 'Sélectionnez un client';
        
        const details = panel.querySelectorAll('.detail-value');
        details.forEach(detail => detail.textContent = '--');
    }

    // Fonction pour basculer entre les modes clair/sombre
    function toggleDarkMode() {
        document.body.classList.toggle('dark-mode');
        const themeToggle = document.getElementById('themeToggle');
        
        if (document.body.classList.contains('dark-mode')) {
            themeToggle.innerHTML = '<i class="fas fa-sun"></i>';
            themeToggle.title = 'Thème clair';
            localStorage.setItem('darkMode', 'enabled');
        } else {
            themeToggle.innerHTML = '<i class="fas fa-moon"></i>';
            themeToggle.title = 'Thème sombre';
            localStorage.setItem('darkMode', 'disabled');
        }
    }

    // Vérifier la préférence de mode sombre
    function checkDarkModePreference() {
        if (localStorage.getItem('darkMode') === 'enabled') {
            document.body.classList.add('dark-mode');
            document.getElementById('themeToggle').innerHTML = '<i class="fas fa-sun"></i>';
            document.getElementById('themeToggle').title = 'Thème clair';
        }
    }

    // Initialisation
    $(document).ready(function() {
        // Configurer les écouteurs d'événements
        $('#themeToggle').click(toggleDarkMode);
        $('#processClientBtn').click(processCurrentClient);
        $('#absentClientBtn').click(markClientAsAbsent);
        
        // Vérifier le mode sombre
        checkDarkModePreference();
        
        // Charger les réservations initiales
        loadReservations();
        
        // Actualiser périodiquement
        setInterval(loadReservations, 30000);
    });
    </script>
</body>
</html>