<?php
session_start();
require_once 'sidebar_admin.php';

// Vérifier si l'utilisateur est connecté
if (!isset($_SESSION['user_id'])) {
    header('Location: ../connexion.php');
    exit();
}

// Connexion à la base de données
require_once '../database.php';

// Récupérer les informations de l'utilisateur
$user_id = intval($_SESSION['user_id']);
$stmt = $pdo->prepare("SELECT * FROM utilisateurs WHERE id = ? AND est_supprime = 0");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

if (!$user) {
    header('Location: ../connexion.php');
    exit();
}

// Générer les initiales
$initiales = '';
$noms = explode(' ', $user['nom']);
foreach ($noms as $part) {
    $initiales .= strtoupper(mb_substr($part, 0, 1));
}

// Messages de succès/erreur
$success_message = '';
$error_message = '';

// Traitement de la photo de profil
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['photo'])) {
    $photo = $_FILES['photo'];
    
    // Vérifier s'il y a une erreur de téléchargement
    if ($photo['error'] === UPLOAD_ERR_OK) {
        // Vérifier le type de fichier
        $allowed_types = ['image/jpeg', 'image/png', 'image/gif'];
        if (in_array($photo['type'], $allowed_types)) {
            // Lire le contenu du fichier
            $photo_data = file_get_contents($photo['tmp_name']);
            
            // Mettre à jour la photo dans la base de données
            $stmt = $pdo->prepare("UPDATE utilisateurs SET photo = ? WHERE id = ?");
            if ($stmt->execute([$photo_data, $user_id])) {
                // Rafraîchir les données utilisateur
                $stmt = $pdo->prepare("SELECT * FROM utilisateurs WHERE id = ?");
                $stmt->execute([$user_id]);
                $user = $stmt->fetch();
                
                $success_message = 'Photo de profil mise à jour avec succès!';
            } else {
                $error_message = 'Erreur lors de la mise à jour de la photo de profil.';
            }
        } else {
            $error_message = 'Type de fichier non autorisé. Veuillez uploader une image (JPEG, PNG ou GIF).';
        }
    } else {
        $error_message = 'Erreur lors du téléchargement de la photo.';
    }
}

