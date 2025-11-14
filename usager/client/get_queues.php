<?php
require_once '../../database.php';

$serviceId = $_GET['service_id'] ?? 0;

try {
    // Récupérer les files d'attente pour ce service avec comptage séparé
    $stmt = $pdo->prepare("
        SELECT f.id, f.nom, f.capacite_max, f.statut, 
               u.nom as agent_nom, s.nom as service_nom,
               COUNT(CASE WHEN r.date_souhaitee IS NULL OR r.date_souhaitee = CURDATE() THEN r.id END) as clients_en_attente,
               s.duree_service
        FROM files_attente f
        JOIN utilisateurs u ON f.agent_id = u.id
        JOIN services s ON f.service_id = s.id
        LEFT JOIN reservations r ON r.file_attente_id = f.id AND r.statut = 'en attente'
        WHERE f.service_id = ? AND f.est_supprime = 0
        GROUP BY f.id
        ORDER BY f.nom ASC
    ");
    $stmt->execute([$serviceId]);
    $queues = $stmt->fetchAll();

    if (empty($queues)) {
        echo '<div class="no-queues-message">
                <i class="fas fa-info-circle"></i>
                <p>Aucune file d\'attente disponible pour ce service</p>
              </div>';
        exit();
    }
} catch (PDOException $e) {
    die("Erreur de base de données : " . $e->getMessage());
}
?>

<div class="queues-container">
    <h3 class="section-title">Files d'attente disponibles</h3>
    
    <div class="queues-list">
        <?php foreach ($queues as $queue): ?>
        <div class="queue-card" 
             onclick="openQueueDetailsModal(<?php echo $queue['id']; ?>)">
            <div class="queue-info">
                <h4 class="queue-name"><?php echo htmlspecialchars($queue['nom']); ?></h4>
                <p class="queue-agent">Gérée par <?php echo htmlspecialchars($queue['agent_nom']); ?></p>
            </div>
            <div class="queue-status">
                <span class="status-badge status-<?php echo htmlspecialchars($queue['statut']); ?>">
                    <?php echo htmlspecialchars($queue['statut']); ?>
                </span>
                <p class="queue-waiting"><?php echo $queue['clients_en_attente']; ?> clients en attente</p>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</div>

<style>
/* Conteneur principal */
.queues-container {
    font-family: 'Poppins', sans-serif;
    color: var(--text);
    max-width: 800px;
    margin: 0 auto;
    padding: 20px;
}

/* Titre de section */
.section-title {
    font-size: 1.3rem;
    font-weight: 600;
    color: var(--text);
    margin-bottom: 20px;
    padding-bottom: 10px;
    border-bottom: 1px solid rgba(0,0,0,0.1);
}

.dark-mode .section-title {
    border-bottom-color: rgba(255,255,255,0.1);
}

/* Liste des files d'attente */
.queues-list {
    display: grid;
    gap: 12px;
}

/* Carte de file d'attente */
.queue-card {
    background: white;
    border-radius: var(--border-radius);
    padding: 16px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    cursor: pointer;
    transition: all 0.3s ease;
    box-shadow: var(--card-shadow);
    border: 1px solid rgba(0,0,0,0.05);
}

.dark-mode .queue-card {
    background: var(--dark);
    border-color: rgba(255,255,255,0.1);
}

.queue-card:hover {
    transform: translateY(-3px);
    box-shadow: 0 8px 20px rgba(0,0,0,0.1);
    border-color: var(--primary);
}

/* Informations de la file */
.queue-info {
    flex: 1;
}

.queue-name {
    font-size: 1.1rem;
    font-weight: 500;
    color: var(--primary);
    margin-bottom: 5px;
}

.queue-agent {
    font-size: 0.85rem;
    color: var(--text);
    opacity: 0.8;
}

/* Statut et informations */
.queue-status {
    text-align: right;
    margin-left: 15px;
}

.status-badge {
    display: inline-block;
    padding: 4px 12px;
    border-radius: 20px;
    font-size: 0.75rem;
    font-weight: 500;
    text-transform: capitalize;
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

.queue-waiting {
    font-size: 0.8rem;
    color: var(--text);
    opacity: 0.7;
    margin-top: 5px;
}

/* Message quand aucune file disponible */
.no-queues-message {
    text-align: center;
    padding: 40px 20px;
    color: var(--text);
    opacity: 0.7;
}

.no-queues-message i {
    font-size: 2rem;
    margin-bottom: 15px;
    color: var(--primary);
    opacity: 0.5;
}

.no-queues-message p {
    font-weight: 500;
    font-size: 1rem;
}

/* Réduction de la taille des cartes */
.queue-card {
    padding: 12px 14px;
}

/* Titre de file */
.queue-name {
    font-size: 1rem;
    margin-bottom: 3px;
}

/* Agent */
.queue-agent {
    font-size: 0.8rem;
}

/* Badge de statut */
.status-badge {
    padding: 3px 10px;
    font-size: 0.7rem;
}

/* Nombre de clients en attente */
.queue-waiting {
    font-size: 0.75rem;
}

/* Titre principal de section */
.section-title {
    font-size: 1.1rem;
    padding-bottom: 6px;
    margin-bottom: 15px;
}

/* Responsive */
@media (max-width: 600px) {
    .queue-card {
        flex-direction: column;
        align-items: flex-start;
    }
    
    .queue-status {
        text-align: left;
        margin-left: 0;
        margin-top: 10px;
        width: 100%;
    }
    
    .section-title {
        font-size: 1rem;
    }
}
</style>

<!-- <script>
function openQueueDetailsModal(queueId) {
    // Implémentez cette fonction selon vos besoins
    console.log("Ouverture de la modal pour la file", queueId);
}
</script> -->