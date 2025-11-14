<?php
require_once '../../database.php';

$agencyId = $_GET['agency_id'] ?? 0;

$services = $pdo->prepare("
    SELECT * FROM services 
    WHERE agence_id = ? AND est_supprime = 0
    ORDER BY nom ASC
");
$services->execute([$agencyId]);
?>

<div class="services-container">
    <?php if ($services->rowCount() > 0): ?>
        <div class="services-grid">
            <?php foreach ($services as $service): ?>
            <div class="service-card" 
                 onclick="openServiceModal(<?php echo $service['id']; ?>)">
                <div class="service-icon">
                    <i class="fas fa-concierge-bell"></i>
                </div>
                <h3 class="service-name"><?php echo htmlspecialchars($service['nom']); ?></h3>
                
                <div class="service-details">
                    <p class="duration">
                        <i class="fas fa-clock"></i>
                        <?php echo $service['duree_service']; ?> minutes
                    </p>
                    
                    <?php if (!empty($service['description'])): ?>
                    <p class="description">
                        <?php echo htmlspecialchars(substr($service['description'], 0, 100)); ?>
                        <?php if (strlen($service['description']) > 100) echo '...'; ?>
                    </p>
                    <?php endif; ?>
                </div>
                
                <div class="service-action">
                    <span>Voir détails</span>
                    <i class="fas fa-chevron-right"></i>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div class="no-services-message">
            <i class="fas fa-info-circle"></i>
            <p>Aucun service disponible pour cette agence</p>
        </div>
    <?php endif; ?>
</div>

<style>
/* Conteneur principal */
.services-container {
    font-family: 'Poppins', sans-serif;
    color: var(--text);
    max-width: 1200px;
    margin: 0 auto;
    padding: 20px;
}

/* Grille de services */
.services-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(200px, 2fr));
    gap: 25px;
}

/* Carte de service */
.service-card {
    background: white;
    border-radius: var(--border-radius);
    padding: 25px;
    box-shadow: var(--card-shadow);
    transition: all 0.3s ease;
    border: 1px solid rgba(0,0,0,0.05);
    cursor: pointer;
    display: flex;
    flex-direction: column;
    height: 100%;
}

.dark-mode .service-card {
    background: var(--dark);
    border-color: rgba(255,255,255,0.1);
}

.service-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 10px 25px rgba(0,0,0,0.1);
    border-color: var(--primary);
}

/* Icône du service */
.service-icon {
    width: 50px;
    height: 50px;
    border-radius: 12px;
    background: linear-gradient(135deg, rgba(106, 17, 203, 0.1), rgba(37, 117, 252, 0.1));
    display: flex;
    align-items: center;
    justify-content: center;
    color: var(--primary);
    font-size: 1.3rem;
    margin-bottom: 20px;
}

/* Nom du service */
.service-name {
    font-size: 1.2rem;
    font-weight: 600;
    color: var(--text);
    margin-bottom: 15px;
}

/* Détails du service */
.service-details {
    flex-grow: 1;
}

.duration {
    display: flex;
    align-items: center;
    gap: 8px;
    font-size: 0.9rem;
    color: var(--text);
    opacity: 0.8;
    margin-bottom: 15px;
}

.duration i {
    color: var(--primary);
}

.description {
    font-size: 0.9rem;
    color: var(--text);
    opacity: 0.9;
    line-height: 1.5;
}

/* Action */
.service-action {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-top: 20px;
    padding-top: 15px;
    border-top: 1px solid rgba(0,0,0,0.05);
    color: var(--primary);
    font-weight: 500;
    font-size: 0.9rem;
}

.dark-mode .service-action {
    border-top-color: rgba(255,255,255,0.1);
}

.service-action i {
    transition: transform 0.3s ease;
}

.service-card:hover .service-action i {
    transform: translateX(3px);
}

/* Message aucun service */
.no-services-message {
    text-align: center;
    padding: 60px 20px;
    color: var(--text);
    opacity: 0.7;
}

.no-services-message i {
    font-size: 2.5rem;
    margin-bottom: 15px;
    color: var(--primary);
    opacity: 0.5;
}

.no-services-message p {
    font-size: 1.1rem;
    font-weight: 500;
}
/* Rendre les cartes plus compactes */
.service-card {
    padding: 16px;
}

/* Réduire taille de l’icône */
.service-icon {
    width: 40px;
    height: 40px;
    font-size: 1.1rem;
    margin-bottom: 12px;
}

/* Titre du service plus petit */
.service-name {
    font-size: 1rem;
    margin-bottom: 10px;
}

/* Détails plus serrés */
.duration {
    font-size: 0.85rem;
    margin-bottom: 10px;
}

.description {
    font-size: 0.85rem;
    line-height: 1.4;
}

/* Action plus discrète */
.service-action {
    margin-top: 15px;
    padding-top: 10px;
    font-size: 0.85rem;
}

/* Réduction du padding du conteneur général */
.services-container {
    padding: 10px;
}

/* Adapter la grille avec des cartes plus petites */
.services-grid {
    gap: 15px;
    grid-template-columns: repeat(auto-fill, minmax(200px, 2fr));
}

</style>