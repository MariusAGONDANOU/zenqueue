<?php
require_once '../../database.php';

header('Content-Type: application/json');

try {
    // Validation des données
    $required = ['nom', 'agence_id', 'duree_service', 'max_files'];
    foreach ($required as $field) {
        if (empty($_POST[$field])) {
            throw new Exception("Le champ $field est requis");
        }
    }

    // Nettoyage des données
    $nom = htmlspecialchars(trim($_POST['nom']));
    $agence_id = (int)$_POST['agence_id'];
    $duree_service = (int)$_POST['duree_service'];
    $max_files = (int)$_POST['max_files'];
    $max_clients_jour = !empty($_POST['max_clients_jour']) ? (int)$_POST['max_clients_jour'] : null;
    $pieces_requises = !empty($_POST['pieces_requises']) ? htmlspecialchars(trim($_POST['pieces_requises'])) : null;
    $description = !empty($_POST['description']) ? htmlspecialchars(trim($_POST['description'])) : null;

    // Vérification de l'agence
    $stmt = $pdo->prepare("SELECT id FROM agences WHERE id = ? AND est_supprime = 0");
    $stmt->execute([$agence_id]);
    if (!$stmt->fetch()) {
        throw new Exception("L'agence sélectionnée n'existe pas ou a été supprimée");
    }

    // Insertion ou mise à jour
    if (!empty($_POST['id'])) {
        // Mise à jour
        $id = (int)$_POST['id'];
        $stmt = $pdo->prepare("UPDATE services SET nom = ?, agence_id = ?, duree_service = ?, max_files = ?, max_clients_jour = ?, pieces_requises = ?, description = ?, date_modification = NOW() WHERE id = ?");
        $stmt->execute([$nom, $agence_id, $duree_service, $max_files, $max_clients_jour, $pieces_requises, $description, $id]);
    } else {
        // Insertion
        $stmt = $pdo->prepare("INSERT INTO services (nom, agence_id, duree_service, max_files, max_clients_jour, pieces_requises, description, date_creation) VALUES (?, ?, ?, ?, ?, ?, ?, NOW())");
        $stmt->execute([$nom, $agence_id, $duree_service, $max_files, $max_clients_jour, $pieces_requises, $description]);
    }

    echo json_encode(['success' => true]);
} catch (PDOException $e) {
    error_log("Erreur SQL: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => "Une erreur est survenue lors de l'enregistrement"]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}