<?php
require_once '../../database.php';

header('Content-Type: application/json');

try {
    // Validation des données
    $required = ['nom', 'service_id', 'agent_id', 'capacite_max', 'statut'];
    foreach ($required as $field) {
        if (empty($_POST[$field])) {
            throw new Exception("Le champ $field est requis");
        }
    }

    // Nettoyage des données
    $nom = htmlspecialchars(trim($_POST['nom']));
    $service_id = (int)$_POST['service_id'];
    $agent_id = (int)$_POST['agent_id'];
    $capacite_max = (int)$_POST['capacite_max'];
    $statut = in_array($_POST['statut'], ['active', 'suspendue', 'en pause']) ? $_POST['statut'] : 'active';

    // Insertion ou mise à jour
    if (!empty($_POST['id'])) {
        // Mise à jour
        $id = (int)$_POST['id'];
        $stmt = $pdo->prepare("UPDATE files_attente SET nom = ?, service_id = ?, agent_id = ?, capacite_max = ?, statut = ?, date_modification = NOW() WHERE id = ?");
        $stmt->execute([$nom, $service_id, $agent_id, $capacite_max, $statut, $id]);
    } else {
        // Insertion
        $stmt = $pdo->prepare("INSERT INTO files_attente (nom, service_id, agent_id, capacite_max, statut, date_creation) VALUES (?, ?, ?, ?, ?, NOW())");
        $stmt->execute([$nom, $service_id, $agent_id, $capacite_max, $statut]);
    }

    echo json_encode(['success' => true]);
} catch (PDOException $e) {
    error_log("Erreur SQL: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => "Une erreur est survenue lors de l'enregistrement"]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}