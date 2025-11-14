<?php
session_start();
require_once '../../database.php';
require_once 'helpers/notification_helper.php';

if (!isset($_SESSION['user_id'])) {
    die("Accès non autorisé");
}

$clientId = $_SESSION['user_id'];

try {
    $stmt = $pdo->prepare("
    SELECT r.*, 
        t.numero_ticket,
        f.nom as file_nom, 
        s.nom as service_nom,
        u.nom as agent_nom, 
        a.nom as agence_nom, 
        s.duree_service,
        TIMESTAMPDIFF(MINUTE, NOW(), r.heure_passage) as temps_restant,
        DATE_FORMAT(r.heure_passage, '%H:%i') as heure_passage_format,
        DATE_FORMAT(r.date_souhaitee, '%d/%m/%Y') as date_souhaitee_format,
        n.id as note_id
    FROM reservations r
    JOIN files_attente f ON r.file_attente_id = f.id
    JOIN services s ON f.service_id = s.id
    JOIN utilisateurs u ON f.agent_id = u.id
    JOIN agences a ON s.agence_id = a.id
    LEFT JOIN tickets t ON t.reservation_id = r.id
    LEFT JOIN notes_service n ON n.reservation_id = r.id AND n.client_id = ?
    WHERE r.client_id = ? 
    AND (
        r.statut = 'en attente' 
        OR (r.statut = 'traitée' AND n.id IS NULL)
    )
    ORDER BY 
        CASE WHEN r.statut = 'en attente' THEN 0 ELSE 1 END,
        CASE WHEN r.date_souhaitee IS NULL OR r.date_souhaitee = CURDATE() THEN 0 ELSE 1 END,
        r.position ASC
");
$stmt->execute([$clientId, $clientId]);
    $reservations = $stmt->fetchAll();

    if (empty($reservations)) {
        echo '<div class="no-reservations-message">
                <i class="fas fa-ticket-alt"></i>
                <p>Aucune réservation trouvée</p>
              </div>';
        exit();
    }

    foreach ($reservations as $reservation) {
        $statusClass = '';
        switch ($reservation['statut']) {
            case 'en attente': $statusClass = 'status-pending'; break;
            case 'traitée': $statusClass = 'status-completed'; break;
            case 'annulée': $statusClass = 'status-cancelled'; break;
            case 'absente': $statusClass = 'status-absent'; break;
            default: $statusClass = 'status-default';
        }

        $agenceType = strtolower(str_replace(' ', '-', $reservation['agence_nom']));
        $headerColor = match ($agenceType) {
            'btp' => 'var(--btp-color)',
            'commerce' => 'var(--commerce-color)',
            'assurance' => 'var(--assurance-color)',
            'stylisme' => 'var(--stylisme-color)',
            'agro-business' => 'var(--agro-color)',
            default => 'var(--primary)'
        };

        echo '<div class="ticket-card">
                <div class="ticket-header" style="background: '.$headerColor.'">
                    <span class="ticket-branch">'.htmlspecialchars($reservation['agence_nom']).'</span>
                    <span class="ticket-number">'.htmlspecialchars($reservation['numero_ticket'] ?? 'N/A').'</span>
                </div>
                <div class="ticket-body">
                    <div class="ticket-info">
                        <p><i class="fas fa-tag"></i> '.htmlspecialchars($reservation['service_nom']).'</p>
                        <p><i class="fas fa-user"></i> '.htmlspecialchars($reservation['agent_nom']).'</p>
                        <p><i class="fas fa-calendar-alt"></i> '.date('d/m/Y H:i', strtotime($reservation['date_creation'])).'</p>';

        if ($reservation['statut'] === 'en attente' && empty($reservation['date_souhaitee'])) {
            echo '<div class="horizontal-icons">
                    <span><i class="fas fa-hourglass-half"></i> '.max(0, $reservation['temps_restant']).' min</span>
                    <span><i class="fas fa-clock"></i> '.$reservation['heure_passage_format'].'</span>
                  </div>';
        }

        if (!empty($reservation['date_souhaitee_format'])) {
            echo '<p><i class="fas fa-calendar-day"></i> '.$reservation['date_souhaitee_format'].'</p>';
        }

        echo '</div>
                    <div class="ticket-qr">
                        <img src="https://api.qrserver.com/v1/create-qr-code/?size=150x150&data='.urlencode('Réservation #'.$reservation['id']).'" alt="QR Code">
                    </div>
                </div>';

      echo '<div class="ticket-status">
        <div class="status-info">
            <p>Statut: <span class="'.$statusClass.'">'.htmlspecialchars($reservation['statut']).'</span></p>';

if ($reservation['statut'] === 'en attente') {
    $stmtTotal = $pdo->prepare("SELECT COUNT(*) FROM reservations WHERE file_attente_id = ? AND statut = 'en attente'");
    $stmtTotal->execute([$reservation['file_attente_id']]);
    $totalFile = $stmtTotal->fetchColumn();

    echo '<p class="position-text">Position : <span>'.$reservation['position'].' / '.$totalFile.'</span></p>';
}

        echo '</div>
            </div>
            <div class="ticket-actions">';

        if ($reservation['statut'] === 'en attente' || $reservation['statut'] === 'traitement') {
    echo '<button style="background-color: rgba(18, 153, 243, 0.1); color: var(--primary); padding: 8px 12px; border-radius: 6px; font-size: 0.8rem; font-weight: 500; display: flex; align-items: center; gap: 5px; cursor: pointer;" onclick="downloadTicket('.$reservation['id'].')">
            <i class="fas fa-download"></i> Télécharger
        </button>';
}

        if ($reservation['statut'] === 'en attente' && $reservation['temps_restant'] > 0) {
    echo '<button style="background-color: rgba(231, 76, 60, 0.1); color: var(--danger);  padding: 8px 12px; border-radius: 6px; font-size: 0.8rem; font-weight: 500; display: flex; align-items: center; gap: 5px; cursor: pointer;" onclick="cancelReservation('.$reservation['id'].')">
            <i class="fas fa-times"></i> Annuler
        </button>';
}

        $stmtCheckRating = $pdo->prepare("SELECT id FROM notes_service WHERE reservation_id = ? AND client_id = ?");
        $stmtCheckRating->execute([$reservation['id'], $clientId]);
        $alreadyRated = $stmtCheckRating->fetch();

       if ($reservation['statut'] === 'traitée' && !$alreadyRated) {
    echo '<button style="background-color: rgba(243, 156, 18, 0.1); color: var(--warning);  padding: 8px 12px; border-radius: 6px; font-size: 0.8rem; font-weight: 500; display: flex; align-items: center; gap: 5px; cursor: pointer;" onclick="openRateModal('.$reservation['id'].')">
            <i class="fas fa-star"></i> Noter
        </button>';
}

        echo '</div>
            </div>';
    }

} catch (PDOException $e) {
    echo '<div class="error-message">
            <i class="fas fa-exclamation-circle"></i>
            <p>Erreur lors du chargement des réservations</p>
          </div>';
}
?>

<style>
    /* Texte position */
.position-text {
    font-weight: 500;
    font-size: 0.85rem;
    color: var(--primary);
}
.position-text span {
    color: var(--primary);
}

/* Conteneur principal */
.tickets-container {
    font-family: 'Poppins', sans-serif;
    color: var(--text);
    max-width: 800px;
    margin: 0 auto;
    padding: 20px;
}

/* Carte de ticket */
.ticket-card {
    background: white;
    border-radius: var(--border-radius);
    overflow: hidden;
    box-shadow: var(--card-shadow);
    margin-bottom: 20px;
    transition: transform 0.3s ease;
}

.dark-mode .ticket-card {
    background: var(--dark);
}

.ticket-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 10px 25px rgba(0,0,0,0.1);
}

