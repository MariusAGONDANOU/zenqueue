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
        throw new Exception("ID agence manquant");
    }

    $id = (int)$_POST['id'];
    
    // Vérifier d'abord si l'agence existe et n'est pas déjà supprimée
    $stmt = $pdo->prepare("SELECT id FROM agences WHERE id = ?");
    $stmt->execute([$id]);
    
    if ($stmt->rowCount() === 0) {
        throw new Exception("Agence introuvable");
    }
    
    // Soft delete (marquage comme supprimé)
    $stmt = $pdo->prepare("UPDATE agences SET est_supprime = 1 WHERE id = ?");
    $stmt->execute([$id]);
    
    // Journaliser l'action
    $logStmt = $pdo->prepare("INSERT INTO journal_actions (user_id, action, details) VALUES (?, ?, ?)");
    $logStmt->execute([
        $_SESSION['user_id'],
        'Suppression agence',
        "Suppression de l'agence ID: $id"
    ]);
    
    echo json_encode([
        'success' => true,
        'message' => 'Agence supprimée avec succès'
    ]);
    

} catch (PDOException $e) {
    error_log("Erreur PDO dans delete_agence.php: " . $e->getMessage());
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