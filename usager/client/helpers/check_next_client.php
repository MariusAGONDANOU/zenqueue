<?php

session_start();
require_once(__DIR__ . '/../../../database.php');
require_once(__DIR__ . '/notification_helper.php');


header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Non autorisé']);
    exit();
}

try {
    // Récupérer toutes les files d'attente avec des réservations en attente
    $stmt = $pdo->prepare("
        SELECT r.id as reservation_id, r.client_id, r.file_attente_id, r.position, 
               TIMESTAMPDIFF(MINUTE, NOW(), r.heure_passage) as temps_restant,
               f.agent_id
        FROM reservations r
        JOIN files_attente f ON r.file_attente_id = f.id
        WHERE r.statut = 'en attente'
        ORDER BY r.file_attente_id, r.position
    ");
    $stmt->execute();
    $allReservations = $stmt->fetchAll();

    // Organiser par file d'attente
    $queues = [];
    foreach ($allReservations as $reservation) {
        $queues[$reservation['file_attente_id']][] = $reservation;
    }

    // Pour chaque file d'attente, vérifier qui est le prochain client
    foreach ($queues as $queueId => $reservations) {
        for ($i = 0; $i < count($reservations); $i++) {
            $currentClient = $reservations[$i];
            
            // Si le temps restant est <= 0 et que c'est le premier client
            if ($currentClient['temps_restant'] <= 0 && $currentClient['position'] == 1) {
                // Envoyer notification au client qu'il est son tour
                sendNotification(
                    $currentClient['client_id'],
                    $currentClient['agent_id'],
                    $currentClient['reservation_id'],
                    'Tour de passage',
                    'C\'est votre tour de passage. Veuillez vous présenter à l\'agence.',
                    'reminder'
                );
            }
            
            // Si le temps restant est <= 0 et qu'il y a un client suivant
            if ($currentClient['temps_restant'] <= 0 && isset($reservations[$i+1])) {
                $nextClient = $reservations[$i+1];
                
                // Envoyer notification au client suivant
                sendNotification(
                    $nextClient['client_id'],
                    $currentClient['agent_id'],
                    $nextClient['reservation_id'],
                    'Rappel du tour de passage',
                    'Préparez-vous, vous êtes le prochain client de la file d\'attente que l\'agent devra traiter.',
                    'reminder'
                );
            }
        }
    }

    echo json_encode(['success' => true]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>