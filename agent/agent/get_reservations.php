<?php
session_start();
require_once '../../database.php';

header('Content-Type: application/json');

// Vérifier que l'utilisateur est connecté et est un agent
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'agent') {
    echo json_encode(['error' => 'Accès non autorisé']);
    exit();
}

// Valider les données
if (empty($_GET['file_attente_id'])) {
    echo json_encode(['error' => 'File d\'attente non spécifiée']);
    exit();
}

$fileAttenteId = (int)$_GET['file_attente_id'];

try {
    // Vérifier que l'agent gère bien cette file d'attente
    $stmt = $pdo->prepare("SELECT id FROM files_attente WHERE id = ? AND agent_id = ?");
    $stmt->execute([$fileAttenteId, $_SESSION['user_id']]);
    if (!$stmt->fetch()) {
        throw new Exception("Vous ne gérez pas cette file d'attente");
    }

    // Récupérer les réservations en attente avec l'heure de passage correcte
    $stmt = $pdo->prepare("
    SELECT r.*, u.nom as client_nom
FROM reservations r
JOIN utilisateurs u ON r.client_id = u.id


    WHERE r.file_attente_id = ? 
    AND (
        (r.date_souhaitee IS NULL AND DATE(r.date_creation) = CURDATE()) 
        OR 
        (r.date_souhaitee = CURDATE())
    )
    AND r.statut IN ('en attente', 'traitement')
    ORDER BY r.position ASC
");
    $stmt->execute([$fileAttenteId]);
    $waiting = $stmt->fetchAll();

    // Récupérer les réservations à traiter (temps d'attente écoulé)
    $stmt = $pdo->prepare("
        SELECT r.*, u.nom as client_nom, t.numero_ticket
        FROM reservations r
        JOIN utilisateurs u ON r.client_id = u.id
        LEFT JOIN tickets t ON r.id = t.reservation_id
        WHERE r.file_attente_id = ? AND r.statut = 'en attente' 
        AND r.heure_passage <= NOW()
        ORDER BY r.position ASC
    ");
    $stmt->execute([$fileAttenteId]);
    $to_process = $stmt->fetchAll();

    // Récupérer les réservations traitées
    $stmt = $pdo->prepare("
        SELECT r.*, u.nom as client_nom, t.numero_ticket,
               DATE_FORMAT(r.date_modification, '%d/%m/%Y %H:%i') as date_modification
        FROM reservations r
        JOIN utilisateurs u ON r.client_id = u.id
        LEFT JOIN tickets t ON r.id = t.reservation_id
        WHERE r.file_attente_id = ? AND r.statut = 'traitée'
        ORDER BY r.date_modification DESC
        LIMIT 10
    ");
    $stmt->execute([$fileAttenteId]);
    $processed = $stmt->fetchAll();
    
foreach ($waiting as &$reservation) {
    $heurePassage = new DateTime($reservation['heure_passage']);
    $now = new DateTime();
    $interval = $heurePassage->diff($now);
    $minutes = ($heurePassage > $now) ? $interval->i + ($interval->h * 60) : 0;
    $reservation['temps_restant'] = $minutes;
}

    // Récupérer les réservations absentes
    $stmt = $pdo->prepare("
        SELECT r.*, u.nom as client_nom, t.numero_ticket,
               DATE_FORMAT(r.date_modification, '%d/%m/%Y %H:%i') as date_modification
        FROM reservations r
        JOIN utilisateurs u ON r.client_id = u.id
        LEFT JOIN tickets t ON r.id = t.reservation_id
        WHERE r.file_attente_id = ? AND r.statut = 'absente'
        ORDER BY r.date_modification DESC
        LIMIT 10
    ");
    $stmt->execute([$fileAttenteId]);
    $absent = $stmt->fetchAll();

    echo json_encode([
        'waiting' => $waiting,
        'to_process' => $to_process,
        'processed' => $processed,
        'absent' => $absent
    ]);
} catch (Exception $e) {
    echo json_encode(['error' => $e->getMessage()]);
}
?>