<?php
require_once '../../database.php';

if (!isset($_GET['id'])) {
    die('ID utilisateur manquant');
}

$stmt = $pdo->prepare("SELECT * FROM utilisateurs WHERE id = ?");
$stmt->execute([$_GET['id']]);
$user = $stmt->fetch();

if (!$user) {
    die('Utilisateur non trouvé');
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Form</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
           <form id="modal-form">
            <input type="hidden" name="id" value="<?php echo $user['id']; ?>">

            <div class="form-group">
                <label for="nom">Nom complet</label>
                <input type="text" id="nom" name="nom" class="form-control" value="<?php echo htmlspecialchars($user['nom']); ?>" required>
            </div>

            <div class="form-group">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" class="form-control" value="<?php echo htmlspecialchars($user['email']); ?>" required>
            </div>

            <div class="form-group">
                <label for="telephone">Téléphone</label>
                <input type="tel" id="telephone" name="telephone" class="form-control" value="<?php echo htmlspecialchars($user['telephone']); ?>">
            </div>

            <div class="form-group">
                <label for="role">Rôle</label>
                <select id="role" name="role" class="form-control" required>
                    <option value="client" <?php echo $user['role'] === 'client' ? 'selected' : ''; ?>>Client</option>
                    <option value="agent" <?php echo $user['role'] === 'agent' ? 'selected' : ''; ?>>Agent</option>
                    <option value="admin" <?php echo $user['role'] === 'admin' ? 'selected' : ''; ?>>Administrateur</option>
                </select>
            </div>

            <div class="form-group">
                <label for="password_action">Action mot de passe</label>
                <select id="password_action" name="password_action" class="form-control" required>
                    <option value="keep">Conserver le mot de passe actuel</option>
                    <option value="change">Modifier le mot de passe</option>
                </select>
            </div>

            <div id="current_password_section" class="form-group hidden">
                <label for="current_password">Mot de passe actuel</label>
                <input type="password" id="current_password" name="current_password" class="form-control">
                <button type="button" id="validate_current_password" class="form-btn validate" style="margin-top:10px;">Valider mot de passe actuel</button>
                <div id="current_password_error" class="form-error hidden"></div>
            </div>

            <div id="new_password_section" class="hidden">
                <div class="form-group">
                    <label for="new_password">Nouveau mot de passe</label>
                    <input type="password" id="new_password" name="new_password" class="form-control" minlength="8">
                </div>
                <div class="form-group">
                    <label for="confirm_password">Confirmer le nouveau mot de passe</label>
                    <input type="password" id="confirm_password" name="confirm_password" class="form-control" minlength="8">
                </div>
                <button type="button" id="validate_new_password" class="form-btn validate green">Valider la création du nouveau mot de passe</button>
                <div id="password_match_error" class="form-error hidden">Les mots de passe ne correspondent pas.</div>
                <div id="password_success" class="form-success hidden">Nouveau mot de passe créé avec succès.</div>
            </div>


<script>
$(document).ready(function() {
    // Gestion de l'affichage des sections mot de passe
    $('#password_action').change(function() {
        if ($(this).val() === 'change') {
            $('#current_password_section').removeClass('hidden');
            $('#new_password_section').addClass('hidden');
            $('#password_success').addClass('hidden');
        } else {
            $('#current_password_section').addClass('hidden');
            $('#new_password_section').addClass('hidden');
            $('#password_success').addClass('hidden');
        }
    });

    // Validation du mot de passe actuel
    $('#validate_current_password').click(function() {
        const userId = $('input[name="id"]').val();
        const currentPassword = $('#current_password').val();
        
        if (!currentPassword) {
            $('#current_password_error').text('Veuillez entrer le mot de passe actuel').removeClass('hidden');
            return;
        }

        $.ajax({
            url: '/zenqueue/admin/admin/validate_password.php',
            method: 'POST',
            data: {
                id: userId,
                current_password: currentPassword
            },
            success: function(response) {
                if (response.success) {
                    $('#current_password_section').addClass('hidden');
                    $('#new_password_section').removeClass('hidden');
                    $('#current_password_error').addClass('hidden');
                } else {
                    $('#current_password_error').text(response.message).removeClass('hidden');
                }
            },
            error: function() {
                $('#current_password_error').text('Une erreur est survenue').removeClass('hidden');
            }
        });
    });

    // Validation du nouveau mot de passe
    $('#validate_new_password').click(function() {
        const newPassword = $('#new_password').val();
        const confirmPassword = $('#confirm_password').val();
        
        if (newPassword.length < 8) {
            $('#password_match_error').text('Le mot de passe doit contenir au moins 8 caractères').removeClass('hidden');
            return;
        }
        
        if (newPassword !== confirmPassword) {
            $('#password_match_error').removeClass('hidden');
            return;
        }
        
        $('#password_match_error').addClass('hidden');
        $('#password_success').removeClass('hidden');
        
        // Stocker le nouveau mot de passe dans un champ caché pour l'envoi final
        $('<input>').attr({
            type: 'hidden',
            id: 'password',
            name: 'password',
            value: newPassword
        }).appendTo('#modal-form');
    });
});
</script>