<?php
require_once '../../database.php';

if (!isset($_GET['id'])) {
    die('ID service manquant');
}

$stmt = $pdo->prepare("SELECT * FROM services WHERE id = ?");
$stmt->execute([$_GET['id']]);
$service = $stmt->fetch();

if (!$service) {
    die('Service non trouvé');
}

// Récupérer la liste des agences et des agents
$agences = $pdo->query("SELECT * FROM agences WHERE est_supprime = 0")->fetchAll();
$agents = $pdo->query("SELECT * FROM utilisateurs WHERE role = 'agent' AND est_supprime = 0")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Document</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    

        <form id="modal-form">
            <input type="hidden" name="id" value="<?php echo $service['id']; ?>">

            <div class="form-group">
                <label for="nom">Nom du service*</label>
                <input type="text" id="nom" name="nom" value="<?php echo htmlspecialchars($service['nom']); ?>" required class="form-control">
            </div>

            <div class="form-group">
                <label for="agence_id">Agence*</label>
                <select id="agence_id" name="agence_id" required class="form-control">
                    <option value="">Sélectionnez une agence</option>
                    <?php foreach ($agences as $agence): ?>
                        <option value="<?php echo $agence['id']; ?>" <?php echo $agence['id'] == $service['agence_id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($agence['nom']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="duree_service">Durée du service (minutes)*</label>
                <input type="number" id="duree_service" name="duree_service" value="<?php echo $service['duree_service']; ?>" required min="1" class="form-control">
            </div>

            <div class="form-group">
                <label for="max_files">Nombre maximal de files d'attente*</label>
                <input type="number" id="max_files" name="max_files" value="<?php echo $service['max_files']; ?>" required min="1" class="form-control">
            </div>

            <!-- <div class="form-group">
                <label for="max_clients_jour">Nombre maximal de clients/jour</label>
                <input type="number" id="max_clients_jour" name="max_clients_jour" value="<?php echo $service['max_clients_jour']; ?>" min="1" class="form-control">
            </div> -->

            <div class="form-group">
                <label for="pieces_requises">Pièces à fournir</label>
                <textarea id="pieces_requises" name="pieces_requises" rows="3" class="form-control"><?php echo htmlspecialchars($service['pieces_requises']); ?></textarea>
            </div>

            <div class="form-group">
                <label for="description">Description</label>
                <textarea id="description" name="description" rows="3" class="form-control"><?php echo htmlspecialchars($service['description']); ?></textarea>
            </div>
        </form>
</body>
</html>
    
