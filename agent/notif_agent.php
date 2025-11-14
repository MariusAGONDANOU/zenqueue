<?php

session_start();
require_once '../database.php';
require_once 'agent/notifications.php';

// Vérification de session et rôle
if (!isset($_SESSION['user_id'])) {
    header('Location: ../connexion.php');
    exit();
}

$stmt = $pdo->prepare("SELECT * FROM utilisateurs WHERE id = ? AND est_supprime = 0");
$stmt->execute([$_SESSION['user_id']]);
$agent = $stmt->fetch();

if (!$agent || $agent['role'] !== 'agent') {
    header('Location: deconnexion.php');
    exit();
}

// Compter les notifications non lues
$unreadCount = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND est_lue = 0 AND est_supprimee = 0");
$unreadCount->execute([$_SESSION['user_id']]);
$unreadCount = $unreadCount->fetchColumn();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notifications Agent - ZenQueue</title>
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
            --info: #3498db;
            --sidebar-width: 250px;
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
        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
        }

        .page-title h1 {
            font-size: 1.8rem;
            font-weight: 600;
            position: relative;
            display: inline-block;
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
            gap: 1rem;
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

        .dark-mode .action-btn {
            background: #2c2c2c;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }

        .action-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        }

        /* Filtres */
        .notifications-filters {
            display: flex;
            gap: 1rem;
            margin-bottom: 1.5rem;
            overflow-x: auto;
            padding-bottom: 0.5rem;
        }

        .filter-btn {
            padding: 0.6rem 1.2rem;
            border-radius: 20px;
            border: none;
            background: var(--light);
            color: var(--text);
            font-weight: 500;
            cursor: pointer;
            transition: all 0.3s;
            white-space: nowrap;
        }

        .dark-mode .filter-btn {
            background: rgba(255,255,255,0.1);
        }

        .filter-btn.active {
            background: var(--primary);
            color: white;
        }

        .filter-btn:hover:not(.active) {
            background: rgba(106, 17, 203, 0.1);
        }

        /* Notifications */
        .notifications-container {
            background: white;
            border-radius: var(--border-radius);
            box-shadow: var(--card-shadow);
            overflow: hidden;
        }

        .dark-mode .notifications-container {
            background: var(--dark);
        }

        .notifications-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 1.5rem;
            border-bottom: 1px solid rgba(0,0,0,0.05);
        }

        .dark-mode .notifications-header {
            border-bottom: 1px solid rgba(255,255,255,0.05);
        }

        .notifications-count {
            font-weight: 500;
            color: var(--text);
        }

        .notifications-count span {
            color: var(--primary);
            font-weight: 600;
        }

        .mark-all-read {
            background: none;
            border: none;
            color: var(--primary);
            font-weight: 500;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .notifications-list {
            padding: 0;
        }

        /* Toast */
        .toast {
            position: fixed;
            bottom: 20px;
            right: 20px;
            padding: 12px 20px;
            border-radius: 8px;
            color: white;
            z-index: 1000;
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
            transform: translateY(20px);
            opacity: 0;
            transition: all 0.3s ease;
        }

        .toast.show {
            transform: translateY(0);
            opacity: 1;
        }

        .toast.success {
            background-color: var(--success);
        }

        .toast.error {
            background-color: var(--danger);
        }

        .toast.info {
            background-color: var(--info);
        }

        /* Responsive */
        @media (max-width: 992px) {
            .main-content {
                margin-left: 0;
                padding: 1.5rem;
            }
        }

        @media (max-width: 576px) {
            .page-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 1rem;
            }
        }
    </style>
</head>
<body>
    <?php include 'sidebar_agent.php';?>
    <div class="app-container">
        <!-- Contenu principal -->
        <main class="main-content">
            <div class="content-container">
                <!-- En-tête de page -->
                <div class="page-header">
                    <div class="page-title">
                        <h1>Notifications</h1>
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
                <div class="notifications-filters">
                    <button class="filter-btn active" data-filter="all">Toutes</button>
                    <button class="filter-btn" data-filter="unread">Non lues</button>
                    <button class="filter-btn" data-filter="reservations">Réservations</button>
                </div>

                <!-- Liste des notifications -->
                <div class="notifications-container">
                    <div class="notifications-header">
                        <div class="notifications-count">
                            <span id="notificationsCount"><?= $unreadCount ?></span> notifications non lues
                        </div>
                        <button class="mark-all-read" id="markAllRead">
                            <i class="fas fa-check-double"></i> Tout marquer comme lu
                        </button>
                    </div>

                    <div class="notifications-list" id="notificationsList">
                        <?php 
                        // Inclusion directe de votre fichier existant sans modification
                        include 'agent/get_notifications.php'; 
                        ?>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <!-- Toast Notification -->
    <div id="toast" class="toast"></div>

    <script>
        $(document).ready(function() {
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
        });
            // Fonction pour afficher un toast
            // Remplacer votre fonction showToast par :
