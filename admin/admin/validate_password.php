<?php
require_once '../../database.php';

header('Content-Type: application/json');

try {
    if (empty($_POST['id']) || empty($_POST['current_password'])) {
        throw new Exception("Données manquantes");
    }

    $id = (int)$_POST['id'];
    $currentPassword = $_POST['current_password'];

    // Récupérer l'utilisateur
    $stmt = $pdo->prepare("SELECT password FROM utilisateurs WHERE id = ?");
    $stmt->execute([$id]);
    $user = $stmt->fetch();

    if (!$user) {
        throw new Exception("Utilisateur non trouvé");
    }

    // Vérifier le mot de passe
    if (!password_verify($currentPassword, $user['password'])) {
        throw new Exception("Mot de passe actuel incorrect");
    }

    echo json_encode(['success' => true]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}