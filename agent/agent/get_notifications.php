<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once(__DIR__ . '/../../database.php');
require_once 'notifications.php';

try {
    if (!isset($_SESSION['user_id'])) {
        throw new Exception("Session invalide");
    }

    $notificationSystem = new NotificationSystem($pdo);
    $notifications = $notificationSystem->getUserNotifications($_SESSION['user_id']);

    if (empty($notifications)) {
        echo '<div class="notification-empty">
                <i class="fas fa-bell-slash"></i>
                <p>Vous n\'avez aucune notification</p>
              </div>';
        exit();
    }
} catch (Exception $e) {
    echo '<div class="notification-error">
            <i class="fas fa-exclamation-triangle"></i>
            <p>Erreur: ' . htmlspecialchars($e->getMessage()) . '</p>
          </div>';
    exit();
}
?>

<div class="notification-list">
    <?php foreach ($notifications as $notification): 
        $readClass = $notification['est_lue'] ? 'notification-read' : 'notification-unread';
        $iconClass = '';
        $icon = '';
        
        // Déterminer l'icône selon le type
        switch($notification['type'] ?? 'default') {
            case 'reservation': 
                $icon = 'fa-calendar-check';
                $iconClass = 'notification-type-reservation';
                break;
            case 'rating':
                $icon = 'fa-star';
                $iconClass = 'notification-type-rating';
                break;
            case 'reminder':
                $icon = 'fa-clock';
                $iconClass = 'notification-type-reminder';
                break;
            case 'cancel':
                $icon = 'fa-times-circle';
                $iconClass = 'notification-type-cancel';
                break;
            default:
                $icon = 'fa-info-circle';
                $iconClass = 'notification-type-default';
        }
    ?>
    <div class="notification-item <?= $readClass ?>">
        <div class="notification-icon <?= $iconClass ?>">
            <i class="fas <?= $icon ?>"></i>
        </div>
        
        <div class="notification-content">
            <div class="notification-date"><?= date('d/m/Y à H:i', strtotime($notification['date_creation'])) ?></div>
            <h3 class="notification-title"><?= htmlspecialchars($notification['objet']) ?></h3>
            <div class="notification-message">
                <?= nl2br(htmlspecialchars($notification['message'])) ?>
            </div>
        </div>
        
        <div class="notification-actions">
            <?php if (!$notification['est_lue']): ?>
                <button onclick="markNotificationAsRead(<?= $notification['id'] ?>)" 
                        class="notification-action-btn" title="Marquer comme lue">
                    <i class="fas fa-check-circle"></i>
                </button>
            <?php endif; ?>
            
            <button onclick="deleteNotification(<?= $notification['id'] ?>)" 
                    class="notification-action-btn" title="Supprimer">
                <i class="fas fa-trash-alt"></i>
            </button>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<style>
/* Style général */
.notification-list {
    max-width: 1000px;
    margin: 0 auto;
    padding: 10px;
}

/* Item de notification */
.notification-item {
    display: flex;
    align-items: flex-start;
    background: white;
    border-radius: 10px;
    box-shadow: 0 2px 10px rgba(0, 0, 0, 0.08);
    padding: 15px;
    margin-bottom: 15px;
    transition: all 0.3s ease;
    border-left: 3px solid transparent;
}

.notification-item:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 15px rgba(0, 0, 0, 0.12);
}

.notification-unread {
    border-left-color: #4a90e2;
    background-color: #f8fbff;
}

/* Icône de type */
.notification-icon {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    margin-right: 15px;
    font-size: 18px;
    flex-shrink: 0;
    background-color: rgba(0, 0, 0, 0.05);
}

.notification-type-reservation { color: #2ecc71; }
.notification-type-rating { color: #f39c12; }
.notification-type-reminder { color: #3498db; }
.notification-type-cancel { color: #e74c3c; }
.notification-type-default { color: #95a5a6; }

/* Contenu */
.notification-content {
    flex-grow: 1;
    padding-right: 10px;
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
    background: #f9f9f9;
    padding: 10px;
    border-radius: 5px;
    border-left: 2px solid #eee;
}

/* Actions */
.notification-actions {
    display: flex;
    flex-direction: column;
    gap: 10px;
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

.notification-action-btn:nth-child(2):hover {
    color: #e74c3c;
}

/* États vides/erreurs */
.notification-empty, .notification-error {
    text-align: center;
    padding: 40px 20px;
    color: #95a5a6;
    background: #f9f9f9;
    border-radius: 10px;
    margin: 20px;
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

