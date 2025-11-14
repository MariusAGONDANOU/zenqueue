<?php
session_start();
require_once '../../database.php';

header('Content-Type: application/json');

try {
    // Vérifier si l'utilisateur est admin
    if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
        throw new Exception("Accès non autorisé");
    }

    if (empty($_POST['id'])) {
        throw new Exception("ID service manquant");
    }

    $id = (int)$_POST['id'];
    
    // Vérifier que le service existe et n'est pas déjà supprimé
    $stmt = $pdo->prepare("SELECT id FROM services WHERE id = ?");
    $stmt->execute([$id]);
    
    if ($stmt->rowCount() === 0) {
        throw new Exception("Service introuvable");
    }
    
    // Soft delete (marquage comme supprimé)
    $stmt = $pdo->prepare("UPDATE services SET est_supprime = 1 WHERE id = ?");
    $stmt->execute([$id]);
    
    // Journaliser l'action
    $logStmt = $pdo->prepare("INSERT INTO journal_actions (user_id, action, details) VALUES (?, ?, ?)");
    $logStmt->execute([
        $_SESSION['user_id'],
        'Suppression service',
        "Suppression du service ID: $id"
    ]);
    
    echo json_encode([
        'success' => true,
        'message' => 'Service supprimé avec succès'
    ]);
    

} catch (PDOException $e) {
    error_log("Erreur PDO dans delete_service.php: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Erreur de base de données'
    ]);
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}