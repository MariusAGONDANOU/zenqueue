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
        throw new Exception("ID file manquant");
    }

    $id = (int)$_POST['id'];
    
    // Vérifier que la file existe
    $stmt = $pdo->prepare("SELECT id FROM files_attente WHERE id = ?");
    $stmt->execute([$id]);
    
    if ($stmt->rowCount() === 0) {
        throw new Exception("File d'attente introuvable");
    }
    
    // Suppression (soft delete)
    $stmt = $pdo->prepare("DELETE FROM files_attente WHERE id = ?");
    $stmt->execute([$id]);
    
    // Journaliser l'action
    $logStmt = $pdo->prepare("INSERT INTO journal_actions (user_id, action, details) VALUES (?, ?, ?)");
    $logStmt->execute([
        $_SESSION['user_id'],
        'Suppression file',
        "Suppression de la file d'attente ID: $id"
    ]);
    
    echo json_encode([
        'success' => true,
        'message' => 'File d\'attente supprimée avec succès'
    ]);
    

} catch (PDOException $e) {
    error_log("Erreur PDO dans delete_file.php: " . $e->getMessage());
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