// Traitement de la modification des informations
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['field'])) {
    $field = $_POST['field'];
    $value = trim($_POST['value']);
    
    // Validation des données
    $valid = true;
    $error = '';
    
    switch ($field) {
        case 'nom':
            if (empty($value)) {
                $valid = false;
                $error = 'Le nom ne peut pas être vide.';
            }
            break;
            
        case 'email':
            if (!filter_var($value, FILTER_VALIDATE_EMAIL)) {
                $valid = false;
                $error = 'Adresse email invalide.';
            } else {
                // Vérifier si l'email existe déjà
                $stmt = $pdo->prepare("SELECT id FROM utilisateurs WHERE email = ? AND id != ?");
                $stmt->execute([$value, $user_id]);
                if ($stmt->rowCount() > 0) {
                    $valid = false;
                    $error = 'Cet email est déjà utilisé par un autre compte.';
                }
            }
            break;
            
        case 'telephone':
            if (empty($value)) {
                $valid = false;
                $error = 'Le numéro de téléphone ne peut pas être vide.';
            }
            break;
    }
    
    if ($valid) {
        // Mettre à jour la base de données
        $stmt = $pdo->prepare("UPDATE utilisateurs SET $field = ?, date_modification = NOW() WHERE id = ?");
        if ($stmt->execute([$value, $user_id])) {
            // Rafraîchir les données utilisateur
            $stmt = $pdo->prepare("SELECT * FROM utilisateurs WHERE id = ?");
            $stmt->execute([$user_id]);
            $user = $stmt->fetch();
            
            // Mettre à jour les données en session si nécessaire
            if ($field === 'nom') {
                $_SESSION['user_nom'] = $value;
            }
            
            $success_message = 'Modification enregistrée avec succès!';
        } else {
            $error_message = 'Erreur lors de la mise à jour des informations.';
        }
    } else {
        $error_message = $error;
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ZenQueue - Mon Profil</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary: #6a11cb;
            --secondary: #2575fc;
            --accent: #ff00cc;
            --text: #2c3e50;
            --light: #f8f9fa;
            --dark: #16213e;
            --danger: #e74c3c;
            --success: #2ecc71;
            --warning: #f39c12;
            --sidebar-width: 280px;
            --border-radius: 12px;
            --card-shadow: 0 5px 15px rgba(0,0,0,0.05);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Poppins', 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        body {
            background-color: #f5f7fa;
            color: var(--text);
            transition: background 0.3s ease;
            overflow-x: hidden;
        }

        body.dark-mode {
            background-color: #121212;
            color: #f8f9fa;
            --light: #1e1e1e;
            --text: #f8f9fa;
        }

        .app-container {
            display: flex;
            min-height: 100vh;
        }

        /* Contenu principal */
        .main-content {
            flex: 1;
            padding: 1.5rem;
            margin-left: var(--sidebar-width);
            background: var(--light);
            transition: all 0.3s ease;
            min-height: 100vh;
        }

        .content-container {
            background: white;
            border-radius: var(--border-radius);
            padding: 1.5rem;
            box-shadow: var(--card-shadow);
            margin-bottom: 1.5rem;
        }

        .dark-mode .content-container {
            background: var(--dark);
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }

        /* Header */
        .content-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
        }

        .page-title h1 {
            font-size: 1.5rem;
            font-weight: 600;
            color: var(--text);
            position: relative;
            display: inline-block;
        }

        .page-title h1::after {
            content: '';
            position: absolute;
            bottom: -5px;
            left: 0;
            width: 40px;
            height: 3px;
            background: linear-gradient(90deg, var(--primary), var(--secondary));
            border-radius: 3px;
        }

        .page-title p {
            color: #95a5a6;
            font-size: 0.85rem;
            margin-top: 0.3rem;
        }

        .dark-mode .page-title p {
            color: #b2b2b2;
        }

        .header-actions {
            display: flex;
            gap: 0.8rem;
        }

        .theme-toggle {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            background: white;
            border: none;
            cursor: pointer;
            transition: all 0.3s;
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
            color: var(--text);
        }

        .dark-mode .theme-toggle {
            background: #2c2c2c;
            color: #f8f9fa;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }

        /* Styles spécifiques à la page Profil */
        .profile-container {
            display: flex;
            flex-direction: column;
            gap: 1.5rem;
        }
        
        .profile-section {
            background: white;
            border-radius: var(--border-radius);
            padding: 1.5rem;
            box-shadow: var(--card-shadow);
        }
        
        .dark-mode .profile-section {
            background: var(--dark);
        }
        
        .profile-header {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 1.5rem;
            margin-bottom: 2rem;
        }
        
        .profile-avatar {
            width: 150px;
            height: 150px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 3rem;
            font-weight: bold;
            position: relative;
            overflow: hidden;
        }
        
        .profile-avatar img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        
        .profile-avatar-text {
            position: absolute;
            z-index: 1;
        }
        
        .avatar-upload {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 1rem;
        }
        
        .avatar-upload-btn {
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            color: white;
            border: none;
            padding: 0.6rem 1.2rem;
            border-radius: 20px;
            font-size: 0.9rem;
            cursor: pointer;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .avatar-upload-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(106, 17, 203, 0.2);
        }
        
        .avatar-upload-form {
            display: none;
        }
        
        .profile-info {
            width: 100%;
            max-width: 600px;
            margin: 0 auto;
        }
        
        .profile-info-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 1rem 0;
            border-bottom: 1px solid rgba(0,0,0,0.05);
        }
        
        .dark-mode .profile-info-item {
            border-bottom: 1px solid rgba(255,255,255,0.05);
        }
        
        .profile-info-item:last-child {
            border-bottom: none;
        }
        
        .profile-info-label {
            font-weight: 600;
            color: var(--text);
        }
        
        .profile-info-value {
            color: var(--text);
            cursor: pointer;
            transition: all 0.2s;
            padding: 0.3rem 0.5rem;
            border-radius: 4px;
        }
        
        .profile-info-value:hover {
            background: rgba(106, 17, 203, 0.08);
        }
        
        /* Modal */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            z-index: 1000;
            justify-content: center;
            align-items: center;
        }
        
        .modal-content {
            background: white;
            border-radius: var(--border-radius);
            padding: 1.5rem;
            width: 90%;
            max-width: 500px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.2);
        }
        
        .dark-mode .modal-content {
            background: var(--dark);
        }
        
        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
        }
        
        .modal-title {
            font-size: 1.2rem;
            font-weight: 600;
            color: var(--text);
        }
        
        .modal-close {
            background: none;
            border: none;
            font-size: 1.5rem;
            cursor: pointer;
            color: var(--text);
        }
        
        .modal-body {
            margin-bottom: 1.5rem;
        }
        
        .form-group {
            margin-bottom: 1rem;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 500;
            color: var(--text);
        }
        
        .form-group input {
            width: 100%;
            padding: 0.8rem;
            border: 1px solid rgba(0,0,0,0.1);
            border-radius: 8px;
            font-size: 1rem;
            background: var(--light);
            color: var(--text);
        }
        
        .dark-mode .form-group input {
            background: #2c2c2c;
            border-color: rgba(255,255,255,0.1);
        }
        
        .modal-footer {
            display: flex;
            justify-content: flex-end;
            gap: 0.8rem;
        }
        
        .btn {
            padding: 0.7rem 1.2rem;
            border-radius: 6px;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.3s;
            border: none;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            color: white;
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(106, 17, 203, 0.3);
        }
        
        .btn-secondary {
            background: rgba(0,0,0,0.05);
            color: var(--text);
        }
        
        .dark-mode .btn-secondary {
            background: rgba(255,255,255,0.1);
        }
        
        .btn-secondary:hover {
            background: rgba(0,0,0,0.1);
        }
        
        .dark-mode .btn-secondary:hover {
            background: rgba(255,255,255,0.2);
        }
        
        /* Messages */
        .alert {
            padding: 0.8rem 1rem;
            border-radius: 6px;
            margin-bottom: 1.5rem;
            font-size: 0.9rem;
        }
        
        .alert-success {
            background: rgba(46, 204, 113, 0.1);
            color: var(--success);
            border: 1px solid rgba(46, 204, 113, 0.2);
        }
        
        .alert-error {
            background: rgba(231, 76, 60, 0.1);
            color: var(--danger);
            border: 1px solid rgba(231, 76, 60, 0.2);
        }
        
        /* Menu mobile */
        .mobile-menu-btn {
            display: none;
            position: fixed;
            top: 15px;
            left: 15px;
            z-index: 1000;
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: var(--primary);
            color: white;
            border: none;
            font-size: 1.2rem;
            cursor: pointer;
            justify-content: center;
            align-items: center;
            box-shadow: 0 2px 10px rgba(0,0,0,0.2);
        }

        /* Responsive */
        @media (max-width: 992px) {
            .mobile-menu-btn {
                display: flex;
            }

            .main-content {
                margin-left: 0;
                padding-top: 70px;
            }
        }

        @media (max-width: 768px) {
            .content-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 1rem;
            }
            
            .header-actions {
                width: 100%;
                justify-content: flex-end;
            }
            
            .profile-header {
                text-align: center;
            }
        }

        @media (max-width: 576px) {
            .profile-avatar {
                width: 120px;
                height: 120px;
                font-size: 2.5rem;
            }
            
            .profile-section {
                padding: 1rem;
            }
            
            .content-container {
                padding: 1rem;
            }
        }

        /* Modal pour la photo agrandie */
        .photo-modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.9);
            z-index: 1100;
            justify-content: center;
            align-items: center;
        }

        .photo-modal-content {
            max-width: 90%;
            max-height: 90%;
            position: relative;
        }

        .photo-modal-content img {
            max-width: 100%;
            max-height: 90vh;
            border-radius: 8px;
            box-shadow: 0 0 20px rgba(0, 0, 0, 0.5);
        }

        .close-photo-modal {
            position: absolute;
            top: -40px;
            right: -40px;
            color: white;
            font-size: 2.5rem;
            cursor: pointer;
            transition: all 0.3s;
        }

        .close-photo-modal:hover {
            color: var(--accent);
            transform: rotate(90deg);
        }

        @media (max-width: 768px) {
            .close-photo-modal {
                top: -50px;
                right: 10px;
                font-size: 2rem;
            }
        }

        /* Styles pour la modal de changement de mot de passe */
        .password-modal .form-group {
            margin-bottom: 1.5rem;
        }

        .password-modal .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 500;
        }

        .password-modal .form-group input {
            width: 100%;
            padding: 0.8rem;
            border: 1px solid rgba(0,0,0,0.1);
            border-radius: 8px;
            font-size: 1rem;
        }

        .dark-mode .password-modal .form-group input {
            background: #2c2c2c;
            border-color: rgba(255,255,255,0.1);
            color: #f8f9fa;
        }

        .password-btn {
            background: transparent;
            border: 1px solid var(--primary);
            color: var(--primary);
            padding: 0.5rem 1rem;
            border-radius: 20px;
            cursor: pointer;
            transition: all 0.3s;
            margin: 1rem auto;
            display: block;
        }

        .password-btn:hover {
            background: rgba(106, 17, 203, 0.1);
        }

        .password-steps {
            display: none;
        }

        .password-error {
            color: var(--danger);
            font-size: 0.9rem;
            margin-top: 0.5rem;
            display: none;
        }
    </style>
