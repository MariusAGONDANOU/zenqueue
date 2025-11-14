<?php
function sendNotification($userId, $senderId, $reservationId, $objet, $message, $type = 'info') {
    global $pdo;
    
    try {
        // Vérifier d'abord si une notification similaire existe déjà
        $stmt = $pdo->prepare("SELECT id FROM notifications 
                              WHERE user_id = ? AND related_reservation_id = ? AND type = ? 
                              AND est_supprimee = 0");
        $stmt->execute([$userId, $reservationId, $type]);
        
        if (!$stmt->fetch()) {
            $stmt = $pdo->prepare("INSERT INTO notifications 
                                  (user_id, sender_id, related_reservation_id, objet, message, type, date_creation)
                                  VALUES (?, ?, ?, ?, ?, ?, NOW())");
            $stmt->execute([$userId, $senderId, $reservationId, $objet, $message, $type]);
        }
        
        return true;
    } catch (Exception $e) {
        error_log("Erreur d'envoi de notification: " . $e->getMessage());
        return false;
    }
}
?>