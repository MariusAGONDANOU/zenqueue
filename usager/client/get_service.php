<?php
require_once '../../database.php';

$serviceId = $_GET['id'] ?? 0;

try {
    $stmt = $pdo->prepare("
        SELECT s.*, a.nom as agence_nom, a.adresse as agence_adresse
        FROM services s
        JOIN agences a ON s.agence_id = a.id
        WHERE s.id = ? AND s.est_supprime = 0
    ");
    $stmt->execute([$serviceId]);
    $service = $stmt->fetch();

    if (!$service) {
        echo '<div class="service-error-message">
                <i class="fas fa-exclamation-circle"></i>
                <p>Service non trouvé ou supprimé</p>
              </div>';
        exit();
    }
} catch (PDOException $e) {
    die("Erreur de base de données : " . $e->getMessage());
}
?>

<div class="service-details-container">
    <div class="service-header gradient-bg">
        <h1 class="service-title"><?php echo htmlspecialchars($service['nom']); ?></h1>
        
        <div class="service-location">
            <div class="location-item">
                <i class="fas fa-building"></i>
                <span><?php echo htmlspecialchars($service['agence_nom']); ?></span>
            </div>
            <div class="location-item">
                <i class="fas fa-map-marker-alt"></i>
                <span><?php echo htmlspecialchars($service['agence_adresse']); ?></span>
            </div>
        </div>
    </div>

    <div class="service-grid">
        <div class="service-card">
            <div class="card-icon">
                <i class="fas fa-clock"></i>
            </div>
            <h3 class="card-title">Durée moyenne</h3>
            <p class="card-value"><?php echo $service['duree_service']; ?> minutes</p>
        </div>
        
        <div class="service-card">
            <div class="card-icon">
                <i class="fas fa-list-ol"></i>
            </div>
            <h3 class="card-title">Files disponibles</h3>
            <p class="card-value"><?php echo $service['max_files']; ?> files maximum</p>
        </div>
    </div>

    <?php if (!empty($service['max_clients_jour'])): ?>
    <div class="service-notice">
        <div class="notice-icon">
            <i class="fas fa-users"></i>
        </div>
        <div class="notice-content">
            <h3>Capacité journalière</h3>
            <p><?php echo $service['max_clients_jour']; ?> clients maximum par jour</p>
        </div>
    </div>
    <?php endif; ?>

    <?php if (!empty($service['pieces_requises'])): ?>
    <div class="service-section">
        <div class="section-header">
            <i class="fas fa-file-alt"></i>
            <h3>Documents requis</h3>
        </div>
        <div class="section-content">
            <?php echo nl2br(htmlspecialchars($service['pieces_requises'])); ?>
        </div>
    </div>
    <?php endif; ?>

    <?php if (!empty($service['description'])): ?>
    <div class="service-section">
        <div class="section-header">
            <i class="fas fa-info-circle"></i>
            <h3>Description</h3>
        </div>
        <div class="section-content">
            <?php echo nl2br(htmlspecialchars($service['description'])); ?>
        </div>
    </div>
    <?php endif; ?>

    <div class="service-action">
        <button onclick="openQueuesModal(<?php echo $serviceId; ?>)" 
                class="queues-button gradient-btn">
            <i class="fas fa-list-ol"></i>
            <span>Consulter les files d'attente disponibles</span>
        </button>
    </div>
</div>

<style>
/* Conteneur principal */
.service-details-container {
    font-family: 'Poppins', sans-serif;
    color: var(--text);
    max-width: 800px;
    margin: 0 auto;
    padding: 20px;
}

/* En-tête du service */
.service-header {
    padding: 25px;
    border-radius: var(--border-radius);
    margin-bottom: 25px;
    color: white;
    box-shadow: 0 4px 20px rgba(106, 17, 203, 0.2);
}

.service-title {
    font-size: 1.8rem;
    font-weight: 700;
    margin-bottom: 15px;
    text-shadow: 0 1px 3px rgba(0,0,0,0.1);
}

.service-location {
    display: grid;
    gap: 12px;
}

.location-item {
    display: flex;
    align-items: center;
    gap: 10px;
    font-size: 0.95rem;
    opacity: 0.9;
}

.location-item i {
    width: 20px;
    text-align: center;
    font-size: 1rem;
}

/* Grille d'informations */
.service-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
    gap: 10px;
    margin-bottom: 20px;
}

/* Cartes d'information */
.service-card {
    background: white;
    border-radius: var(--border-radius);
    padding: 20px;
    text-align: center;
    box-shadow: var(--card-shadow);
    transition: all 0.3s ease;
    border: 1px solid rgba(0,0,0,0.05);
}

.dark-mode .service-card {
    background: var(--dark);
    border-color: rgba(255,255,255,0.1);
}

.service-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 8px 25px rgba(0,0,0,0.1);
}

