<?php
require_once '../../database.php';

$queueId = $_GET['id'] ?? 0;

try {
    // Récupérer les détails de la file d'attente avec comptage séparé
    $stmt = $pdo->prepare("
        SELECT f.*, u.nom as agent_nom, u.telephone as agent_telephone,
               s.nom as service_nom, a.nom as agence_nom,
               COUNT(CASE WHEN r.date_souhaitee IS NULL OR r.date_souhaitee = CURDATE() THEN r.id END) as clients_en_attente,
               s.duree_service
        FROM files_attente f
        JOIN utilisateurs u ON f.agent_id = u.id
        JOIN services s ON f.service_id = s.id
        JOIN agences a ON s.agence_id = a.id
        LEFT JOIN reservations r ON r.file_attente_id = f.id AND r.statut = 'en attente'
        WHERE f.id = ? AND f.est_supprime = 0
        GROUP BY f.id
    ");
    $stmt->execute([$queueId]);
    $queue = $stmt->fetch();

    if (!$queue) {
        echo '<div class="queue-error">
                <i class="fas fa-exclamation-circle"></i>
                <p>File d\'attente non trouvée ou supprimée</p>
              </div>';
        exit();
    }
} catch (PDOException $e) {
    die("Erreur de base de données : " . $e->getMessage());
}
?>

<div class="queue-details-container">
    <div class="queue-header gradient-bg">
        <h3 class="queue-title"><?php echo htmlspecialchars($queue['nom']); ?></h3>
        <p class="queue-service">
            <i class="fas fa-tag"></i> <?php echo htmlspecialchars($queue['service_nom']); ?>
        </p>
        <p class="queue-agency">
            <i class="fas fa-building"></i> <?php echo htmlspecialchars($queue['agence_nom']); ?>
        </p>
    </div>

    <div class="queue-grid">
        <div class="queue-card agent-card">
            <h6 class="card-title"><i class="fas fa-user-tie"></i> </h6>
            <p class="agent-name"><?php echo htmlspecialchars($queue['agent_nom']); ?></p>
            <!-- <p class="agent-phone"><?php echo htmlspecialchars($queue['agent_telephone']); ?></p> -->
        </div>
        
        <div class="queue-card capacity-card">
            <h5 class="card-title"><i class="fas fa-users"></i></h5>
            <p class="capacity-count">
                <?php echo $queue['clients_en_attente']; ?> / <?php echo $queue['capacite_max']; ?> clients
            </p>
            <div class="capacity-bar-container">
                <div class="capacity-bar" style="width: <?php echo min(100, ($queue['clients_en_attente'] / $queue['capacite_max']) * 100); ?>%"></div>
            </div>
        </div>
    </div>

    <div class="queue-card status-card">
        <h4 class="card-title"><i class="fas fa-info-circle"></i> Statut</h4>
        <span class="status-badge status-<?php echo htmlspecialchars($queue['statut']); ?>">
            <?php echo htmlspecialchars($queue['statut']); ?>
        </span>
        <?php if ($queue['statut'] === 'en pause'): ?>
            <p class="status-message">La file sera reprise bientôt</p>
        <?php endif; ?>
    </div>

    <div class="reservation-action">
        <button onclick="makeReservation(<?php echo $queue['id']; ?>)" 
                class="reservation-button gradient-btn">
            <i class="fas fa-ticket-alt"></i> Réserver instantanément
        </button>
        <button onclick="openFutureReservationModal(<?php echo $queue['id']; ?>)"
                class="reservation-button future-btn">
            <i class="fas fa-calendar-day"></i> Réserver à une date souhaitée
        </button>
    </div>
</div>

<!-- <script>
function makeReservation(queueId) {
    $.post('client/make_reservation.php', { queue_id: queueId }, function(response) {
        if (response.success) {
            alert('Réservation effectuée avec succès');
            loadClientReservations();
            closeModal('queue-details-modal');
            sendTicketEmail(response.ticket_id);
        } else {
            alert(response.message);
        }
    }, 'json');
}

function sendTicketEmail(ticketId) {
    $.post('client/send_ticket_email.php', { ticket_id: ticketId });
}

function openFutureReservationModal(queueId) {
    // Implémentez cette fonction selon vos besoins
    console.log("Ouverture de la modal pour la réservation future pour la file", queueId);
}
</script> -->

<style>
/* Styles généraux */
.queue-details-container {
    font-family: 'Poppins', sans-serif;
    color: var(--text);
    max-width: 600px;
    margin: 0 auto;
    padding: 15px;
}

/* En-tête de la file d'attente */
.queue-header {
    padding: 15px;
    border-radius: var(--border-radius);
    margin-bottom: 20px;
    color: white;
    box-shadow: 0 4px 15px rgba(106, 17, 203, 0.2);
}

.queue-title {
    font-size: 1.5rem;
    font-weight: 600;
    margin-bottom: 10px;
}

.queue-service, .queue-agency {
    display: flex;
    align-items: center;
    gap: 8px;
    font-size: 0.95rem;
}

.queue-service i, .queue-agency i {
    opacity: 0.8;
}

.queue-agency {
    font-size: 0.85rem;
    margin-top: 8px;
    opacity: 0.9;
}

/* Grille d'informations */
.queue-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 15px;
    margin-bottom: 15px;
}

