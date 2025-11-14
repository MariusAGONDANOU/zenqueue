<?php
session_start();
require_once '../../database.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Accès non autorisé']);
    exit();
}

if (empty($_POST['notification_id'])) {
    echo json_encode(['success' => false, 'message' => 'Données manquantes']);
    exit();
}

$notificationId = (int)$_POST['notification_id'];

try {
    // Vérifier que la notification appartient bien à l'utilisateur
    $stmt = $pdo->prepare("SELECT id FROM notifications WHERE id = ? AND user_id = ?");
    $stmt->execute([$notificationId, $_SESSION['user_id']]);
    if (!$stmt->fetch()) {
        throw new Exception("Notification non trouvée");
    }

    // Marquer comme supprimée (soft delete)
    $stmt = $pdo->prepare("UPDATE notifications SET est_supprimee = 1 WHERE id = ?");
    $stmt->execute([$notificationId]);

    echo json_encode(['success' => true, 'message' => 'Notification supprimée avec succès']);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>