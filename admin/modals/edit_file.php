<?php
require_once '../../database.php';

if (!isset($_GET['id'])) {
    die('ID file manquant');
}

$stmt = $pdo->prepare("SELECT * FROM files_attente WHERE id = ?");
$stmt->execute([$_GET['id']]);
$file = $stmt->fetch();

if (!$file) {
    die('File d\'attente non trouvée');
}

// Récupérer la liste des services et agents pour les select
$services = $pdo->query("SELECT id, nom FROM services WHERE est_supprime = 0")->fetchAll();
$agents = $pdo->query("SELECT id, nom FROM utilisateurs WHERE role = 'agent' AND est_supprime = 0")->fetchAll();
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
            <input type="hidden" name="id" value="<?php echo $file['id']; ?>">

            <div class="form-group">
                <label for="nom">Nom de la file d'attente</label>
                <input type="text" id="nom" name="nom" value="<?php echo htmlspecialchars($file['nom']); ?>" class="form-control" required>
            </div>

            <div class="form-group">
                <label for="service_id">Service associé</label>
                <select id="service_id" name="service_id" class="form-control" required>
                    <option value="">Sélectionner un service</option>
                    <?php foreach ($services as $service): ?>
                        <option value="<?php echo $service['id']; ?>" <?php echo $service['id'] == $file['service_id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($service['nom']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="agent_id">Agent responsable</label>
                <select id="agent_id" name="agent_id" class="form-control" required>
                    <option value="">Sélectionner un agent</option>
                    <?php foreach ($agents as $agent): ?>
                        <option value="<?php echo $agent['id']; ?>" <?php echo $agent['id'] == $file['agent_id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($agent['nom']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="capacite_max">Capacité maximale</label>
                <input type="number" id="capacite_max" name="capacite_max" min="1" value="<?php echo $file['capacite_max']; ?>" class="form-control" required>
            </div>

            <div class="form-group">
                <label for="statut">Statut</label>
                <select id="statut" name="statut" class="form-control" required>
                    <option value="active" <?php echo $file['statut'] === 'active' ? 'selected' : ''; ?>>Active</option>
                    <option value="suspendue" <?php echo $file['statut'] === 'suspendue' ? 'selected' : ''; ?>>Suspendue</option>
                    <option value="en pause" <?php echo $file['statut'] === 'en pause' ? 'selected' : ''; ?>>En pause</option>
                </select>
            </div>   
        </form>
       </body>
       </html>