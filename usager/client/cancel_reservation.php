<?php
session_start();
require_once '../../database.php';
require_once 'helpers/notification_helper.php';

header('Content-Type: application/json');

// Vérifier que l'utilisateur est connecté et est un client
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Accès non autorisé']);
    exit();
}

// Valider les données
if (empty($_POST['reservation_id'])) {
    echo json_encode(['success' => false, 'message' => 'Données manquantes']);
    exit();
}

$reservationId = (int)$_POST['reservation_id'];

try {
    // Vérifier que la réservation appartient bien au client et est en attente
    $stmt = $pdo->prepare("
        SELECT id FROM reservations 
        WHERE id = ? AND client_id = ? AND statut = 'en attente'
    ");
    $stmt->execute([$reservationId, $_SESSION['user_id']]);
    $reservation = $stmt->fetch();

    if (!$reservation) {
        throw new Exception("Réservation non trouvée ou non annulable");
    }

    // Mettre à jour le statut de la réservation
    $stmt = $pdo->prepare("
        UPDATE reservations 
        SET statut = 'annulée', date_modification = NOW() 
        WHERE id = ?
    ");
    $stmt->execute([$reservationId]);

    // Envoyer une notification au client
    sendNotification($_SESSION['user_id'], $_SESSION['user_id'], $reservationId, 'Réservation annulée', 'Vous avez annulé votre réservation.', 'cancel');

    // Journaliser l'action
    $stmt = $pdo->prepare("
        INSERT INTO journal_actions (user_id, action, details, date_creation)
        VALUES (?, ?, ?, NOW())
    ");
    $stmt->execute([
        $_SESSION['user_id'],
        "Annulation réservation",
        "Annulation de la réservation ID: $reservationId"
    ]);

    echo json_encode(['success' => true]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>