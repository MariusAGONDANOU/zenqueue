<?php
session_start();
require_once '../database.php';

// Vérification de l'authentification
if (!isset($_SESSION['user_id'])) {
    header('Location: connexion.php');
    exit();
}

$unreadCount = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND est_lue = 0 AND est_supprimee = 0");
$unreadCount->execute([$_SESSION['user_id']]);
$unreadCount = $unreadCount->fetchColumn();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>VODAHO - Notifications</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="style.css">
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
/* Style pour les modales SweetAlert */
.swal2-popup {
    border-radius: 12px !important;
}

.swal2-title {
    font-size: 1.5rem !important;
    color: var(--text) !important;
}

.swal2-content {
    font-size: 1rem !important;
    color: var(--text) !important;
}

.swal2-confirm {
    background-color: var(--primary) !important;
    border: none !important;
    padding: 10px 24px !important;
    border-radius: 8px !important;
}

.swal2-cancel {
    background-color: #6c757d !important;
    border: none !important;
    padding: 10px 24px !important;
    border-radius: 8px !important;
}

/* Style pour les formulaires dans les modales */
.form-check {
    display: flex;
    align-items: center;
    margin-bottom: 12px;
}

.form-check-input {
    margin-right: 10px;
    width: 18px;
    height: 18px;
}

.form-check-label {
    font-size: 0.95rem;
    color: var(--text);
    user-select: none;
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
   
        .notification-item {
            transition: all 0.3s ease;
            cursor: pointer;
        }
        .notification-item:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }
        .notification-unread {
            background-color: #f0f9ff;
            border-left: 4px solid #3b82f6;
        }
        .notification-reservation {
            border-left-color: #3b82f6;
        }
        .notification-rating {
            border-left-color: #f59e0b;
        }
        .notification-reminder {
            border-left-color: #10b981;
        }
        .notification-cancel {
            border-left-color: #ef4444;
        }
        
        .dark-mode .notification-unread {
            background-color: #1e3a8a;
        }
        .dark-mode .notification-item {
            background-color: #1f2937;
            color: #f3f4f6;
        }
        .mobile-menu-btn {
    display: none; /* Caché par défaut - visible seulement sur mobile */
    position: fixed;
    top: 15px;
    left: 15px;
    z-index: 1000;
    width: 40px;
    height: 40px;
    border-radius: 50%;
    background: var(--primary);
    color: white;
    border: none;
    font-size: 1.2rem;
    cursor: pointer;
    justify-content: center;
    align-items: center;
    box-shadow: 0 2px 10px rgba(0,0,0,0.2);
}

@media (max-width: 992px) {
    .mobile-menu-btn {
        display: flex; /* Visible seulement sur mobile/tablette */
    }
}
    </style>
</head>
<body>
    <?php include 'sidebar.php'; ?>
    <button class="mobile-menu-btn" id="mobileMenuBtn">
        <i class="fas fa-bars"></i>
    </button>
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
                        <button class="action-btn" id="settingsBtn" title="Paramètres">
                            <i class="fas fa-cog"></i>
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
                    <button class="filter-btn" data-filter="reservation">Réservations</button>
                    <button class="filter-btn" data-filter="rating">Notes</button>
                    <button class="filter-btn" data-filter="reminder">Rappels</button>
                    <button class="filter-btn" data-filter="cancel">Annulations</button>
                </div>

                <!-- Liste des notifications -->
                <div class="notifications-container">
                    <div class="notifications-header">
                        <div class="notifications-count">
                            <span id="notificationsCount"><?= $unreadCount ?></span> notifications non lues
                        </div>
                        <button class="mark-all-read" id="markAllRead" title="Tout marquer comme lu">
    <i class="fas fa-check-double"></i> Marquer tout comme lu
</button>

                    </div>

                    <div class="notifications-list" id="notificationsList">
                        <?php include 'client/get_notifications.php'; ?>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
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

            // Fonction pour charger les notifications depuis le backend
            function loadNotifications() {
                fetch('client/get_notifications.php')
                    .then(response => response.text())
                    .then(data => {
                        document.getElementById('notificationsList').innerHTML = data;
                        // updateNotificationsCount();
                        attachNotificationHandlers();
                        setupFilterButtons();
                    });
            }

//             // Mettre à jour le compteur de notifications
//            function updateNotificationsCount() {
//     const allNotifications = document.querySelectorAll('.notification-item');
//     const unreadNotifications = document.querySelectorAll('.notification-item.unread');

//     const visibleNotifications = Array.from(allNotifications).filter(n => n.style.display !== 'none');
//     const visibleUnread = Array.from(unreadNotifications).filter(n => n.style.display !== 'none');

//     document.getElementById('notificationsCount').textContent = visibleNotifications.length;

//     // Mettre à jour badge s'il existe
//     const badge = document.querySelector('.page-title .badge');
//     if (badge) {
//         badge.textContent = visibleUnread.length + ' non lues';
//     }

