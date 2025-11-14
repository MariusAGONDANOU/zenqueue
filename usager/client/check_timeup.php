<?php
session_start();
require_once '../database.php';
require_once 'helpers/notification_helper.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Non autorisé']);
    exit();
}

try {
    // Récupérer les réservations du client où le temps restant est <= 0 et statut est "en attente"
    $stmt = $pdo->prepare("
        SELECT id 
        FROM reservations 
        WHERE client_id = ? 
        AND statut = 'en attente' 
        AND TIMESTAMPDIFF(MINUTE, NOW(), heure_passage) <= 0
    ");
    $stmt->execute([$_SESSION['user_id']]);
    $reservations = $stmt->fetchAll();

    foreach ($reservations as $reservation) {
        // Vérifier si la notification existe déjà
        $stmt = $pdo->prepare("
            SELECT id FROM notifications 
            WHERE related_reservation_id = ? 
            AND type = 'timeup' 
            AND est_supprimee = 0
        ");
        $stmt->execute([$reservation['id']]);
        
        if (!$stmt->fetch()) {
            // Envoyer la notification
            sendNotification(
                $_SESSION['user_id'],
                $_SESSION['user_id'], // Le client est l'émetteur dans ce cas
                $reservation['id'],
                'Appel pour passage physique à l\'agence',
                'C\'est votre tour de passage.',
                'timeup'
            );
        }
    }

    echo json_encode(['success' => true]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>