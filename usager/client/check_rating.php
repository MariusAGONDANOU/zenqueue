<?php
session_start();
require_once '../../database.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'client') {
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
    // Vérifier si le client a déjà noté cette réservation
    $stmt = $pdo->prepare("
        SELECT id 
        FROM notes_service 
        WHERE reservation_id = ? AND client_id = ?
    ");
    $stmt->execute([$reservationId, $_SESSION['user_id']]);
    
    echo json_encode([
        'success' => true,
        'already_rated' => $stmt->fetch() !== false
    ]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>