//     // Gérer message "aucune notification"
//     const noNotifications = document.getElementById('noNotifications');
//     if (visibleNotifications.length === 0) {
//         if (!noNotifications) {
//             const noDiv = document.createElement('div');
//             noDiv.id = 'noNotifications';
//             noDiv.className = 'no-notifications';
//             noDiv.innerHTML = `
//                 <i class="fas fa-bell-slash"></i>
//                 <h3>Aucune notification</h3>
//                 <p>Vous n'avez aucune notification correspondant à ce filtre.</p>
//             `;
//             document.getElementById('notificationsList').appendChild(noDiv);
//         }
//     } else if (noNotifications) {
//         noNotifications.remove();
//     }
// }


            // Attacher les gestionnaires d'événements aux notifications
            function attachNotificationHandlers() {
                // Marquer comme lue au clic sur la notification
                document.querySelectorAll('.notification-item').forEach(item => {
                    item.addEventListener('click', function(e) {
                        if (e.target.closest('.notification-action-btn')) return;
                        
                        const notificationId = this.dataset.id;
                        if (this.classList.contains('unread')) {
                            markNotificationAsRead(notificationId);
                        }
                        
                        // Ouvrir le lien associé si disponible
                        const link = this.dataset.link;
                        if (link) {
                            window.location.href = link;
                        }
                    });
                });
            }

            // Fonction pour marquer une notification comme lue
function markNotificationAsRead(notificationId) {
    fetch('client/mark_notification_read.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: 'notification_id=' + notificationId
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            const notification = document.querySelector(`.notification-item[data-id="${notificationId}"]`);
            if (notification && notification.classList.contains('unread')) {
                notification.classList.remove('unread');
                // updateNotificationsCount();
                
                // Si le filtre est sur "Non lues", masquer la notif
                const activeFilter = document.querySelector('.filter-btn.active').dataset.filter;
                if (activeFilter === 'unread') {
                    notification.style.display = 'none';
                }
            }
        }
    });
}
// Fonction pour supprimer une notification
function deleteNotification(notificationId) {
    Swal.fire({
        title: 'Confirmation',
        text: 'Êtes-vous sûr de vouloir supprimer cette notification ?',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'Oui, supprimer',
        cancelButtonText: 'Annuler',
        confirmButtonColor: '#d33',
        reverseButtons: true
    }).then((result) => {
        if (result.isConfirmed) {
            fetch('client/delete_notification.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'notification_id=' + notificationId
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    const notification = document.querySelector(`.notification-item[data-id="${notificationId}"]`);
                    if (notification) {
                        notification.remove();
                        // updateNotificationsCount();
                        Swal.fire({
                            title: 'Supprimée',
                            text: 'La notification a été supprimée',
                            icon: 'success',
                            timer: 2000,
                            timerProgressBar: true,
                            showConfirmButton: false
                        });
                    }
                } else {
                    Swal.fire({
                        title: 'Erreur',
                        text: data.message || 'Une erreur est survenue',
                        icon: 'error'
                    });
                }
            });
        }
    });
}


           // Marquer toutes comme lues
document.getElementById('markAllRead').addEventListener('click', function() {
    const unreadNotifications = document.querySelectorAll('.notification-item.unread');
    if (unreadNotifications.length === 0) {
        Swal.fire({
            title: 'Aucune notification',
            text: 'Vous n\'avez aucune notification non lue',
            icon: 'info',
            confirmButtonText: 'OK'
        });
        return;
    }

    Swal.fire({
        title: 'Confirmation',
        text: 'Marquer toutes les notifications comme lues ?',
        icon: 'question',
        showCancelButton: true,
        confirmButtonText: 'Oui, marquer',
        cancelButtonText: 'Annuler',
        reverseButtons: true
    }).then((result) => {
        if (result.isConfirmed) {
            const formData = new FormData();
            formData.append('action', 'mark_all_read');
            
            Swal.fire({
                title: 'Traitement en cours',
                html: 'Marquage des notifications comme lues...',
                allowOutsideClick: false,
                didOpen: () => {
                    Swal.showLoading();
                }
            });

            fetch('client/mark_notification_read.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    unreadNotifications.forEach(item => {
                        item.classList.remove('unread');
                    });
                    // updateNotificationsCount();
                    Swal.fire({
                        title: 'Succès',
                        text: 'Toutes les notifications ont été marquées comme lues',
                        icon: 'success',
                        timer: 2000,
                        timerProgressBar: true,
                        showConfirmButton: false
                    });
                } else {
                    Swal.fire({
                        title: 'Erreur',
                        text: data.message || 'Une erreur est survenue',
                        icon: 'error'
                    });
                }
            });
        }
    });
});

            // Configurer les boutons de filtre
            function setupFilterButtons() {
                const filterBtns = document.querySelectorAll('.filter-btn');
                
                filterBtns.forEach(btn => {
                    btn.addEventListener('click', function() {
                        filterBtns.forEach(b => b.classList.remove('active'));
                        this.classList.add('active');
                        
                        const filter = this.getAttribute('data-filter');
                        filterNotifications(filter);
                    });
                });
            }

            // Filtrer les notifications
            function filterNotifications(filter) {
                const notifications = document.querySelectorAll('.notification-item');
                let visibleCount = 0;
                
                notifications.forEach(item => {
                    const isUnread = item.classList.contains('unread');
                    const type = item.dataset.type;
                    
                    let shouldShow = false;
                    
                    if (filter === 'all') shouldShow = true;
                    else if (filter === 'unread') shouldShow = isUnread;
                    else shouldShow = type === filter;
                    
                    item.style.display = shouldShow ? 'flex' : 'none';
                    if (shouldShow) visibleCount++;
                });
                
                document.getElementById('notificationsCount').textContent = visibleCount;
                
                // Afficher un message si aucune notification
                const noNotifications = document.getElementById('noNotifications');
                if (visibleCount === 0) {
                    if (!noNotifications) {
                        const noNotificationsDiv = document.createElement('div');
                        noNotificationsDiv.className = 'no-notifications';
                        noNotificationsDiv.id = 'noNotifications';
                        noNotificationsDiv.innerHTML = `
                            <i class="fas fa-bell-slash"></i>
                            <h3>Aucune notification</h3>
                            <p>Vous n'avez aucune notification correspondant à ce filtre.</p>
                        `;
                        document.getElementById('notificationsList').appendChild(noNotificationsDiv);
                    }
                } else if (noNotifications) {
                    noNotifications.remove();
                }
            }

            // Actualiser les notifications
            document.getElementById('refreshBtn').addEventListener('click', function() {
                loadNotifications();
            });

            // Paramètres des notifications
