<?php
require_once '../database.php';
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: ../connexion.php");
    exit();
}

// Récupérer le filtre si présent
$filter = isset($_GET['filter']) ? $_GET['filter'] : 'all';

// Requête de base
$query = "
    SELECT r.id, r.position, r.temps_attente, r.heure_passage, r.statut, r.date_creation,
           f.nom AS file_nom, s.nom AS service_nom, 
           a.nom AS agence_nom, u.nom AS agent_nom,
           s.pieces_requises, t.numero_ticket,
           TIMESTAMPDIFF(MINUTE, NOW(), r.heure_passage) AS temps_restant,
           DATE_FORMAT(r.heure_passage, '%H:%i') AS heure_passage_format,
           DATE_FORMAT(r.date_creation, '%d/%m/%Y') AS date_souhaitee_format
    FROM reservations r
    JOIN files_attente f ON r.file_attente_id = f.id
    JOIN services s ON f.service_id = s.id
    JOIN agences a ON s.agence_id = a.id
    JOIN utilisateurs u ON f.agent_id = u.id
    JOIN tickets t ON t.reservation_id = r.id
    WHERE r.client_id = ?
";

// Ajouter le filtre si nécessaire
if ($filter !== 'all') {
    $query .= " AND r.statut = ?";
}

$query .= " ORDER BY r.date_creation DESC";

$stmt = $pdo->prepare($query);

if ($filter !== 'all') {
    $stmt->execute([$_SESSION['user_id'], $filter]);
} else {
    $stmt->execute([$_SESSION['user_id']]);
}