/* Cartes d'information */
.queue-card {
    background: white;
    border-radius: var(--border-radius);
    padding: 15px;
    box-shadow: var(--card-shadow);
    border: 1px solid rgba(0,0,0,0.05);
}

.dark-mode .queue-card {
    background: var(--dark);
    border-color: rgba(255,255,255,0.1);
}

.card-title {
    font-size: 0.95rem;
    font-weight: 600;
    color: var(--text);
    margin-bottom: 12px;
    display: flex;
    align-items: center;
    gap: 8px;
}

.card-title i {
    color: var(--primary);
    font-size: 1rem;
}

/* Carte agent */
.agent-name {
    font-size: 1rem;
    font-weight: 500;
    margin-bottom: 5px;
    margin-left: 10px;
}

.agent-phone {
    font-size: 0.85rem;
    color: var(--text);
    opacity: 0.8;
    margin-left: 10px;
}

/* Carte capacité */
.capacity-count {
    font-size: 1rem;
    font-weight: 500;
    margin-bottom: 10px;
    margin-left: 10px;
}

.capacity-bar-container {
    width: 100%;
    height: 6px;
    background: rgba(0,0,0,0.05);
    border-radius: 3px;
    overflow: hidden;
    margin-left: 10px;
}

.dark-mode .capacity-bar-container {
    background: rgba(255,255,255,0.1);
}

.capacity-bar {
    height: 100%;
    background: linear-gradient(90deg, var(--primary), var(--secondary));
    border-radius: 3px;
    transition: width 0.5s ease;
}

/* Carte statut */
.status-badge {
    display: inline-block;
    padding: 5px 12px;
    border-radius: 20px;
    font-size: 0.85rem;
    font-weight: 500;
}

.status-active {
    background-color: var(--success);
    color: white;
}

.status-suspendue {
    background-color: var(--danger);
    color: white;
}

.status-en_pause {
    background-color: var(--warning);
    color: white;
}

.status-message {
    font-size: 0.85rem;
    margin-top: 10px;
    color: var(--text);
    opacity: 0.7;
}

/* Boutons de réservation */
.reservation-action {
    text-align: center;
    padding-top: 20px;
    display: flex;
    flex-direction: column;
    gap: 10px;
}

.reservation-button {
    padding: 10px 20px;
    border: none;
    border-radius: 30px;
    color: white;
    font-weight: 500;
    font-size: 0.95rem;
    cursor: pointer;
    transition: all 0.3s ease;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    width: 100%;
}

.gradient-btn {
    background: linear-gradient(135deg, var(--primary), var(--secondary));
    box-shadow: 0 4px 15px rgba(106, 17, 203, 0.3);
}

.future-btn {
    background: linear-gradient(135deg, #4a6bff, #6a8eff);
    box-shadow: 0 4px 15px rgba(74, 107, 255, 0.3);
}

.reservation-button:hover {
    transform: translateY(-2px);
    opacity: 0.9;
}

.reservation-button i {
    font-size: 0.9rem;
}

/* Message d'erreur */
.queue-error {
    text-align: center;
    padding: 30px 0;
    color: var(--danger);
}

.queue-error i {
    font-size: 2rem;
    margin-bottom: 15px;
}

.queue-error p {
    font-weight: 500;
}

/* Classes utilitaires */
.gradient-bg {
    background: linear-gradient(135deg, var(--primary), var(--secondary));
}

/* Responsive */
@media (max-width: 480px) {
    .queue-grid {
        grid-template-columns: 1fr;
    }
    
    .reservation-action {
        flex-direction: column;
    }
    
    .queue-title {
        font-size: 1.3rem;
    }
}
</style>