<?php
session_start();
require_once '../../database.php';

// Vérifier que l'utilisateur est connecté
if (!isset($_SESSION['user_id'])) {
    die("Accès non autorisé");
}

// Valider les données
if (empty($_POST['ticket_id'])) {
    die("Ticket non spécifié");
}

$ticketId = (int)$_POST['ticket_id'];

try {
    // Récupérer les informations du ticket
    $stmt = $pdo->prepare("
        SELECT t.*, u.nom as client_nom, u.email as client_email,
               f.nom as file_nom, s.nom as service_nom, 
               ag.nom as agent_nom, a.nom as agence_nom,
               r.position, r.temps_attente, r.heure_passage, r.statut,
               r.date_creation, s.pieces_requises
        FROM tickets t
        JOIN utilisateurs u ON t.client_id = u.id
        JOIN files_attente f ON t.file_attente_id = f.id
        JOIN services s ON f.service_id = s.id
        JOIN utilisateurs ag ON f.agent_id = ag.id
        JOIN agences a ON s.agence_id = a.id
        JOIN reservations r ON t.reservation_id = r.id
        WHERE t.id = ?
    ");
    $stmt->execute([$ticketId]);
    $ticket = $stmt->fetch();

    if (!$ticket) {
        throw new Exception("Ticket non trouvé");
    }

    // Envoyer l'email
    $to = $ticket['client_email'];
    $subject = "Réservation effectuée : ticket émis";
    
    $message = "
    <html>
    <head>
        <style>
            body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
            .ticket { border: 1px solid #ddd; border-radius: 5px; padding: 20px; max-width: 600px; margin: 0 auto; }
            .header { background-color: #3b82f6; color: white; padding: 10px; text-align: center; border-radius: 5px 5px 0 0; }
            .info { margin-bottom: 15px; }
            .label { font-weight: bold; display: inline-block; width: 150px; }
            .footer { margin-top: 20px; font-size: 0.8em; text-align: center; color: #777; }
        </style>
    </head>
    <body>
        <div class='ticket'>
            <div class='header'>
                <h2>ZenQueue - Votre ticket de réservation</h2>
            </div>
            
            <div class='info'><span class='label'>Numéro du ticket:</span> {$ticket['numero_ticket']}</div>
            <div class='info'><span class='label'>Nom du client:</span> {$ticket['client_nom']}</div>
            <div class='info'><span class='label'>Service:</span> {$ticket['service_nom']}</div>
            <div class='info'><span class='label'>Agent:</span> {$ticket['agent_nom']}</div>
            <div class='info'><span class='label'>Agence:</span> {$ticket['agence_nom']}</div>
            <div class='info'><span class='label'>Pièces requises:</span> {$ticket['pieces_requises']}</div>
            
            <div class='info'><span class='label'>Position dans la file:</span> {$ticket['position']}</div>
            <div class='info'><span class='label'>Temps d'attente:</span> {$ticket['temps_attente']} minutes</div>
            <div class='info'><span class='label'>Heure de passage:</span> ".date('H:i', strtotime($ticket['heure_passage']))."</div>
            <div class='info'><span class='label'>Statut:</span> {$ticket['statut']}</div>
            <div class='info'><span class='label'>Date de réservation:</span> ".date('d/m/Y H:i', strtotime($ticket['date_creation']))."</div>
            
            <div class='footer'>
                <p>ZenQueue - Système de gestion de files d'attente</p>
            </div>
        </div>
    </body>
    </html>
    ";

    // En production, utilisez une bibliothèque comme PHPMailer
    $headers = "MIME-Version: 1.0" . "\r\n";
    $headers .= "Content-type:text/html;charset=UTF-8" . "\r\n";
    $headers .= 'From: ZenQueue <no-reply@zenqueue.com>' . "\r\n";
    
    mail($to, $subject, $message, $headers);

    // Enregistrer la notification
    $stmt = $pdo->prepare("
        INSERT INTO notifications (user_id, sender_id, related_reservation_id, objet, message, type, date_creation)
        VALUES (?, ?, ?, ?, ?, ?, NOW())
    ");
    $stmt->execute([
        $ticket['client_id'],
        $ticket['agent_id'],
        $ticket['reservation_id'],
        'Réservation effectuée',
        "Votre réservation pour le service {$ticket['service_nom']} a été enregistrée. Numéro de ticket: {$ticket['numero_ticket']}",
        'reservation'
    ]);

    echo "Email envoyé avec succès";
} catch (Exception $e) {
    error_log("Erreur d'envoi d'email: " . $e->getMessage());
    echo "Erreur lors de l'envoi de l'email";
}
?>