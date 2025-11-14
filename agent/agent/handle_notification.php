<?php
session_start();
require_once '../../database.php';
require_once 'notifications.php';

header('Content-Type: application/json');

try {
    if (!isset($_SESSION['user_id'])) {
        throw new Exception("Non autorisé.");
    }

    if (empty($_POST['action']) || empty($_POST['notification_id'])) {
        throw new Exception("Action ou notification non spécifiée.");
    }

    $action = $_POST['action'];
    $notificationId = (int)$_POST['notification_id'];
    $notificationSystem = new NotificationSystem($pdo);

    // Vérifier que l'utilisateur est bien le destinataire de la notification
    $stmt = $pdo->prepare("SELECT user_id FROM notifications WHERE id = ?");
    $stmt->execute([$notificationId]);
    $notification = $stmt->fetch();

    if (!$notification || $notification['user_id'] != $_SESSION['user_id']) {
        throw new Exception("Notification introuvable ou accès non autorisé.");
    }

    switch ($action) {
        case 'mark_as_read':
            $success = $notificationSystem->markAsRead($notificationId);
            break;

        case 'delete':
            $success = $notificationSystem->deleteNotification($notificationId);
            break;

        case 'confirm_reservation':
            // Récupérer les infos de la notification
            $stmt = $pdo->prepare("SELECT * FROM notifications WHERE id = ?");
            $stmt->execute([$notificationId]);
            $notification = $stmt->fetch();

            // Extraire l'ID de réservation du message
            preg_match('/Position dans la file: (\d+)/', $notification['message'], $matches);
            $position = $matches[1] ?? null;

            if (!$position) {
                throw new Exception("Impossible de déterminer la position dans la file.");
            }

            // Trouver la réservation correspondante
            $stmt = $pdo->prepare("
                SELECT r.*, f.service_id, s.duree_service, f.agent_id
                FROM reservations r
                JOIN files_attente f ON r.file_attente_id = f.id
                JOIN services s ON f.service_id = s.id
                WHERE r.client_id = ? AND r.position = ? AND r.statut = 'en attente'
            ");
            $stmt->execute([$notification['sender_id'], $position]);
            $reservation = $stmt->fetch();

            if (!$reservation) {
                throw new Exception("Réservation introuvable.");
            }

            // Calculer l'heure de passage
            $heurePassage = date('Y-m-d H:i:s', strtotime("+ " . ($position * $reservation['duree_service']) . " minutes"));

            // Mettre à jour la réservation
            $stmt = $pdo->prepare("UPDATE reservations SET statut = 'confirmée', heure_passage_estime = ? WHERE id = ?");
            $stmt->execute([$heurePassage, $reservation['id']]);

            // Créer le ticket
            $stmt = $pdo->prepare("
                INSERT INTO tickets (
                    reservation_id, client_id, file_attente_id, agent_id, agence_id,
                    nom_client, nom_file_attente, nom_agent, nom_agence, statut_file,
                    heure_reservation, position, heure_passage
                ) 
                SELECT 
                    r.id, r.client_id, r.file_attente_id, f.agent_id, s.agence_id,
                    u.nom, f.nom, agent.nom, a.nom, f.statut,
                    r.date_creation, r.position, r.heure_passage_estime
                FROM reservations r
                JOIN files_attente f ON r.file_attente_id = f.id
                JOIN services s ON f.service_id = s.id
                JOIN agences a ON s.agence_id = a.id
                JOIN utilisateurs u ON r.client_id = u.id
                JOIN utilisateurs agent ON f.agent_id = agent.id
                WHERE r.id = ?
            ");
            $stmt->execute([$reservation['id']]);

            // Envoyer une notification au client
            $stmt = $pdo->prepare("
                SELECT 
                    u.nom as client_nom, u.email as client_email,
                    f.nom as file_nom, agent.nom as agent_nom,
                    a.nom as agence_nom, f.statut as file_statut,
                    r.date_creation, r.position, r.heure_passage_estime
                FROM reservations r
                JOIN utilisateurs u ON r.client_id = u.id
                JOIN files_attente f ON r.file_attente_id = f.id
                JOIN utilisateurs agent ON f.agent_id = agent.id
                JOIN services s ON f.service_id = s.id
                JOIN agences a ON s.agence_id = a.id
                WHERE r.id = ?
            ");
            $stmt->execute([$reservation['id']]);
            $ticketInfo = $stmt->fetch();

            $message = "Informations du ticket\n\n";
            $message .= "Nom du client: " . $ticketInfo['client_nom'] . "\n";
            $message .= "File d'attente: " . $ticketInfo['file_nom'] . "\n";
            $message .= "Agent: " . $ticketInfo['agent_nom'] . "\n";
            $message .= "Agence: " . $ticketInfo['agence_nom'] . "\n";
            $message .= "Statut de la file: " . $ticketInfo['file_statut'] . "\n";
            $message .= "Heure de réservation: " . date('H:i', strtotime($ticketInfo['date_creation'])) . "\n";
            $message .= "Date de réservation: " . date('d/m/Y', strtotime($ticketInfo['date_creation'])) . "\n";
            $message .= "Position dans la file: " . $ticketInfo['position'] . "\n";
            $message .= "Heure de passage estimée: " . date('H:i', strtotime($ticketInfo['heure_passage_estime'])) . "\n\n";
            $message .= "Présentez ce ticket à l'agent pour obtenir votre service.";

            $notificationSystem->sendNotification(
                $notification['sender_id'],
                $_SESSION['user_id'],
                "Confirmation de réservation",
                $message
            );

            // Envoyer également un email au client
            $notificationSystem->sendEmailNotification(
                $ticketInfo['client_email'],
                "Confirmation de réservation",
                $message
            );

            $success = true;
            break;

        default:
            throw new Exception("Action non reconnue.");
    }

    if (!$success) {
        throw new Exception("Échec de l'action sur la notification.");
    }

    echo json_encode(['success' => true]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>