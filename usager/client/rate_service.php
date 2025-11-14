<?php
session_start();
require_once '../../database.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'client') {
    echo json_encode(['success' => false, 'message' => 'Accès non autorisé']);
    exit();
}

// Valider les données
if (empty($_POST['reservation_id']) || empty($_POST['note']) || !isset($_POST['commentaire'])) {
    echo json_encode(['success' => false, 'message' => 'Données manquantes']);
    exit();
}

$reservationId = (int)$_POST['reservation_id'];
$note = (int)$_POST['note'];
$commentaire = $_POST['commentaire'];

try {
    // Vérifier que la réservation appartient bien au client et est traitée
    $stmt = $pdo->prepare("
        SELECT r.id, r.client_id, r.file_attente_id, f.agent_id, f.service_id
        FROM reservations r
        JOIN files_attente f ON r.file_attente_id = f.id
        WHERE r.id = ? AND r.client_id = ? AND r.statut = 'traitée'
    ");
    $stmt->execute([$reservationId, $_SESSION['user_id']]);
    $reservation = $stmt->fetch();

    if (!$reservation) {
        throw new Exception("Réservation non trouvée ou non éligible pour notation");
    }

    // Vérifier si le client a déjà noté cette réservation
    $stmt = $pdo->prepare("SELECT id FROM notes_service WHERE reservation_id = ? AND client_id = ?");
    $stmt->execute([$reservationId, $_SESSION['user_id']]);
    if ($stmt->fetch()) {
        throw new Exception("Vous avez déjà noté ce service");
    }

    // Enregistrer la note
    $stmt = $pdo->prepare("
        INSERT INTO notes_service (reservation_id, client_id, agent_id, service_id, note, commentaire, date_creation)
        VALUES (?, ?, ?, ?, ?, ?, NOW())
    ");
    $stmt->execute([
        $reservationId,
        $_SESSION['user_id'],
        $reservation['agent_id'],
        $reservation['service_id'],
        $note,
        $commentaire
    ]);

    // Envoyer une notification à l'agent
    $stmt = $pdo->prepare("
        INSERT INTO notifications (user_id, sender_id, related_reservation_id, objet, message, type, date_creation)
        VALUES (?, ?, ?, ?, ?, ?, NOW())
    ");
    $stmt->execute([
        $reservation['agent_id'],
        $_SESSION['user_id'],
        $reservationId,
        'Service noté',
        "Le client a noté votre service avec $note étoiles. Commentaire: $commentaire",
        'rating'
    ]);

    echo json_encode(['success' => true]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>