<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once(__DIR__ . '/../../database.php');

class NotificationSystem {
    private $pdo;

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    // Envoyer une notification
    public function sendNotification($userId, $senderId, $objet, $message) {
        try {
            $stmt = $this->pdo->prepare("INSERT INTO notifications (user_id, sender_id, objet, message) VALUES (?, ?, ?, ?)");
            $stmt->execute([$userId, $senderId, $objet, $message]);
            return $this->pdo->lastInsertId();
        } catch (PDOException $e) {
            error_log("Erreur lors de l'envoi de la notification: " . $e->getMessage());
            return false;
        }
    }

    // Marquer une notification comme lue
    public function markAsRead($notificationId) {
        try {
            $stmt = $this->pdo->prepare("UPDATE notifications SET est_lue = 1 WHERE id = ?");
            return $stmt->execute([$notificationId]);
        } catch (PDOException $e) {
            error_log("Erreur lors du marquage comme lue: " . $e->getMessage());
            return false;
        }
    }

    // Supprimer une notification
    public function deleteNotification($notificationId) {
        try {
            $stmt = $this->pdo->prepare("DELETE FROM notifications WHERE id = ?");
            return $stmt->execute([$notificationId]);
        } catch (PDOException $e) {
            error_log("Erreur lors de la suppression: " . $e->getMessage());
            return false;
        }
    }

    // Récupérer les notifications d'un utilisateur
    public function getUserNotifications($userId) {
        try {
            $stmt = $this->pdo->prepare("SELECT * FROM notifications WHERE user_id = ? AND est_supprimee = 0 ORDER BY date_creation DESC");
            $stmt->execute([$userId]);
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            error_log("Erreur lors de la récupération: " . $e->getMessage());
            return [];
        }
    }

    // Envoyer un email de notification
   public function sendEmailNotification($to, $subject, $message) {
    $headers = "From: noreply@zenqueue.com\r\n";
    $headers .= "Content-Type: text/plain; charset=UTF-8\r\n";

    // Supprimer tout affichage d’erreur avec le @
    $success = @mail($to, $subject, $message, $headers);

    // Journaliser les échecs si nécessaire
    if (!$success) {
        error_log("Échec de l'envoi de l'email à $to avec le sujet '$subject'.");
    }

    return $success;
}

}
?>