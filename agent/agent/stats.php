<?php
require_once '../../database.php';

header('Content-Type: application/json');

$agent_id = $_GET['agent_id'] ?? null;
$days = $_GET['days'] ?? 30;
$service = $_GET['service'] ?? '0';

if (!$agent_id) {
    http_response_code(400);
    echo json_encode(['error' => 'Agent ID manquant']);
    exit;
}

// Fonctions identiques à celles dans le fichier principal
function getAgentStatsFiltered($pdo, $agent_id, $days, $service) {
    $stats = [];
    
    // Clients servis
    $query = "SELECT COUNT(*) as count FROM reservations r 
              JOIN files_attente f ON r.file_attente_id = f.id 
              WHERE f.agent_id = ? AND r.statut = 'traitée' 
              AND r.date_creation >= DATE_SUB(NOW(), INTERVAL ? DAY)";
    
    if ($service !== '0') {
        $query .= " AND f.service_id = (SELECT id FROM services WHERE nom = ?)";
    }
    
    $stmt = $pdo->prepare($query);
    $params = [$agent_id, $days];
    if ($service !== '0') $params[] = $service;
    $stmt->execute($params);
    $stats['clients_servis'] = $stmt->fetchColumn();

    // Temps d'attente moyen
    $query = "SELECT AVG(temps_attente) as avg FROM reservations r 
              JOIN files_attente f ON r.file_attente_id = f.id 
              WHERE f.agent_id = ? AND r.statut = 'traitée' 
              AND r.date_creation >= DATE_SUB(NOW(), INTERVAL ? DAY)";
    
    if ($service !== '0') {
        $query .= " AND f.service_id = (SELECT id FROM services WHERE nom = ?)";
    }
    
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $stats['temps_attente_moyen'] = round($stmt->fetchColumn(), 0);

    // Taux de satisfaction
    $query = "SELECT AVG(note) as avg FROM notes_service 
              WHERE agent_id = ?";
    
    if ($service !== '0') {
        $query .= " AND service_id = (SELECT id FROM services WHERE nom = ?)";
        $params = [$agent_id, $service];
    } else {
        $params = [$agent_id];
    }
    
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $stats['taux_satisfaction'] = round(($stmt->fetchColumn() / 5) * 100, 0);

    return $stats;
}

function getDailyActivityFiltered($pdo, $agent_id, $days, $service) {
    $endDate = date('Y-m-d');
    $startDate = date('Y-m-d', strtotime("-$days days"));
    
    $query = "SELECT DATE(r.date_creation) as day, COUNT(*) as count 
              FROM reservations r 
              JOIN files_attente f ON r.file_attente_id = f.id 
              WHERE f.agent_id = ? AND r.date_creation BETWEEN ? AND ?";
    
    if ($service !== '0') {
        $query .= " AND f.service_id = (SELECT id FROM services WHERE nom = ?)";
    }
    
    $query .= " GROUP BY DATE(r.date_creation) ORDER BY day";
    
    $stmt = $pdo->prepare($query);
    $params = [$agent_id, $startDate, $endDate];
    if ($service !== '0') $params[] = $service;
    $stmt->execute($params);
    
    $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Créer un tableau complet pour tous les jours
    $data = [];
    $labels = [];
    $currentDate = new DateTime($startDate);
    $endDateObj = new DateTime($endDate);
    
    while ($currentDate <= $endDateObj) {
        $day = $currentDate->format('Y-m-d');
        $dayLabel = $currentDate->format('j M');
        
        $count = 0;
        foreach ($results as $row) {
            if ($row['day'] == $day) {
                $count = $row['count'];
                break;
            }
        }
        
        $labels[] = $dayLabel;
        $data[] = $count;
        
        $currentDate->modify('+1 day');
    }
    
    return ['labels' => $labels, 'data' => $data];
}

function getServiceDistributionFiltered($pdo, $agent_id, $days) {
    $query = "SELECT s.nom as service, COUNT(r.id) as count 
              FROM reservations r
              JOIN files_attente f ON r.file_attente_id = f.id
              JOIN services s ON f.service_id = s.id
              WHERE f.agent_id = ? AND r.statut = 'traitée'
              AND r.date_creation >= DATE_SUB(NOW(), INTERVAL ? DAY)
              GROUP BY s.nom";
    $stmt = $pdo->prepare($query);
    $stmt->execute([$agent_id, $days]);
    
    $services = [];
    $counts = [];
    
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $services[] = $row['service'];
        $counts[] = $row['count'];
    }
    
    return ['services' => $services, 'counts' => $counts];
}

try {
    $response = [
        'stats' => getAgentStatsFiltered($pdo, $agent_id, $days, $service),
        'activity' => getDailyActivityFiltered($pdo, $agent_id, $days, $service),
        'services' => getServiceDistributionFiltered($pdo, $agent_id, $days)
    ];
    
    echo json_encode($response);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Erreur de base de données: ' . $e->getMessage()]);
}
?>