</head>
<body>
    <!-- Bouton mobile -->
    <button class="mobile-menu-btn" id="mobileMenuBtn">
        <i class="fas fa-bars"></i>
    </button>

    <div class="app-container">
        <!-- Contenu principal -->
        <main class="main-content">
            <div class="content-container">
                <div class="content-header">
                    <div class="page-title">
                        <h1>Mon Profil</h1>
                        <p>Gérez vos informations personnelles</p>
                    </div>
                    <div class="header-actions">
                        <button class="theme-toggle" id="themeToggle">
                            <i class="fas fa-moon"></i>
                        </button>
                    </div>
                </div>

                <!-- Messages d'erreur/succès -->
                <?php if ($success_message): ?>
                    <div class="alert alert-success"><?php echo htmlspecialchars($success_message); ?></div>
                <?php endif; ?>
                <?php if ($error_message): ?>
                    <div class="alert alert-error"><?php echo htmlspecialchars($error_message); ?></div>
                <?php endif; ?>

                <div class="profile-container">
                    <!-- Section Photo de profil -->
                    <section class="profile-section">
                        <div class="profile-header">
                            <div class="profile-avatar" id="profileAvatar" style="cursor: pointer;">
                                <?php if (!empty($user['photo'])): ?>
                                    <img src="data:image/jpeg;base64,<?php echo base64_encode($user['photo']); ?>" alt="Photo de profil">
                                <?php else: ?>
                                    <span class="profile-avatar-text"><?php echo $initiales; ?></span>
                                <?php endif; ?>
                            </div>
                            
                            <form method="POST" enctype="multipart/form-data" class="avatar-upload">
                                <button type="button" class="avatar-upload-btn" onclick="document.getElementById('photoInput').click()">
                                    <i class="fas fa-camera"></i>
                                    <span><?php echo empty($user['photo']) ? 'Ajouter' : 'Modifier'; ?></span>
                                </button>
                                
                                <input type="file" name="photo" id="photoInput" accept="image/*" style="display: none;" onchange="this.form.submit()">
                            </form>
                        </div>
                        
                        <div class="profile-info">
                            <form method="POST">
                                <div class="profile-info-item">
                                    <span class="profile-info-label">Nom complet</span>
                                    <span class="profile-info-value" onclick="openEditModal('nom', '<?php echo htmlspecialchars($user['nom']); ?>')">
                                        <?php echo htmlspecialchars($user['nom']); ?>
                                    </span>
                                </div>
                                
                                <div class="profile-info-item">
                                    <span class="profile-info-label">Email</span>
                                    <span class="profile-info-value" onclick="openEditModal('email', '<?php echo htmlspecialchars($user['email']); ?>')">
                                        <?php echo htmlspecialchars($user['email']); ?>
                                    </span>
                                </div>
                                
                                <div class="profile-info-item">
                                    <span class="profile-info-label">Téléphone</span>
                                    <span class="profile-info-value" onclick="openEditModal('telephone', '<?php echo htmlspecialchars($user['telephone']); ?>')">
                                        <?php echo htmlspecialchars($user['telephone']); ?>
                                    </span>
                                </div>
                            </form>

                            <div class="profile-info-item" style="justify-content: center;">
                                <button class="password-btn" id="changePasswordBtn">Modifier le mot de passe</button>
                            </div>
                        </div>
                    </section>
                </div>
            </div>
        </main>
    </div>

    <!-- Modal de modification -->
    <div class="modal" id="editModal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="modal-title" id="modalTitle">Modifier</h3>
                <button class="modal-close" onclick="closeModal()">&times;</button>
            </div>
            <form method="POST" id="editForm">
                <div class="modal-body">
                    <input type="hidden" name="field" id="fieldInput">
                    <div class="form-group">
                        <label id="fieldLabel">Champ</label>
                        <input type="text" name="value" id="valueInput" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="closeModal()">Annuler</button>
                    <button type="submit" class="btn btn-primary">Enregistrer</button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Modal pour la photo agrandie -->
    <div class="photo-modal" id="photoModal">
        <div class="photo-modal-content">
            <span class="close-photo-modal" id="closePhotoModal">&times;</span>
            <img id="enlargedPhoto" src="" alt="Photo de profil agrandie">
        </div>
    </div>
    
    <!-- Modal pour le changement de mot de passe -->
    <div class="modal password-modal" id="passwordModal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="modal-title">Modifier le mot de passe</h3>
                <button class="modal-close" id="closePasswordModal">&times;</button>
            </div>
            <form method="POST" id="passwordForm">
                <div class="modal-body">
                    <!-- Étape 1 : Vérification du mot de passe actuel -->
                    <div id="step1" class="password-steps">
                        <div class="form-group">
                            <label for="currentPassword">Veuillez renseigner le mot de passe actuel</label>
                            <input type="password" name="current_password" id="currentPassword" required>
                            <div class="password-error" id="currentPasswordError"></div>
                        </div>
                        <button type="button" class="btn btn-primary" id="validateCurrentPassword">Valider</button>
                    </div>
                    
                    <!-- Étape 2 : Définition du nouveau mot de passe -->
                    <div id="step2" class="password-steps">
                        <div class="form-group">
                            <label for="newPassword">Définir le nouveau mot de passe</label>
                            <input type="password" name="new_password" id="newPassword" required minlength="8">
                        </div>
                        <div class="form-group">
                            <label for="confirmPassword">Confirmer le nouveau mot de passe</label>
                            <input type="password" name="confirm_password" id="confirmPassword" required minlength="8">
                            <div class="password-error" id="passwordMatchError"></div>
                        </div>
                        <button type="submit" class="btn btn-primary" id="submitNewPassword">Valider la création du nouveau mot de passe</button>
                    </div>
                </div>
            </form>
        </div>
    </div>
    <script>
        // Gestion du menu mobile
        const mobileMenuBtn = document.getElementById('mobileMenuBtn');
        const sidebar = document.querySelector('.sidebar');
        
        if (mobileMenuBtn && sidebar) {
            mobileMenuBtn.addEventListener('click', function() {
                sidebar.classList.toggle('active');
                this.classList.toggle('active');
            });
        }

        // Gestion du thème sombre/clair
        const themeToggle = document.getElementById('themeToggle');
        
        themeToggle.addEventListener('click', function() {
            document.body.classList.toggle('dark-mode');
            
            if (document.body.classList.contains('dark-mode')) {
                themeToggle.innerHTML = '<i class="fas fa-sun"></i>';
                themeToggle.style.color = '#FFD43B';
            } else {
                themeToggle.innerHTML = '<i class="fas fa-moon"></i>';
                themeToggle.style.color = '';
            }
        });

        // Vérifier le mode sombre au chargement
        document.addEventListener('DOMContentLoaded', function() {
            if (document.body.classList.contains('dark-mode')) {
                themeToggle.innerHTML = '<i class="fas fa-sun"></i>';
                themeToggle.style.color = '#FFD43B';
            }
        });

        // Gestion de l'agrandissement de la photo de profil
        const profileAvatar = document.getElementById('profileAvatar');
        const photoModal = document.getElementById('photoModal');
        const enlargedPhoto = document.getElementById('enlargedPhoto');
        const closePhotoModal = document.getElementById('closePhotoModal');

        if (profileAvatar && photoModal) {
            profileAvatar.addEventListener('click', function() {
                const avatarImg = this.querySelector('img');
                if (avatarImg) {
                    enlargedPhoto.src = avatarImg.src;
                    photoModal.style.display = 'flex';
                    document.body.style.overflow = 'hidden'; // Empêche le défilement de la page
                }
            });
        }

        if (closePhotoModal) {
            closePhotoModal.addEventListener('click', function() {
                photoModal.style.display = 'none';
                document.body.style.overflow = 'auto'; // Rétablit le défilement
            });
        }

        // Fermer en cliquant à l'extérieur de l'image
        photoModal.addEventListener('click', function(e) {
            if (e.target === photoModal) {
                photoModal.style.display = 'none';
                document.body.style.overflow = 'auto';
            }
        });

        // Fermer avec la touche ESC
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape' && photoModal.style.display === 'flex') {
                photoModal.style.display = 'none';
                document.body.style.overflow = 'auto';
            }
        });

        // Gestion du changement de mot de passe
        const changePasswordBtn = document.getElementById('changePasswordBtn');
        const passwordModal = document.getElementById('passwordModal');
        const closePasswordModal = document.getElementById('closePasswordModal');
        const validateCurrentPassword = document.getElementById('validateCurrentPassword');
        const submitNewPassword = document.getElementById('submitNewPassword');
        const step1 = document.getElementById('step1');
        const step2 = document.getElementById('step2');
        const currentPasswordError = document.getElementById('currentPasswordError');
        const passwordMatchError = document.getElementById('passwordMatchError');
        const passwordForm = document.getElementById('passwordForm');

        if (changePasswordBtn) {
            changePasswordBtn.addEventListener('click', function() {
                passwordModal.style.display = 'flex';
                step1.style.display = 'block';
                step2.style.display = 'none';
                passwordForm.reset();
                currentPasswordError.style.display = 'none';
                passwordMatchError.style.display = 'none';
            });
        }

        if (closePasswordModal) {
            closePasswordModal.addEventListener('click', function() {
                passwordModal.style.display = 'none';
            });
        }

        // Fermer en cliquant à l'extérieur
        passwordModal.addEventListener('click', function(e) {
            if (e.target === passwordModal) {
                passwordModal.style.display = 'none';
            }
        });

        // Validation du mot de passe actuel
        if (validateCurrentPassword) {
            validateCurrentPassword.addEventListener('click', function() {
                const currentPassword = document.getElementById('currentPassword').value;
                
                if (currentPassword) {
                    fetch('verify_password.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/x-www-form-urlencoded',
                        },
                        body: `current_password=${encodeURIComponent(currentPassword)}`
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            step1.style.display = 'none';
                            step2.style.display = 'block';
                            currentPasswordError.style.display = 'none';
                        } else {
                            currentPasswordError.textContent = data.message || 'Mot de passe incorrect';
                            currentPasswordError.style.display = 'block';
                        }
                    })
                    .catch(error => {
                        console.error('Erreur:', error);
                        currentPasswordError.textContent = 'Une erreur est survenue';
                        currentPasswordError.style.display = 'block';
                    });
                } else {
                    currentPasswordError.textContent = 'Veuillez entrer votre mot de passe actuel';
                    currentPasswordError.style.display = 'block';
                }
            });
        }

        // Validation du nouveau mot de passe
        if (passwordForm) {
            passwordForm.addEventListener('submit', function(e) {
                e.preventDefault();
                
                const newPassword = document.getElementById('newPassword').value;
                const confirmPassword = document.getElementById('confirmPassword').value;
                
                if (newPassword !== confirmPassword) {
                    passwordMatchError.textContent = 'Les mots de passe ne correspondent pas';
                    passwordMatchError.style.display = 'block';
                    return;
                }
                
                if (newPassword.length < 8) {
                    passwordMatchError.textContent = 'Le mot de passe doit contenir au moins 8 caractères';
                    passwordMatchError.style.display = 'block';
                    return;
                }
                
                passwordMatchError.style.display = 'none';
                
                const formData = new FormData(passwordForm);
                formData.append('user_id', <?php echo $user_id; ?>);
                
                fetch('update_password.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        alert('Mot de passe modifié avec succès!');
                        passwordModal.style.display = 'none';
                    } else {
                        passwordMatchError.textContent = data.message || 'Erreur lors de la modification du mot de passe';
                        passwordMatchError.style.display = 'block';
                    }
                })
                .catch(error => {
                    console.error('Erreur:', error);
                    passwordMatchError.textContent = 'Une erreur est survenue';
                    passwordMatchError.style.display = 'block';
                });
            });
        }

        // Fonction pour ouvrir le modal d'édition
        function openEditModal(field, value) {
            const editModal = document.getElementById('editModal');
            const fieldInput = document.getElementById('fieldInput');
            const valueInput = document.getElementById('valueInput');
            const fieldLabel = document.getElementById('fieldLabel');
            const modalTitle = document.getElementById('modalTitle');
            
            // Configurer le modal en fonction du champ à éditer
            fieldInput.value = field;
            valueInput.value = value;
            
            switch (field) {
                case 'nom':
                    modalTitle.textContent = 'Modifier le nom complet';
                    fieldLabel.textContent = 'Nom complet';
                    valueInput.type = 'text';
                    break;
                case 'email':
                    modalTitle.textContent = 'Modifier l\'email';
                    fieldLabel.textContent = 'Adresse email';
                    valueInput.type = 'email';
                    break;
                case 'telephone':
                    modalTitle.textContent = 'Modifier le téléphone';
                    fieldLabel.textContent = 'Numéro de téléphone';
                    valueInput.type = 'tel';
                    break;
            }
            
            // Afficher le modal
            editModal.style.display = 'flex';
            valueInput.focus();
        }

        // Fonction pour fermer le modal
        function closeModal() {
            document.getElementById('editModal').style.display = 'none';
        }

        // Fermer le modal en cliquant à l'extérieur
        document.getElementById('editModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeModal();
            }
        });

        // Masquer les messages après 5 secondes
        setTimeout(() => {
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(alert => {
                alert.style.display = 'none';
            });
        }, 5000);
    </script>
</body>
</html>