<?php
require_once '../../database.php';

header('Content-Type: application/json');

try {
    // Validation des données
    $required = ['nom', 'email', 'role', 'password_action'];
    foreach ($required as $field) {
        if (empty($_POST[$field])) {
            throw new Exception("Le champ $field est requis");
        }
    }

    // Nettoyage des données
    $nom = htmlspecialchars(trim($_POST['nom']));
    $email = filter_var(trim($_POST['email']), FILTER_SANITIZE_EMAIL);
    $telephone = !empty($_POST['telephone']) ? htmlspecialchars(trim($_POST['telephone'])) : '';
    $role = in_array($_POST['role'], ['client', 'agent', 'admin']) ? $_POST['role'] : 'client';
    
    // Vérification de l'email
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        throw new Exception("L'email n'est pas valide");
    }

    // Gestion du mot de passe
    $password_action = $_POST['password_action'];
    $password = null;
    
    if ($password_action === 'change') {
        if (empty($_POST['password'])) {
            throw new Exception("Le nouveau mot de passe n'a pas été validé");
        }
        if (strlen($_POST['password']) < 8) {
            throw new Exception("Le mot de passe doit contenir au moins 8 caractères");
        }
        $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    }

    // Insertion ou mise à jour
    if (!empty($_POST['id'])) {
        // Mise à jour
        $id = (int)$_POST['id'];
        
        if ($password_action === 'keep') {
            // Conserver le mot de passe existant
            $stmt = $pdo->prepare("UPDATE utilisateurs SET nom = ?, email = ?, telephone = ?, role = ? WHERE id = ?");
            $stmt->execute([$nom, $email, $telephone, $role, $id]);
        } else {
            // Mettre à jour avec le nouveau mot de passe
            $stmt = $pdo->prepare("UPDATE utilisateurs SET nom = ?, email = ?, telephone = ?, role = ?, password = ? WHERE id = ?");
            $stmt->execute([$nom, $email, $telephone, $role, $password, $id]);
        }
    } else {
        // Insertion - vérifier si l'email existe déjà
        $stmt = $pdo->prepare("SELECT id FROM utilisateurs WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            throw new Exception("Un utilisateur avec cet email existe déjà");
        }
        
        // Pour une nouvelle création, le mot de passe est obligatoire
        if (empty($_POST['password'])) {
            throw new Exception("Le mot de passe est requis pour un nouvel utilisateur");
        }
        
        $stmt = $pdo->prepare("INSERT INTO utilisateurs (nom, email, telephone, password, role, date_creation) VALUES (?, ?, ?, ?, ?, NOW())");
        $stmt->execute([$nom, $email, $telephone, $password, $role]);
    }

    echo json_encode(['success' => true]);
} catch (PDOException $e) {
    error_log("Erreur SQL: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => "Une erreur est survenue lors de l'enregistrement"]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}