<?php
session_start();
require_once '../../database.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'agent') {
    echo json_encode(['success' => false, 'message' => 'Accès non autorisé']);
    exit();
}

// Valider les données
if (empty($_POST['reservation_id']) || empty($_POST['new_status'])) {
    echo json_encode(['success' => false, 'message' => 'Données manquantes']);
    exit();
}

$reservationId = (int)$_POST['reservation_id'];
$newStatus = $_POST['new_status'];

try {
    // Vérifier que la réservation appartient à une file gérée par l'agent
    $stmt = $pdo->prepare("
        SELECT r.id, r.client_id, r.file_attente_id, f.agent_id, s.nom as service_nom
        FROM reservations r
        JOIN files_attente f ON r.file_attente_id = f.id
        JOIN services s ON f.service_id = s.id
        WHERE r.id = ? AND f.agent_id = ?
    ");
    $stmt->execute([$reservationId, $_SESSION['user_id']]);
    $reservation = $stmt->fetch();

    if (!$reservation) {
        throw new Exception("Réservation non trouvée ou non accessible");
    }

    // Mettre à jour le statut de la réservation
    $stmt = $pdo->prepare("
        UPDATE reservations 
        SET statut = ?, date_modification = NOW() 
        WHERE id = ?
    ");
    $stmt->execute([$newStatus, $reservationId]);

    // Envoyer une notification au client
    $statusMessages = [
        'traitée' => 'Votre réservation a été traitée avec succès. Merci de votre confiance!',
        'absente' => 'Vous avez été marqué comme absent pour cette réservation.'
    ];
    
    if (isset($statusMessages[$newStatus])) {
        $stmt = $pdo->prepare("
            INSERT INTO notifications (user_id, sender_id, related_reservation_id, objet, message, type, date_creation)
            VALUES (?, ?, ?, ?, ?, ?, NOW())
        ");
        $stmt->execute([
            $reservation['client_id'],
            $_SESSION['user_id'],
            $reservationId,
            'Réservation ' . $newStatus,
            $statusMessages[$newStatus],
            'status_update'
        ]);
    }

    // Si la réservation est traitée, envoyer une notification au client suivant
    if ($newStatus === 'traitée') {
        // Trouver le prochain client dans la file
        $stmt = $pdo->prepare("
            SELECT r.id, r.client_id
            FROM reservations r
            WHERE r.file_attente_id = ? AND r.statut = 'en attente'
            ORDER BY r.position ASC
            LIMIT 1
        ");
        $stmt->execute([$reservation['file_attente_id']]);
        $nextReservation = $stmt->fetch();

        if ($nextReservation) {
            $stmt = $pdo->prepare("
                INSERT INTO notifications (user_id, sender_id, related_reservation_id, objet, message, type, date_creation)
                VALUES (?, ?, ?, ?, ?, ?, NOW())
            ");
            $stmt->execute([
                $nextReservation['client_id'],
                $_SESSION['user_id'],
                $nextReservation['id'],
                'Tour de passage approchant',
                'Tenez-vous prêt, c\'est bientôt votre tour de passage car vous êtes le prochain client dans la file.',
                'reminder'
            ]);
        }
    }

    echo json_encode(['success' => true]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>