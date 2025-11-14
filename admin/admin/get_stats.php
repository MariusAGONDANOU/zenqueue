<?php
session_start();
require_once '../../database.php';

header('Content-Type: application/json');

$stats = [
    'total_clients' => $pdo->query("SELECT COUNT(*) FROM utilisateurs WHERE role = 'client' AND est_supprime = 0")->fetchColumn(),
    'total_agents' => $pdo->query("SELECT COUNT(*) FROM utilisateurs WHERE role = 'agent' AND est_supprime = 0")->fetchColumn(),
    'total_agences' => $pdo->query("SELECT COUNT(*) FROM agences WHERE est_supprime = 0")->fetchColumn(),
    'active_files' => $pdo->query("SELECT COUNT(*) FROM files_attente WHERE statut = 'active' AND est_supprime = 0")->fetchColumn(),
    'recent_reservations_count' => $pdo->query("SELECT COUNT(*) FROM reservations WHERE DATE(date_creation) = CURDATE()")->fetchColumn()
];

echo json_encode($stats);