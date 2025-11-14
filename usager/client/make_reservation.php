<?php
session_start();
require_once '../../database.php';
require_once 'helpers/notification_helper.php';

header('Content-Type: application/json');

// Vérifier que l'utilisateur est connecté et est un client
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'client') {
    echo json_encode(['success' => false, 'message' => 'Accès non autorisé']);
    exit();
}

// Vérifier si le client a déjà une réservation en attente
$stmt = $pdo->prepare("SELECT id FROM reservations WHERE client_id = ? AND statut = 'en attente'");
$stmt->execute([$_SESSION['user_id']]);
if ($stmt->fetch()) {
    echo json_encode(['success' => false, 'message' => 'Vous avez déjà une réservation en attente']);
    exit();
}

// Valider les données
if (empty($_POST['queue_id'])) {
    echo json_encode(['success' => false, 'message' => 'File d\'attente non spécifiée']);
    exit();
}

$queueId = (int)$_POST['queue_id'];

try {
    // Vérifier si c'est une réservation future
    $isFutureReservation = !empty($_POST['reservation_date']);
    $reservationDate = $isFutureReservation ? $_POST['reservation_date'] : null;

    // Vérifier la capacité de la file d'attente
    $stmt = $pdo->prepare("
        SELECT f.capacite_max, COUNT(r.id) as current_clients, s.duree_service, f.agent_id
        FROM files_attente f
        LEFT JOIN reservations r ON r.file_attente_id = f.id AND r.statut = 'en attente'
        JOIN services s ON f.service_id = s.id
        WHERE f.id = ?
        GROUP BY f.id
    ");
    $stmt->execute([$queueId]);
    $queue = $stmt->fetch();

    if (!$queue) {
        throw new Exception("File d'attente non trouvée");
    }

    if ($queue['current_clients'] >= $queue['capacite_max']) {
        throw new Exception("Capacité maximale atteinte, veuillez sélectionner une autre file d'attente");
    }

    // Calcul de la position et du temps d'attente
    if ($isFutureReservation) {
    $temps_attente = 0;
    $heure_passage = NULL;
    $date_souhaitee = $_POST['reservation_date'];
    
    // Calculer la position uniquement pour les réservations de même date
    $stmt = $pdo->prepare("
            SELECT COUNT(id) as count 
            FROM reservations 
            WHERE file_attente_id = ? 
            AND statut = 'en attente' 
            AND date_souhaitee = ?
        ");
        $stmt->execute([$queueId, $date_souhaitee]);
        $count = $stmt->fetch()['count'];
        $position = $count + 1;
    } else {
        // Pour les réservations instantanées (aujourd'hui)
        $stmt = $pdo->prepare("
            SELECT COUNT(id) as count 
            FROM reservations 
            WHERE file_attente_id = ? 
            AND statut = 'en attente' 
            AND (date_souhaitee IS NULL OR date_souhaitee = CURDATE())
        ");
        $stmt->execute([$queueId]);
        $count = $stmt->fetch()['count'];
        $position = $count + 1;
        
        $temps_attente = $position * $queue['duree_service'];
        $heure_passage = new DateTime('now', new DateTimeZone('Africa/Porto-Novo'));
        $heure_passage->add(new DateInterval('PT'.$temps_attente.'M'));
        $heure_passage = $heure_passage->format('Y-m-d H:i:s');
    }

    // Créer la réservation
    $stmt = $pdo->prepare("
        INSERT INTO reservations (client_id, file_attente_id, position, temps_attente, heure_passage, statut, date_creation, date_souhaitee)
        VALUES (?, ?, ?, ?, ?, 'en attente', NOW(), ?)
    ");
    $stmt->execute([$_SESSION['user_id'], $queueId, $position, $temps_attente, $heure_passage, $reservationDate]);
    $reservationId = $pdo->lastInsertId();

    // Créer le ticket
    $numeroTicket = 'TKT-' . strtoupper(uniqid());
    $stmt = $pdo->prepare("
        INSERT INTO tickets (reservation_id, client_id, file_attente_id, agent_id, agence_id, numero_ticket)
        SELECT ?, r.client_id, r.file_attente_id, f.agent_id, s.agence_id, ?
        FROM reservations r
        JOIN files_attente f ON r.file_attente_id = f.id
        JOIN services s ON f.service_id = s.id
        WHERE r.id = ?
    ");
    $stmt->execute([$reservationId, $numeroTicket, $reservationId]);
    $ticketId = $pdo->lastInsertId();

    // Envoyer une notification au client
    $clientMessage = "Votre réservation a été enregistrée. Position: $position, Temps d'attente estimé: $temps_attente minutes";
    sendNotification($_SESSION['user_id'], $_SESSION['user_id'], $reservationId, 'Réservation enregistrée', $clientMessage, 'reservation');
    
    // Envoyer une notification à l'agent
    sendNotification($queue['agent_id'], $_SESSION['user_id'], $reservationId, 'Nouvelle réservation',  "Un nouveau client a réservé dans votre file d'attente. Position: $position", 'reservation');

    // Journaliser l'action
    $stmt = $pdo->prepare("
        INSERT INTO journal_actions (user_id, action, details, date_creation)
        VALUES (?, ?, ?, NOW())
    ");
    $stmt->execute([$_SESSION['user_id'], 'Demande de réservation', "Demande de réservation pour la file d'attente ID: $queueId"]);

    echo json_encode(['success' => true, 'ticket_id' => $ticketId]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>