function showToast(message, type = 'info') {
    const Toast = Swal.mixin({
        toast: true,
        position: 'bottom-end',
        showConfirmButton: false,
        timer: 3000,
        timerProgressBar: true,
        didOpen: (toast) => {
            toast.addEventListener('mouseenter', Swal.stopTimer)
            toast.addEventListener('mouseleave', Swal.resumeTimer)
        }
    });
    
    Toast.fire({
        icon: type,
        title: message
    });
}

            // Actualiser les notifications
            $('#refreshBtn').click(function() {
                $('#notificationsList').load('agent/get_notifications.php', function() {
                    // Mettre à jour le compteur après le chargement
                    $.get('get_unread_count.php', function(count) {
                        $('#notificationsCount').text(count);
                    });
                    showToast('Notifications actualisées', 'info');
                });
            });

            // Marquer toutes les notifications comme lues
           // Marquer toutes les notifications comme lues
$('#markAllRead').click(function() {
    Swal.fire({
        title: 'Confirmation',
        text: 'Marquer toutes les notifications comme lues ?',
        icon: 'question',
        showCancelButton: true,
        confirmButtonText: 'Oui, marquer comme lues',
        cancelButtonText: 'Annuler'
    }).then((result) => {
        if (result.isConfirmed) {
            $.post('mark_all_notifications_read.php', { user_id: <?= $_SESSION['user_id'] ?> }, function(response) {
                if (response.success) {
                    $('#notificationsList').load('../get_notifications.php');
                    $('#notificationsCount').text('0');
                    Swal.fire({
                        title: 'Succès',
                        text: 'Toutes les notifications marquées comme lues',
                        icon: 'success',
                        timer: 3000,
                        timerProgressBar: true,
                        showConfirmButton: false
                    });
                } else {
                    Swal.fire({
                        title: 'Erreur',
                        text: response.message || 'Erreur lors du marquage',
                        icon: 'error'
                    });
                }
            }, 'json').fail(function() {
                Swal.fire({
                    title: 'Erreur',
                    text: 'Erreur de connexion',
                    icon: 'error'
                });
            });
        }
    });
})

            // Filtrer les notifications
            $('.filter-btn').click(function() {
                $('.filter-btn').removeClass('active');
                $(this).addClass('active');
                
                const filter = $(this).data('filter');
                $('.notification-item').each(function() {
                    const isUnread = $(this).hasClass('unread');
                    const isReservation = $(this).find('.confirm-reservation-btn').length > 0;
                    
                    let shouldShow = false;
                    
                    if (filter === 'all') shouldShow = true;
                    else if (filter === 'unread') shouldShow = isUnread;
                    else if (filter === 'reservations') shouldShow = isReservation;
                    
                    $(this).toggle(shouldShow);
                });
            });

            // Définir les fonctions globales pour les actions
         // Définir les fonctions globales pour les actions
window.markNotificationAsRead = function(id) {
    $.post('agent/handle_notification.php', {
        action: 'mark_as_read',
        notification_id: id
    }, function(response) {
        if (response.success) {
            $(`[data-id="${id}"]`).removeClass('unread');
            $('#notificationsCount').text(parseInt($('#notificationsCount').text()) - 1);
            Swal.fire({
                title: 'Succès',
                text: 'Notification marquée comme lue',
                icon: 'success',
                timer: 2000,
                timerProgressBar: true,
                showConfirmButton: false
            });
        } else {
            Swal.fire({
                title: 'Erreur',
                text: response.message || 'Erreur',
                icon: 'error'
            });
        }
    }, 'json');
};

            

            window.deleteNotification = function(id) {
    Swal.fire({
        title: 'Confirmation',
        text: 'Supprimer cette notification ?',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'Oui, supprimer',
        cancelButtonText: 'Annuler',
        confirmButtonColor: '#d33'
    }).then((result) => {
        if (result.isConfirmed) {
            $.post('agent/handle_notification.php', {
                action: 'delete',
                notification_id: id
            }, function(response) {
                if (response.success) {
                    $(`[data-id="${id}"]`).remove();
                    Swal.fire({
                        title: 'Supprimée',
                        text: 'Notification supprimée',
                        icon: 'success',
                        timer: 2000,
                        timerProgressBar: true,
                        showConfirmButton: false
                    });
                } else {
                    Swal.fire({
                        title: 'Erreur',
                        text: response.message || 'Erreur',
                        icon: 'error'
                    });
                }
            }, 'json');
        }
    });
};
    </script>
</body>
</html>