$reservations = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Mes Réservations</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="style.css">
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
            --info: #3498db;
            --sidebar-width: 250px;
            --border-radius: 12px;
            --card-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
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
            overflow-x: hidden;
        }

        body.dark-mode {
            background-color: #121212;
            color: #f8f9fa;
            --light: #1e1e1e;
            --text: #f8f9fa;
        }

        /* Layout */
        .app-container {
            display: flex;
            min-height: 100vh;
            position: relative;
            flex-direction: column;
        }

        @media (min-width: 992px) {
            .app-container {
                flex-direction: row;
            }
        }

        .main-content {
            flex: 1;
            padding: 1rem;
            background: var(--light);
            transition: all 0.3s ease;
            margin-left: 0;
            width: 100%;
        }

        @media (min-width: 992px) {
            .main-content {
                margin-left: var(--sidebar-width);
                padding: 2rem;
                width: calc(100% - var(--sidebar-width));
            }
        }

        .content-container {
            background: white;
            border-radius: var(--border-radius);
            padding: 1rem;
            box-shadow: var(--card-shadow);
            margin-bottom: 1rem;
            width: 100%;
            max-width: 100%;
            overflow: hidden;
        }

        @media (min-width: 768px) {
            .content-container {
                padding: 1.5rem;
                margin-bottom: 1.5rem;
            }
        }

        .dark-mode .content-container {
            background: var(--dark);
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }

        /* Header */
        .page-header {
            display: flex;
            flex-direction: column;
            gap: 1rem;
            margin-bottom: 1rem;
        }

        @media (min-width: 768px) {
            .page-header {
                flex-direction: row;
                justify-content: space-between;
                align-items: center;
                margin-bottom: 1.5rem;
            }
        }

        .page-title h1 {
            font-size: 1.3rem;
            font-weight: 600;
            position: relative;
            display: inline-block;
        }

        @media (min-width: 576px) {
            .page-title h1 {
                font-size: 1.5rem;
            }
        }

        .page-title h1::after {
            content: '';
            position: absolute;
            bottom: -8px;
            left: 0;
            width: 50px;
            height: 4px;
            background: linear-gradient(90deg, var(--primary), var(--secondary));
            border-radius: 2px;
        }

        .header-actions {
            display: flex;
            gap: 0.5rem;
            justify-content: flex-end;
            flex-wrap: wrap;
        }

        @media (min-width: 768px) {
            .header-actions {
                gap: 0.8rem;
                flex-wrap: nowrap;
            }
        }

        .action-btn {
            width: 36px;
            height: 36px;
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
            flex-shrink: 0;
        }

        @media (min-width: 768px) {
            .action-btn {
                width: 40px;
                height: 40px;
            }
        }

        .dark-mode .action-btn {
            background: #2c2c2c;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }

        .action-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        }

        /* Filtres */
        .filters-container {
            background: white;
            border-radius: var(--border-radius);
            padding: 1rem;
            box-shadow: var(--card-shadow);
            margin-bottom: 1.5rem;
            display: flex;
            flex-wrap: wrap;
            gap: 0.5rem;
            align-items: center;
            overflow-x: auto;
            scrollbar-width: none;
            -webkit-overflow-scrolling: touch;
        }

        .filters-container::-webkit-scrollbar {
            display: none;
        }

        @media (min-width: 768px) {
            .filters-container {
                padding: 1.5rem;
                gap: 1rem;
            }
        }

        .dark-mode .filters-container {
            background: var(--dark);
        }

        .filter-tabs {
            display: flex;
            flex-wrap: wrap;
            gap: 0.5rem;
        }

        .filter-tab {
            padding: 0.5rem 0.8rem;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.3s;
            border: 1px solid rgba(0, 0, 0, 0.1);
            white-space: nowrap;
        }

        @media (min-width: 576px) {
            .filter-tab {
                padding: 0.6rem 1rem;
                font-size: 0.85rem;
            }
        }

        @media (min-width: 768px) {
            .filter-tab {
                padding: 0.6rem 1.2rem;
                font-size: 0.9rem;
            }
        }

        .dark-mode .filter-tab {
            border-color: rgba(255, 255, 255, 0.1);
        }

        .filter-tab:hover {
            transform: translateY(-2px);
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
        }

        .filter-tab.active {
            background: var(--primary);
            color: white;
            border-color: var(--primary);
        }

        .filter-tab[data-filter="all"] {
            background: rgba(106, 17, 203, 0.1);
            color: var(--primary);
        }

        .filter-tab[data-filter="en attente"] {
            background: rgba(243, 156, 18, 0.1);
            color: var(--warning);
        }

        .filter-tab[data-filter="traitée"] {
            background: rgba(46, 204, 113, 0.1);
            color: var(--success);
        }

        .filter-tab[data-filter="annulée"] {
            background: rgba(231, 76, 60, 0.1);
            color: var(--danger);
        }

        .filter-tab[data-filter="absente"] {
            background: rgba(241, 196, 15, 0.1);
            color: var(--warning);
        }

        /* Réservations */
        .reservations-container {
            background: white;
            border-radius: var(--border-radius);
            box-shadow: var(--card-shadow);
            overflow: hidden;
            width: 100%;
        }

        .dark-mode .reservations-container {
            background: var(--dark);
        }

        .reservations-header {
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
            padding: 1rem;
            border-bottom: 1px solid rgba(0, 0, 0, 0.05);
        }

        @media (min-width: 576px) {
            .reservations-header {
                flex-direction: row;
                justify-content: space-between;
                align-items: center;
                padding: 1.5rem;
                gap: 1rem;
            }
        }

        .dark-mode .reservations-header {
            border-bottom: 1px solid rgba(255, 255, 255, 0.05);
        }

        .reservations-count {
            font-weight: 500;
            color: var(--text);
            font-size: 0.9rem;
        }

        @media (min-width: 576px) {
            .reservations-count {
                font-size: 1rem;
            }
        }

        .reservations-count span {
            color: var(--primary);
            font-weight: 600;
        }

        .reservations-list {
            padding: 0;
        }

        .reservation-card {
            display: flex;
            flex-direction: column;
            padding: 1rem;
            border-bottom: 1px solid rgba(0, 0, 0, 0.05);
            transition: all 0.3s;
        }

        @media (min-width: 768px) {
            .reservation-card {
                flex-direction: row;
                padding: 1.5rem;
            }
        }

        .dark-mode .reservation-card {
            border-bottom: 1px solid rgba(255, 255, 255, 0.05);
        }

        .reservation-card:hover {
            background: rgba(106, 17, 203, 0.03);
        }

        .dark-mode .reservation-card:hover {
            background: rgba(106, 17, 203, 0.1);
        }

        .reservation-badge {
            width: 50px;
            height: 50px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 1rem;
            margin-bottom: 1rem;
            flex-shrink: 0;
            color: white;
            font-size: 1.2rem;
            background: linear-gradient(135deg, var(--primary), var(--secondary));
        }

        @media (min-width: 768px) {
            .reservation-badge {
                margin-bottom: 0;
            }
        }

        .reservation-content {
            flex: 1;
            min-width: 0;
        }

        .reservation-header {
            display: flex;
            flex-direction: column;
            margin-bottom: 0.5rem;
        }

        @media (min-width: 576px) {
            .reservation-header {
                flex-direction: row;
                justify-content: space-between;
            }
        }

        .reservation-title {
            font-weight: 600;
            color: var(--text);
            font-size: 1rem;
            margin-bottom: 0.5rem;
        }

        @media (min-width: 576px) {
            .reservation-title {
                font-size: 1.1rem;
                margin-bottom: 0;
            }
        }

        .reservation-date {
            font-size: 0.8rem;
            color: #95a5a6;
        }

        .dark-mode .reservation-date {
            color: #b2b2b2;
        }

        .reservation-details {
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
            margin-top: 0.5rem;
        }

        @media (min-width: 576px) {
            .reservation-details {
                flex-direction: row;
                gap: 1.5rem;
            }
        }

        .reservation-detail {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-size: 0.85rem;
        }

        @media (min-width: 576px) {
            .reservation-detail {
                font-size: 0.9rem;
            }
        }

        .reservation-detail i {
            color: var(--primary);
            width: 16px;
            text-align: center;
        }

        .reservation-status {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 0.5rem;
            font-size: 0.8rem;
            margin-top: 0.8rem;
        }

        @media (min-width: 576px) {
            .reservation-status {
                font-size: 0.85rem;
            }
        }

        .status-badge {
            padding: 0.3rem 0.8rem;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 0.3rem;
        }

        .status-pending {
            background: rgba(243, 156, 18, 0.1);
            color: var(--warning);
        }

        .status-confirmed {
            background: rgba(46, 204, 113, 0.1);
            color: var(--success);
        }

        .status-cancelled {
            background: rgba(231, 76, 60, 0.1);
            color: var(--danger);
        }

        .reservation-actions {
            display: flex;
            gap: 0.5rem;
            margin-top: 1rem;
            justify-content: flex-end;
        }

        @media (min-width: 768px) {
            .reservation-actions {
                margin-left: 1.5rem;
                margin-top: 0;
            }
        }

        .reservation-actions .action-btn {
            background: rgba(106, 17, 203, 0.1);
            color: var(--primary);
            width: 32px;
            height: 32px;
        }

        @media (min-width: 768px) {
            .reservation-actions .action-btn {
                width: 36px;
                height: 36px;
            }
        }

        .dark-mode .reservation-actions .action-btn {
            background: rgba(106, 17, 203, 0.2);
        }

        .reservation-actions .action-btn:hover {
            background: var(--primary);
            color: white;
        }

        .reservation-actions .btn-cancel {
            background: rgba(231, 76, 60, 0.1);
            color: var(--danger);
        }

        .dark-mode .reservation-actions .btn-cancel {
            background: rgba(231, 76, 60, 0.2);
        }

        .reservation-actions .btn-cancel:hover {
            background: var(--danger);
            color: white;
        }

        .reservation-actions .btn-rate {
            background: rgba(241, 196, 15, 0.1);
            color: var(--warning);
        }

        .dark-mode .reservation-actions .btn-rate {
            background: rgba(241, 196, 15, 0.2);
        }

        .reservation-actions .btn-rate:hover {
            background: var(--warning);
            color: white;
        }

        /* Message aucune réservation */
        .no-reservations {
            text-align: center;
            padding: 2rem;
            color: #6b7280;
        }

        .no-reservations i {
            font-size: 2rem;
            margin-bottom: 1rem;
            color: #9ca3af;
        }

        .no-reservations h3 {
            font-size: 1.2rem;
            margin-bottom: 0.5rem;
            color: var(--text);
        }

        .no-reservations p {
            font-size: 0.9rem;
        }

        /* Modal de notation */
        .modal-overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.5);
            z-index: 1000;
            justify-content: center;
            align-items: center;
            backdrop-filter: blur(5px);
        }

        .modal-content {
            background: white;
            border-radius: 16px;
            width: 95%;
            max-width: 500px;
            overflow: hidden;
            box-shadow: 0 15px 30px rgba(0, 0, 0, 0.2);
            animation: fadeIn 0.3s;
        }

        @media (min-width: 576px) {
            .modal-content {
                width: 90%;
            }
        }

        .dark-mode .modal-content {
            background: var(--dark);
        }

        .modal-header {
            padding: 1.5rem;
            color: white;
            position: relative;
            background: linear-gradient(135deg, var(--primary), var(--secondary));
        }

        .modal-title {
            font-size: 1.2rem;
            font-weight: 600;
            margin-bottom: 0.5rem;
        }

        @media (min-width: 576px) {
            .modal-title {
                font-size: 1.3rem;
            }
        }

        .close-modal {
            position: absolute;
            top: 1rem;
            right: 1rem;
            background: none;
            border: none;
            color: white;
            font-size: 1.5rem;
            cursor: pointer;
            transition: transform 0.3s;
        }

        .close-modal:hover {
            transform: rotate(90deg);
        }

        .modal-body {
            padding: 1.5rem;
        }

        /* Bouton mobile */
        .mobile-menu-btn {
            display: flex;
            position: fixed;
            top: 10px;
            left: 10px;
            z-index: 1000;
            width: 36px;
            height: 36px;
            border-radius: 50%;
            background: var(--primary);
            color: white;
            border: none;
            font-size: 1rem;
            cursor: pointer;
            justify-content: center;
            align-items: center;
            box-shadow: 0 2px 10px rgba(0,0,0,0.2);
        }

        @media (min-width: 992px) {
            .mobile-menu-btn {
                display: none;
            }
        }

        /* Animations */
        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Améliorations pour très petits écrans */
        @media (max-width: 360px) {
            .filter-tab {
                padding: 0.4rem 0.7rem;
                font-size: 0.75rem;
            }
            
            .reservation-badge {
                width: 40px;
                height: 40px;
                font-size: 1rem;
            }
            
            .reservation-title {
                font-size: 0.95rem;
            }
            
            .reservation-detail {
                font-size: 0.8rem;
            }
            
            .reservation-actions .action-btn {
                width: 30px;
                height: 30px;
                font-size: 0.9rem;
            }
        }
    </style>
