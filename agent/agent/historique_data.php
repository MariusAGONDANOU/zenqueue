<?php
session_start();
require_once '../../database.php';

// Vérifier que l'utilisateur est un agent connecté
if (!isset($_SESSION['user_id']) ){
    die(json_encode(['error' => 'Non authentifié']));
}

$agentId = $_SESSION['user_id'];

// Récupérer les paramètres de filtrage
$filters = [
    'start_date' => $_GET['start_date'] ?? null,
    'end_date' => $_GET['end_date'] ?? null,
    'status' => $_GET['status'] ?? null
];

// Requête pour récupérer les interventions de l'agent
$query = "SELECT 
    r.id, 
    r.date_creation as date_intervention,
    r.heure_passage,
    r.statut,
    r.temps_attente,
    s.nom as service_nom,
    u_client.nom as client_nom,
    u_client.email as client_email,
    n.note,
    n.commentaire
FROM reservations r
JOIN files_attente f ON r.file_attente_id = f.id
JOIN services s ON f.service_id = s.id
JOIN utilisateurs u_client ON r.client_id = u_client.id
LEFT JOIN notes_service n ON r.id = n.reservation_id AND n.agent_id = f.agent_id
WHERE f.agent_id = :agent_id";

// Ajouter les filtres
if ($filters['start_date']) {
    $query .= " AND DATE(r.date_creation) >= :start_date";
}
if ($filters['end_date']) {
    $query .= " AND DATE(r.date_creation) <= :end_date";
}
if ($filters['status']) {
    $query .= " AND r.statut = :status";
}

$query .= " ORDER BY r.date_creation DESC";

$stmt = $pdo->prepare($query);
$stmt->bindParam(':agent_id', $agentId);

if ($filters['start_date']) {
    $stmt->bindParam(':start_date', $filters['start_date']);
}
if ($filters['end_date']) {
    $stmt->bindParam(':end_date', $filters['end_date']);
}
if ($filters['status']) {
    $stmt->bindParam(':status', $filters['status']);
}

$stmt->execute();
$interventions = $stmt->fetchAll();

// Récupérer les statistiques de l'agent
$statsQuery = "SELECT 
    COUNT(r.id) as total_interventions,
    AVG(r.temps_attente) as temps_moyen,
    AVG(n.note) as satisfaction_moyenne,
    SUM(CASE WHEN r.statut = 'traitée' THEN 1 ELSE 0 END) as interventions_terminees
FROM reservations r
JOIN files_attente f ON r.file_attente_id = f.id
LEFT JOIN notes_service n ON r.id = n.reservation_id AND n.agent_id = f.agent_id
WHERE f.agent_id = :agent_id";

$statsStmt = $pdo->prepare($statsQuery);
$statsStmt->bindParam(':agent_id', $agentId);
$statsStmt->execute();
$stats = $statsStmt->fetch();

header('Content-Type: application/json');
echo json_encode([
    'interventions' => $interventions,
    'stats' => $stats
]);
?>