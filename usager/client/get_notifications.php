<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once(__DIR__ . '/../../database.php');

if (!isset($_SESSION['user_id'])) {
    die("Accès non autorisé");
}
// Dans get_notifications.php

$userId = $_SESSION['user_id'];

try {
    $stmt = $pdo->prepare("
        SELECT n.*, u.nom as sender_name
        FROM notifications n
        LEFT JOIN utilisateurs u ON n.sender_id = u.id
        WHERE n.user_id = ? AND n.est_supprimee = 0
        ORDER BY n.date_creation DESC
    ");
    $stmt->execute([$userId]);
    $notifications = $stmt->fetchAll();

    if (empty($notifications)) {
        echo '<div class="notification-empty">
                <i class="fas fa-bell-slash"></i>
                <p>Aucune notification</p>
              </div>';
        exit();
    }

    foreach ($notifications as $notification) {
        $readClass = $notification['est_lue'] ? 'notification-read' : 'notification-unread';
        $typeIcon = '';
        $typeColor = '';
        
        switch ($notification['type']) {
            case 'reservation':
                $typeIcon = 'fa-ticket-alt';
                $typeColor = 'notification-type-reservation';
                break;
            case 'rating':
                $typeIcon = 'fa-star';
                $typeColor = 'notification-type-rating';
                break;
            case 'reminder':
                $typeIcon = 'fa-clock';
                $typeColor = 'notification-type-reminder';
                break;
            case 'cancel':
                $typeIcon = 'fa-times-circle';
                $typeColor = 'notification-type-cancel';
                break;
            default:
                $typeIcon = 'fa-info-circle';
                $typeColor = 'notification-type-default';
        }

        echo '<div class="notification-item ' . $readClass . '">
                <div class="notification-type-icon ' . $typeColor . '">
                    <i class="fas ' . $typeIcon . '"></i>
                </div>
                
                <div class="notification-content">
                    <div class="notification-date">' . date('d/m/Y à H:i', strtotime($notification['date_creation'])) . '</div>
                    <h3 class="notification-title">' . htmlspecialchars($notification['objet']) . '</h3>
                    <p class="notification-message">' . htmlspecialchars($notification['message']) . '</p>
                </div>
                
                <div class="notification-actions">';
        
        if (!$notification['est_lue']) {
            echo '<button data-action="mark-read" style="background-color: rgba(18, 153, 243, 0.1); color:#3498db;" data-id="' . $notification['id'] . '" class="notification-action-btn" title="Marquer comme lue">
                    <i class="fas fa-check-circle"></i>
                  </button>';
        }
        
        echo '<button data-action="delete" style="background-color: rgba(231, 76, 60, 0.1); color:#e74c3c;" data-id="' . $notification['id'] . '" class="notification-action-btn" title="Supprimer">
                    <i class="fas fa-trash-alt"></i>
                  </button>
                </div>
              </div>';
    }
} catch (PDOException $e) {
    echo '<div class="notification-error">
            <i class="fas fa-exclamation-triangle"></i>
            <p>Erreur lors du chargement des notifications</p>
          </div>';
}
?>

<!-- STYLE PERSONNALISÉ -->
<style>
/* Style de base */
.notification-item {
    display: flex;
    align-items: flex-start;
    background-color: #ffffff;
    border-radius: 10px;
    box-shadow: 0 3px 15px rgba(0, 0, 0, 0.05);
    padding: 18px;
    margin-bottom: 15px;
    position: relative;
    transition: all 0.3s ease;
    border-left: 3px solid transparent;
}

.notification-item:hover {
    transform: translateY(-3px);
    box-shadow: 0 5px 20px rgba(0, 0, 0, 0.1);
}

.notification-unread {
    border-left-color: #4a90e2;
    background-color: #f8fbff;
}

.notification-read {
    opacity: 0.9;
}

/* Icône de type */
.notification-type-icon {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    margin-right: 15px;
    font-size: 18px;
    flex-shrink: 0;
}

.notification-type-reservation { 
    background-color: rgba(46, 204, 113, 0.1);
    color: #2ecc71;
}
.notification-type-rating { 
    background-color: rgba(243, 156, 18, 0.1);
    color: #f39c12;
}
.notification-type-reminder { 
    background-color: rgba(52, 152, 219, 0.1);
    color: #3498db;
}
.notification-type-cancel { 
    background-color: rgba(231, 76, 60, 0.1);
    color: #e74c3c;
}
.notification-type-default { 
    background-color: rgba(149, 165, 166, 0.1);
    color: #95a5a6;
}

/* Contenu */
.notification-content {
    flex-grow: 1;
}

.notification-date {
    font-size: 12px;
    color: #7f8c8d;
    margin-bottom: 5px;
    font-weight: 500;
}

.notification-title {
    font-size: 15px;
    font-weight: 600;
    color: #2c3e50;
    margin: 0 0 8px 0;
}

.notification-message {
    font-size: 14px;
    color: #34495e;
    line-height: 1.5;
    margin: 0;
}

/* Actions */
.notification-actions {
    display: flex;
    flex-direction: column;
    gap: 10px;
    margin-left: 15px;
}

.notification-action-btn {
    width: 32px;
    height: 32px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    background: none;
    border: none;
    cursor: pointer;
    transition: all 0.2s ease;
    color: #95a5a6;
    font-size: 14px;
}

.notification-action-btn:hover {
    background-color: #f5f7fa;
    color: #4a90e2;
}

.notification-action-btn[data-action="delete"]:hover {
    color: #e74c3c;
}

/* États vides/erreurs */
.notification-empty, .notification-error {
    text-align: center;
    padding: 50px 20px;
    color: #95a5a6;
}

.notification-empty i, .notification-error i {
    font-size: 40px;
    margin-bottom: 15px;
    opacity: 0.5;
}

.notification-error {
    color: #e74c3c;
}

.notification-error i {
    color: #e74c3c;
    opacity: 1;
}
</style>
