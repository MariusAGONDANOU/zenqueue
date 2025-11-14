<?php
require_once '../../database.php';

if (!isset($_GET['id'])) {
    die('ID agence manquant');
}

$stmt = $pdo->prepare("SELECT * FROM agences WHERE id = ?");
$stmt->execute([$_GET['id']]);
$agence = $stmt->fetch();

if (!$agence) {
    die('Agence non trouvée');
}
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
            <input type="hidden" name="id" value="<?php echo $agence['id']; ?>">

            <div class="form-group">
                <label for="nom">Nom de l'agence</label>
                <input type="text" id="nom" name="nom" value="<?php echo htmlspecialchars($agence['nom']); ?>" required class="form-control">
            </div>

            <div class="form-group">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($agence['email']); ?>" required class="form-control">
            </div>

            <div class="form-group">
                <label for="telephone">Téléphone</label>
                <input type="tel" id="telephone" name="telephone" value="<?php echo htmlspecialchars($agence['telephone']); ?>" required class="form-control">
            </div>

            <div class="form-group">
                <label for="adresse">Adresse</label>
                <textarea id="adresse" name="adresse" rows="3" required class="form-control"><?php echo htmlspecialchars($agence['adresse']); ?></textarea>
            </div>

            <div class="form-group">
                <label for="description">Description</label>
                <textarea id="description" name="description" rows="3" class="form-control"><?php echo htmlspecialchars($agence['description']); ?></textarea>
            </div>

            <div class="form-group">
                <label for="jours_ouvrables">Jours ouvrables</label>
                <input type="text" id="jours_ouvrables" name="jours_ouvrables" value="<?php echo htmlspecialchars($agence['jours_ouvrables']); ?>" required class="form-control" placeholder="Ex: Lundi-Vendredi">
            </div>

            <div class="form-group">
                <label for="horaires">Horaires d'ouverture</label>
                <textarea id="horaires" name="horaires" rows="3" required class="form-control" placeholder="Ex: Lundi-Vendredi: 8h-17h, Samedi: 9h-13h"><?php echo htmlspecialchars($agence['horaires']); ?></textarea>
            </div>

           
        </form>
    </body>
    </html>