.card-icon {
    width: 50px;
    height: 50px;
    border-radius: 50%;
    background: rgba(106, 17, 203, 0.1);
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto 15px;
    color: var(--primary);
    font-size: 1.3rem;
}

.card-title {
    font-size: 1rem;
    font-weight: 600;
    margin-bottom: 8px;
    color: var(--text);
}

.card-value {
    font-size: 1.1rem;
    font-weight: 500;
    color: var(--text);
}

/* Avis important */
.service-notice {
    background: rgba(255, 193, 7, 0.1);
    border-radius: var(--border-radius);
    padding: 15px;
    margin-bottom: 20px;
    display: flex;
    align-items: center;
    gap: 15px;
    border: 1px solid rgba(255, 193, 7, 0.3);
}

.notice-icon {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    background: rgba(255, 193, 7, 0.2);
    display: flex;
    align-items: center;
    justify-content: center;
    color: var(--warning);
    font-size: 1.1rem;
}

.notice-content h3 {
    font-size: 1rem;
    font-weight: 600;
    margin-bottom: 5px;
    color: var(--text);
}

.notice-content p {
    font-size: 0.95rem;
    color: var(--text);
    opacity: 0.9;
}

/* Sections de contenu */
.service-section {
    background: white;
    border-radius: var(--border-radius);
    padding: 20px;
    margin-bottom: 20px;
    box-shadow: var(--card-shadow);
    border: 1px solid rgba(0,0,0,0.05);
}

.dark-mode .service-section {
    background: var(--dark);
    border-color: rgba(255,255,255,0.1);
}

.section-header {
    display: flex;
    align-items: center;
    gap: 10px;
    margin-bottom: 15px;
    color: var(--primary);
    font-size: 1.1rem;
    font-weight: 600;
}

.section-header i {
    font-size: 1.2rem;
}

.section-content {
    line-height: 1.6;
    color: var(--text);
}

/* Bouton d'action */
.service-action {
    text-align: center;
    padding-top: 20px;
}

.queues-button {
    border: none;
    border-radius: 50px;
    color: white;
    font-weight: 500;
    
    cursor: pointer;
    transition: all 0.3s ease;
    box-shadow: 0 4px 15px rgba(106, 17, 203, 0.3);
    display: inline-flex;
    align-items: center;
    
    padding: 10px 22px;
    font-size: 0.95rem;
    gap: 10px;
}

.queues-button:hover {
    transform: translateY(-3px);
    box-shadow: 0 6px 20px rgba(106, 17, 203, 0.4);
}

/* .queues-button i {
    font-size: 1.2rem;
} */

/* Message d'erreur */
.service-error-message {
    text-align: center;
    padding: 40px 20px;
    color: var(--danger);
}

.service-error-message i {
    font-size: 2.5rem;
    margin-bottom: 15px;
}

.service-error-message p {
    font-weight: 500;
    font-size: 1.1rem;
}

/* Classes utilitaires */
.gradient-bg {
    background: linear-gradient(135deg, var(--primary), var(--secondary));
}

.gradient-btn {
    background: linear-gradient(135deg, var(--primary), var(--secondary));
}

.dark-mode .gradient-btn {
    background: linear-gradient(135deg, var(--primary), var(--secondary));
}
/* Réduction des paddings dans le conteneur principal */
.service-details-container {
    padding: 16px;
}

/* Titre de service */
.service-title {
    font-size: 1.5rem;
    margin-bottom: 10px;
}

/* Localisation */
.location-item {
    font-size: 0.85rem;
    gap: 8px;
}

.location-item i {
    font-size: 0.9rem;
}

/* Grille */
.service-grid {
    gap: 15px;
}

/* Cartes */
.service-card {
    padding: 14px 16px;
}

.card-icon {
    width: 40px;
    height: 40px;
    font-size: 1rem;
    margin-bottom: 10px;
}

.card-title {
    font-size: 0.9rem;
    margin-bottom: 6px;
}

.card-value {
    font-size: 1rem;
}

/* Avis important */
.service-notice {
    padding: 12px;
    gap: 12px;
}

.notice-icon {
    width: 32px;
    height: 32px;
    font-size: 1rem;
}

.notice-content h3 {
    font-size: 0.95rem;
}

.notice-content p {
    font-size: 0.85rem;
}

/* Section contenu */
.service-section {
    padding: 16px;
}

.section-header {
    font-size: 1rem;
    gap: 8px;
    margin-bottom: 10px;
}

.section-header i {
    font-size: 1rem;
}

.section-content {
    font-size: 0.9rem;
    line-height: 1.5;
}

/* Bouton */
/* .queues-button {
    padding: 10px 22px;
    font-size: 0.95rem;
    gap: 10px;
} */

.queues-button i {
    font-size: 1rem;
}

/* Message d'erreur */
.service-error-message i {
    font-size: 2rem;
}

.service-error-message p {
    font-size: 1rem;
}

</style>