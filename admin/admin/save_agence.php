<?php
require_once '../../database.php';
header('Content-Type: application/json');

try {
    $required = ['nom', 'email', 'telephone', 'adresse', 'jours_ouvrables', 'horaires'];
    foreach ($required as $field) {
        if (empty($_POST[$field])) {
            throw new Exception("Le champ $field est requis");
        }
    }

    $nom = htmlspecialchars(trim($_POST['nom']));
    $email = filter_var(trim($_POST['email']), FILTER_SANITIZE_EMAIL);
    $telephone = htmlspecialchars(trim($_POST['telephone']));
    $adresse = htmlspecialchars(trim($_POST['adresse']));
    $description = !empty($_POST['description']) ? htmlspecialchars(trim($_POST['description'])) : null;
    $jours_ouvrables = htmlspecialchars(trim($_POST['jours_ouvrables']));
    $horaires = htmlspecialchars(trim($_POST['horaires']));

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        throw new Exception("L'email n'est pas valide");
    }

    if (!empty($_POST['id'])) {
        $id = (int)$_POST['id'];
        $stmt = $pdo->prepare("UPDATE agences SET nom = ?, email = ?, telephone = ?, adresse = ?, description = ?, jours_ouvrables = ?, horaires = ?, date_modification = NOW() WHERE id = ?");
        $stmt->execute([$nom, $email, $telephone, $adresse, $description, $jours_ouvrables, $horaires, $id]);
    } else {
        $stmt = $pdo->prepare("SELECT id FROM agences WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            throw new Exception("Une agence avec cet email existe déjà");
        }
        $stmt = $pdo->prepare("INSERT INTO agences (nom, email, telephone, adresse, description, jours_ouvrables, horaires, date_creation) VALUES (?, ?, ?, ?, ?, ?, ?, NOW())");
        $stmt->execute([$nom, $email, $telephone, $adresse, $description, $jours_ouvrables, $horaires]);
    }

    echo json_encode(['success' => true]);
    exit;
} catch (PDOException $e) {
    error_log("Erreur SQL: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => "Une erreur est survenue lors de l'enregistrement"]);
    exit;
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    exit;
}