</head>

<body>
    <!-- Bouton mobile -->
    <button class="mobile-menu-btn" id="mobileMenuBtn">
        <i class="fas fa-bars"></i>
    </button>

    <?php include 'sidebar.php'; ?>
    
    <div class="app-container">
        <!-- Contenu principal -->
        <main class="main-content">
            <div class="content-container">
                <div class="page-header">
                    <div class="page-title">
                        <h1>Mes Réservations</h1>
                    </div>
                    <div class="header-actions">
                        <button class="action-btn" id="refreshBtn" title="Actualiser">
                            <i class="fas fa-sync-alt"></i>
                        </button>
                        <button class="action-btn" id="themeToggle" title="Changer de thème">
                            <i class="fas fa-moon"></i>
                        </button>
                    </div>
                </div>

                <!-- Filtres -->
                <div class="filters-container">
                    <div class="filter-tabs">
                        <div class="filter-tab <?= $filter === 'all' ? 'active' : '' ?>" data-filter="all">Toutes</div>
                        <div class="filter-tab <?= $filter === 'en attente' ? 'active' : '' ?>" data-filter="en attente">En attente</div>
                        <div class="filter-tab <?= $filter === 'traitée' ? 'active' : '' ?>" data-filter="traitée">Traitées</div>
                        <div class="filter-tab <?= $filter === 'annulée' ? 'active' : '' ?>" data-filter="annulée">Annulées</div>
                        <div class="filter-tab <?= $filter === 'absente' ? 'active' : '' ?>" data-filter="absente">Absences</div>
                    </div>
                </div>

                <div class="reservations-container">
                    <div class="reservations-header">
                        <div class="reservations-count">
                            <span id="reservationsCount"><?= count($reservations) ?></span> réservations trouvées
                        </div>
                    </div>

                    <div class="reservations-list" id="reservationsList">
                        <?php if (empty($reservations)): ?>
                            <div class="no-reservations">
                                <i class="fas fa-calendar-times"></i>
                                <h3>Aucune réservation</h3>
                                <p>Vous n'avez aucune réservation correspondant à ce filtre.</p>
                            </div>
                        <?php else: ?>
                            <?php foreach ($reservations as $reservation): ?>
                                <?php
                                // Déterminer la classe CSS en fonction du statut
                                $statusClass = '';
                                switch ($reservation['statut']) {
                                    case 'traitée':
                                        $statusClass = 'status-confirmed';
                                        $statusIcon = 'fa-check-circle';
                                        break;
                                    case 'annulée':
                                        $statusClass = 'status-cancelled';
                                        $statusIcon = 'fa-times-circle';
                                        break;
                                    case 'absente':
                                        $statusClass = 'status-absent';
                                        $statusIcon = 'fa-user-slash';
                                        break;
                                    default:
                                        $statusClass = 'status-pending';
                                        $statusIcon = 'fa-clock';
                                }
                                ?>

                                <div class="reservation-card" data-status="<?= strtolower($reservation['statut']) ?>">
                                    <div class="reservation-badge">
                                        <i class="fas fa-ticket-alt"></i>
                                    </div>
                                    <div class="reservation-content">
                                        <div class="reservation-header">
                                            <h3 class="reservation-title"><?= htmlspecialchars($reservation['service_nom']) ?></h3>
                                            <span class="reservation-date">
                                                <?= date('d/m/Y H:i', strtotime($reservation['date_creation'])) ?>
                                            </span>
                                        </div>
                                        <div class="reservation-details">
                                            <div class="reservation-detail">
                                                <i class="fas fa-user-tie"></i>
                                                <span><?= htmlspecialchars($reservation['agent_nom']) ?></span>
                                            </div>
                                            <div class="reservation-detail">
                                                <i class="fas fa-map-marker-alt"></i>
                                                <span><?= htmlspecialchars($reservation['agence_nom']) ?></span>
                                            </div>
                                            <div class="reservation-detail">
                                                <i class="fas fa-hashtag"></i>
                                                <span><?= htmlspecialchars($reservation['numero_ticket']) ?></span>
                                            </div>
                                        </div>
                                        <div class="reservation-status">
                                            <span class="status-badge <?= $statusClass ?>">
                                                <i class="fas <?= $statusIcon ?>"></i> <?= ucfirst($reservation['statut']) ?>
                                            </span>
                                            <?php if ($reservation['statut'] === 'en attente'): ?>
                                                <span>Position: <strong><?= $reservation['position'] ?></strong></span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    <div class="reservation-actions">
                                        <?php if ($reservation['statut'] === 'en attente' && $reservation['temps_restant'] > 0): ?>
                                            <button class="action-btn download-ticket-btn" title="Télécharger le ticket"
                                                data-reservation="<?= $reservation['id'] ?>">
                                                <i class="fas fa-download"></i>
                                            </button>
                                        <?php endif; ?>
                                        
                                        <?php if ($reservation['statut'] === 'en attente' && $reservation['temps_restant'] > 0): ?>
                                            <button class="action-btn btn-cancel" title="Annuler"
                                                data-reservation="<?= $reservation['id'] ?>">
                                                <i class="fas fa-times"></i>
                                            </button>
                                        <?php endif; ?>

                                        <?php if ($reservation['statut'] === 'traitée'): ?>
                                            <?php
                                            $stmtCheck = $pdo->prepare("SELECT id FROM notes_service WHERE reservation_id = ? AND client_id = ?");
                                            $stmtCheck->execute([$reservation['id'], $_SESSION['user_id']]);
                                            $alreadyRated = $stmtCheck->fetch();
                                            ?>

                                            <?php if (!$alreadyRated): ?>
                                                <button class="action-btn btn-rate" title="Noter le service"
                                                    data-reservation="<?= $reservation['id'] ?>">
                                                    <i class="fas fa-star"></i>
                                                </button>
                                            <?php endif; ?>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <!-- Modal de notation -->
    <div class="modal-overlay" id="rateModal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="modal-title">Noter le service</h3>
                <button class="close-modal" onclick="closeModal()">&times;</button>
            </div>
            <div class="modal-body">
                <?php include 'client/modal_rate_service.php'; ?>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            // Gestion du menu mobile
            const mobileMenuBtn = document.getElementById('mobileMenuBtn');
            const sidebar = document.querySelector('.sidebar');
            
            if (mobileMenuBtn && sidebar) {
                mobileMenuBtn.addEventListener('click', function() {
                    sidebar.classList.toggle('active');
                    this.classList.toggle('active');
                });
            }

            // Gestion du thème sombre/clair
            const themeToggle = document.getElementById('themeToggle');
            if (themeToggle) {
                themeToggle.addEventListener('click', function () {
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
            }

            // Filtres
            document.querySelectorAll('.filter-tab').forEach(tab => {
                tab.addEventListener('click', function () {
                    const filter = this.getAttribute('data-filter');
                    window.location.href = `?filter=${filter}`;
                });
            });

            // Télécharger un ticket
            document.querySelectorAll('.download-ticket-btn').forEach(btn => {
                btn.addEventListener('click', function () {
                    const reservationId = this.getAttribute('data-reservation');
                    window.location.href = `client/download_ticket.php?id=${reservationId}`;
                });
            });

            // Annuler une réservation
            document.querySelectorAll('.btn-cancel').forEach(btn => {
                btn.addEventListener('click', function () {
                    const reservationId = this.getAttribute('data-reservation');
                    if (confirm('Voulez-vous vraiment annuler cette réservation ?')) {
                        fetch('client/cancel_reservation.php', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/x-www-form-urlencoded',
                            },
                            body: `reservation_id=${reservationId}`
                        })
                            .then(response => response.json())
                            .then(data => {
                                if (data.success) {
                                    location.reload();
                                } else {
                                    alert('Erreur: ' + data.message);
                                }
                            })
                            .catch(error => {
                                console.error('Error:', error);
                                alert('Une erreur est survenue');
                            });
                    }
                });
            });

            // Noter un service
            document.querySelectorAll('.btn-rate').forEach(btn => {
                btn.addEventListener('click', function () {
                    const reservationId = this.getAttribute('data-reservation');

                    // Vérifier si déjà noté
                    fetch('client/check_rating.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/x-www-form-urlencoded',
                        },
                        body: `reservation_id=${reservationId}`
                    })
                        .then(response => response.json())
                        .then(data => {
                            if (data.already_rated) {
                                alert('Vous avez déjà noté ce service');
                            } else {
                                document.getElementById('reservation-id').value = reservationId;
                                document.getElementById('rateModal').style.display = 'flex';
                            }
                        })
                        .catch(error => {
                            console.error('Error:', error);
                            alert('Une erreur est survenue');
                        });
                });
            });

            // Fermer la modal
            window.closeModal = function () {
                document.getElementById('rateModal').style.display = 'none';
            };

            // Actualiser la page
            if (document.getElementById('refreshBtn')) {
                document.getElementById('refreshBtn').addEventListener('click', function () {
                    location.reload();
                });
            }
        });
    </script>
</body>
</html>