/* En-tête du ticket */
.ticket-header {
    padding: 12px 15px;
    color: white;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.ticket-branch {
    font-weight: 600;
    font-size: 1rem;
}

.ticket-number {
    font-size: 0.85rem;
    opacity: 0.9;
}

/* Corps du ticket */
.ticket-body {
    display: flex;
    padding: 15px;
}

.ticket-info {
    flex: 1;
}

.ticket-info p {
    margin-bottom: 8px;
    font-size: 0.9rem;
    display: flex;
    align-items: center;
    gap: 8px;
}

.ticket-info i {
    width: 16px;
    text-align: center;
    color: var(--primary);
}

.ticket-qr {
    width: 100px;
    display: flex;
    justify-content: center;
    align-items: center;
}

.ticket-qr img {
    width: 80px;
    height: 80px;
    object-fit: contain;
}

/* Statut du ticket */
.ticket-status {
    padding: 10px 15px;
    border-top: 1px solid rgba(0,0,0,0.05);
    border-bottom: 1px solid rgba(0,0,0,0.05);
}

.dark-mode .ticket-status {
    border-color: rgba(255,255,255,0.1);
}

.status-info {
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.status-info p {
    font-size: 0.85rem;
}

/* Badges de statut */
.status-pending {
    
    font-weight: 500;
}

.status-completed {
    color: var(--success);
    font-weight: 500;
}

.status-cancelled {
    color: var(--danger);
    font-weight: 500;
}
 .status-pending {
            background: rgba(243, 156, 18, 0.1);
            color: var(--warning);
        }

        .status-completed {
            background: rgba(46, 204, 113, 0.1);
            color: var(--success);
        }

        .status-cancelled {
            background: rgba(231, 76, 60, 0.1);
            color: var(--danger);
        }
.status-absent {
    color: var(--danger);
    font-weight: 500;
}

.status-default {
    color: var(--text);
    font-weight: 500;
}

/* Actions du ticket */
.ticket-actions {
    padding: 10px 15px;
    display: flex;
    gap: 10px;
    justify-content: flex-end;
}

.ticket-actions button {
    padding: 8px 12px;
    border: none;
    border-radius: var(--border-radius);
    font-size: 0.8rem;
    cursor: pointer;
    display: flex;
    align-items: center;
    gap: 5px;
    transition: all 0.2s ease;
}

.ticket-actions button:hover {
    opacity: 0.9;
    transform: translateY(-1px);
}



/* Message quand aucune réservation */
.no-reservations-message {
    text-align: center;
    padding: 40px 20px;
    color: var(--text);
    opacity: 0.7;
}

.no-reservations-message i {
    font-size: 2rem;
    margin-bottom: 15px;
    color: var(--primary);
    opacity: 0.5;
}

.no-reservations-message p {
    font-weight: 500;
    font-size: 1rem;
}

/* Message d'erreur */
.error-message {
    text-align: center;
    padding: 40px 20px;
    color: var(--danger);
}

.error-message i {
    font-size: 2rem;
    margin-bottom: 15px;
}

.error-message p {
    font-weight: 500;
}

/* Responsive */
@media (max-width: 600px) {
    .ticket-body {
        flex-direction: column;
    }
    
    .ticket-qr {
        width: 100%;
        margin-top: 15px;
        justify-content: flex-start;
    }
    
    .ticket-actions {
        flex-wrap: wrap;
        justify-content: center;
    }
    
    .ticket-actions button {
        flex: 1;
        justify-content: center;
    }
}

/* Ajout pour affichage côte à côte */
.horizontal-icons {
    display: flex;
    gap: 15px;
    margin-top: 10px;
    font-size: 0.85rem;
    color: var(--text);
}
.horizontal-icons i {
    color: var(--primary);
    margin-right: 4px;
}
</style>