document.getElementById('settingsBtn').addEventListener('click', function() {
    Swal.fire({
        title: 'Paramètres des notifications',
        html: `
            <div style="text-align:left; margin-top:1rem;">
                <div class="form-check">
                    <input type="checkbox" id="email-notifs" class="form-check-input" checked>
                    <label for="email-notifs" class="form-check-label">Notifications par email</label>
                </div>
                <div class="form-check mt-2">
                    <input type="checkbox" id="push-notifs" class="form-check-input" checked>
                    <label for="push-notifs" class="form-check-label">Notifications push</label>
                </div>
                <div class="form-check mt-2">
                    <input type="checkbox" id="sound-notifs" class="form-check-input">
                    <label for="sound-notifs" class="form-check-label">Son des notifications</label>
                </div>
            </div>
        `,
        showCancelButton: true,
        confirmButtonText: 'Enregistrer',
        cancelButtonText: 'Annuler',
        reverseButtons: true,
        focusConfirm: false,
        preConfirm: () => {
            return {
                email: document.getElementById('email-notifs').checked,
                push: document.getElementById('push-notifs').checked,
                sound: document.getElementById('sound-notifs').checked
            }
        }
    }).then((result) => {
        if (result.isConfirmed) {
            // Enregistrer les préférences
            const settings = result.value;
            fetch('client/save_notification_settings.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify(settings)
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    Swal.fire({
                        title: 'Succès',
                        text: 'Vos préférences ont été enregistrées',
                        icon: 'success',
                        timer: 2000,
                        timerProgressBar: true,
                        showConfirmButton: false
                    });
                }
            });
        }
    });
});

            // Gestion des clics sur les actions de notification
            document.addEventListener('click', function(e) {
                // Gestion marquer comme lue
                if (e.target.closest('[data-action="mark-read"]')) {
                    e.preventDefault();
                    e.stopPropagation();
                    const btn = e.target.closest('[data-action="mark-read"]');
                    const notificationId = btn.dataset.id;
                    markNotificationAsRead(notificationId);
                }
                
                // Gestion suppression
                if (e.target.closest('[data-action="delete"]')) {
                    e.preventDefault();
                    e.stopPropagation();
                    const btn = e.target.closest('[data-action="delete"]');
                    const notificationId = btn.dataset.id;
                    deleteNotification(notificationId);
                }
            });

            // Charger les notifications au démarrage
            loadNotifications();

            // Vérifier périodiquement les tours de passage
            function checkNextClient() {
                fetch('client/helpers/check_next_client.php')
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            // Recharger les notifications si des nouvelles ont été ajoutées
                            loadNotifications();
                        }
                    });
            }

            // Actualiser périodiquement (toutes les 30 secondes)
            setInterval(loadNotifications, 3000);
            
            // Vérifier les tours de passage toutes les minutes
            setInterval(checkNextClient, 60000);
        });
        document.addEventListener('DOMContentLoaded', function() {
    const mobileMenuBtn = document.getElementById('mobileMenuBtn');
    const sidebar = document.querySelector('.sidebar');
    
    if (mobileMenuBtn && sidebar) {
        mobileMenuBtn.addEventListener('click', function() {
            sidebar.classList.toggle('active');
            this.classList.toggle('active');
        });
    }
});
    </script>
</body>
</html>