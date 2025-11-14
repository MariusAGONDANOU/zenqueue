<?php
require_once '../../database.php';

$agencyId = $_GET['id'] ?? 0;

$stmt = $pdo->prepare("SELECT * FROM agences WHERE id = ? AND est_supprime = 0");
$stmt->execute([$agencyId]);
$agency = $stmt->fetch();

if (!$agency) {
    echo '<div class="agency-error-message">
            <i class="fas fa-exclamation-circle"></i>
            <p>Agence non trouvée ou supprimée</p>
          </div>';
    exit();
}
?>

<div class="agency-details-container">
    <div class="agency-header gradient-bg">
        <h1 class="agency-title"><?php echo htmlspecialchars($agency['nom']); ?></h1>
        
        <div class="agency-contact-info">
            <div class="contact-item">
                <i class="fas fa-envelope"></i>
                <span><?php echo htmlspecialchars($agency['email']); ?></span>
            </div>
            <div class="contact-item">
                <i class="fas fa-phone"></i>
                <span><?php echo htmlspecialchars($agency['telephone']); ?></span>
            </div>
            <div class="contact-item">
                <i class="fas fa-map-marker-alt"></i>
                <span><?php echo htmlspecialchars($agency['adresse']); ?></span>
            </div>
        </div>
    </div>

    <div class="agency-grid">
        <div class="agency-card">
            <div class="card-icon">
                <i class="fas fa-calendar-alt"></i>
            </div>
            <h3 class="card-title">Jours d'ouverture</h3>
            <p class="card-value"><?php echo htmlspecialchars($agency['jours_ouvrables']); ?></p>
        </div>
        
        <div class="agency-card">
            <div class="card-icon">
                <i class="fas fa-clock"></i>
            </div>
            <h3 class="card-title">Horaires</h3>
            <p class="card-value"><?php echo htmlspecialchars($agency['horaires']); ?></p>
        </div>
    </div>

    <?php if (!empty($agency['description'])): ?>
    <div class="agency-description">
        <div class="description-header">
            <i class="fas fa-info-circle"></i>
            <h3>Description</h3>
        </div>
        <div class="description-content">
            <?php echo nl2br(htmlspecialchars($agency['description'])); ?>
        </div>
    </div>
    <?php endif; ?>

    <div class="agency-action">
        <button onclick="openServicesModal(<?php echo $agency['id']; ?>, '<?php echo htmlspecialchars($agency['nom']); ?>')" 
                class="services-button gradient-btn">
            <i class="fas fa-concierge-bell"></i>
            <span>Consulter les services disponibles</span>
        </button>
    </div>
</div>

<style>
/* Conteneur principal */
.agency-details-container {
    font-family: 'Poppins', sans-serif;
    color: var(--text);
    max-width: 400px;
    margin: 0 auto;
    padding: 10px;
}

/* En-tête de l'agence */
.agency-header {
    padding: 20px;
    border-radius: var(--border-radius);
    margin-bottom: 25px;
    color: white;
    box-shadow: 0 4px 20px rgba(106, 17, 203, 0.2);
}

.agency-title {
    font-size: 1.8rem;
    font-weight: 700;
    margin-bottom: 15px;
    text-shadow: 0 1px 3px rgba(0,0,0,0.1);
}

.agency-contact-info {
    display: grid;
    gap: 12px;
}

.contact-item {
    display: flex;
    align-items: center;
    gap: 10px;
    font-size: 0.95rem;
    opacity: 0.9;
}

.contact-item i {
    width: 20px;
    text-align: center;
    font-size: 1rem;
}

/* Grille d'informations */
.agency-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(150px, 2fr));
    gap: 20px;
    margin-bottom: 20px;
}

/* Cartes d'information */
.agency-card {
    background: white;
    border-radius: var(--border-radius);
    padding: 20px;
    text-align: center;
    box-shadow: var(--card-shadow);
    transition: all 0.3s ease;
    border: 1px solid rgba(0,0,0,0.05);
}

.dark-mode .agency-card {
    background: var(--dark);
    border-color: rgba(255,255,255,0.1);
}

.agency-card:hover {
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

/* Description */
.agency-description {
    background: white;
    border-radius: var(--border-radius);
    padding: 10px;
    margin-bottom: 20px;
    box-shadow: var(--card-shadow);
    border: 1px solid rgba(0,0,0,0.05);
}

.dark-mode .agency-description {
    background: var(--dark);
    border-color: rgba(255,255,255,0.1);
}

.description-header {
    display: flex;
    align-items: center;
    gap: 10px;
    margin-bottom: 15px;
    color: var(--primary);
    font-size: 1.1rem;
    font-weight: 600;
}

.description-header i {
    font-size: 1.2rem;
}

.description-content {
    line-height: 1.6;
    color: var(--text);
    white-space: pre-line;
}

/* Bouton d'action */
.agency-action {
    text-align: center;
    padding-top: 20px;
}

.services-button {
    padding: 10px 20px;
    border: none;
    border-radius: 50px;
    color: white;
    font-weight: 500;
    font-size: 1rem;
    cursor: pointer;
    transition: all 0.3s ease;
    box-shadow: 0 4px 15px rgba(106, 17, 203, 0.3);
    display: inline-flex;
    align-items: center;
    gap: 12px;
}

.services-button:hover {
    transform: translateY(-3px);
    box-shadow: 0 6px 20px rgba(106, 17, 203, 0.4);
}

.services-button i {
    font-size: 1.2rem;
}

/* Message d'erreur */
.agency-error-message {
    text-align: center;
    padding: 40px 20px;
    color: var(--danger);
}

.agency-error-message i {
    font-size: 2.5rem;
    margin-bottom: 15px;
}

.agency-error-message p {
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
/* Réduction générale du padding */
.agency-card {
    padding: 14px 16px;
}

/* Réduction de l’icône de la carte */
.card-icon {
    width: 40px;
    height: 40px;
    font-size: 1rem;
    margin-bottom: 10px;
}

/* Réduction des titres et textes */
/* .card-title {
    font-size: 0.9rem;
    margin-bottom: 6px;
} */

.card-value {
    font-size: 1rem;
}

/* Grille : espacement réduit entre les colonnes */
.agency-grid {
    gap: 12px;
}

/* Titre principal */
.agency-title {
    font-size: 1.5rem;
    margin-bottom: 10px;
}

/* Infos de contact */
.contact-item {
    font-size: 0.85rem;
    gap: 8px;
}

.contact-item i {
    font-size: 0.9rem;
}

/* Description */
.description-header {
    font-size: 1rem;
    margin-bottom: 10px;
}

.description-header i {
    font-size: 1.1rem;
}

.description-content {
    font-size: 0.9rem;
    line-height: 1.5;
}

/* Bouton */
.services-button {
    padding: 8px 18px;
    font-size: 0.95rem;
    gap: 10px;
}

.services-button i {
    font-size: 1rem;
}

</style>