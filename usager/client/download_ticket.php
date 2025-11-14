<?php
require_once '../../fpdf/fpdf.php';
require_once '../../database.php';

session_start();
if (!isset($_SESSION['user_id'])) {
    die("Accès non autorisé");
}

$reservationId = $_GET['id'] ?? 0;

try {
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
        WHERE r.id = ? AND r.client_id = ?
    ");
    $stmt->execute([$reservationId, $_SESSION['user_id']]);
    $ticket = $stmt->fetch();

    if (!$ticket) {
        die("Ticket non trouvé");
    }

    // Création PDF format reçu 80x150 mm (≈ 226 x 425 points)
    $pdf = new FPDF('P', 'mm', [80, 150]);
    $pdf->AddPage();
    $pdf->SetMargins(5, 5, 5);

    // Couleurs
    $primary = [106, 17, 203];
    $accent = [255, 0, 204];
    $text = [33, 33, 33];
    $gray = [120, 120, 120];

    $pdf->SetFont('Arial', 'B', 11);
    $pdf->SetTextColor(...$primary);
    $pdf->Cell(0, 6, utf8_decode('ZenQueue'), 0, 1, 'C');
    $pdf->SetFont('Arial', '', 9);
    $pdf->SetTextColor(...$gray);
    $pdf->Cell(0, 5, utf8_decode("Ticket de réservation"), 0, 1, 'C');

    $pdf->Ln(2);
    $pdf->SetDrawColor(220, 220, 220);
    $pdf->Line(5, $pdf->GetY(), 75, $pdf->GetY());
    $pdf->Ln(3);

    // Fonction champ
    function champ($pdf, $label, $val) {
        $pdf->SetFont('Arial', 'B', 8);
        $pdf->SetTextColor(60, 60, 60);
        $pdf->Cell(25, 5, utf8_decode($label), 0, 0);
        $pdf->SetFont('Arial', '', 8);
        $pdf->SetTextColor(20, 20, 20);
        $pdf->MultiCell(0, 5, utf8_decode($val), 0, 1);
    }

    champ($pdf, "Ticket N°:", $ticket['numero_ticket']);
    champ($pdf, "Nom client:", $ticket['client_nom']);
    champ($pdf, "Agence:", $ticket['agence_nom']);
    champ($pdf, "Service:", $ticket['service_nom']);
    champ($pdf, "Agent:", $ticket['agent_nom']);
    champ($pdf, "Date:", date('d/m/Y H:i', strtotime($ticket['date_creation'])));

    if ($ticket['statut'] === 'en attente') {
        champ($pdf, "Position:", $ticket['position']);
        champ($pdf, "Temps attente:", $ticket['temps_attente'] . " min");
        champ($pdf, "Heure passage:", (new DateTime($ticket['heure_passage']))->format('H:i'));
    }

    champ($pdf, "Statut:", ucfirst($ticket['statut']));

    $pdf->Ln(2);
    $pdf->SetFont('Arial', 'I', 7);
    $pdf->SetTextColor(...$gray);
    $pdf->MultiCell(0, 4, utf8_decode("Pièces requises: " . $ticket['pieces_requises']), 0);

    if ($ticket['statut'] === 'traitée') {
        $pdf->Ln(3);
        $pdf->SetFont('Arial', 'I', 7);
        $pdf->SetTextColor(100, 100, 100);
        $pdf->MultiCell(0, 4, utf8_decode(" Merci de noter notre service depuis votre interface client."), 0, 'C');
    }

    // Pied
    $pdf->Ln(3);
    $pdf->SetFont('Arial', 'I', 7);
    $pdf->SetTextColor(180, 180, 180);
    $pdf->Cell(0, 4, utf8_decode("ZenQueue - Gestion intelligente des files"), 0, 1, 'C');

    $pdf->Output('D', 'ticket_' . $ticket['numero_ticket'] . '.pdf');
} catch (Exception $e) {
    die("Erreur lors de la génération : " . $e->getMessage());
}
