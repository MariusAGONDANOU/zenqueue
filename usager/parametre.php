<?php
include 'sidebar.php'

?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>VODAHO - Paramètres</title>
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
            --btp-color: linear-gradient(135deg, #FF7E5F, #FEB47B);
            --commerce-color: linear-gradient(135deg, #6A11CB, #2575FC);
            --assurance-color: linear-gradient(135deg, #11998E, #38EF7D);
            --stylisme-color: linear-gradient(135deg, #FF00CC, #333399);
            --agro-color: linear-gradient(135deg, #FDC830, #F37335);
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

        .theme-toggle, .notification-btn {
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

        .dark-mode .theme-toggle,
        .dark-mode .notification-btn {
            background: #2c2c2c;
            color: #f8f9fa;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }

        .notification-btn {
            position: relative;
        }

        .notification-badge {
            position: absolute;
            top: -3px;
            right: -3px;
            width: 18px;
            height: 18px;
            background: var(--danger);
            color: white;
            border-radius: 50%;
            font-size: 0.65rem;
            display: flex;
            align-items: center;
            justify-content: center;
            border: 2px solid var(--light);
            font-weight: bold;
        }

        .dark-mode .notification-badge {
            border-color: var(--dark);
        }

        /* Styles spécifiques à la page Paramètres */
        .settings-container {
            display: flex;
            flex-direction: column;
            gap: 1.5rem;
        }
        
        .settings-section {
            background: white;
            border-radius: var(--border-radius);
            padding: 1.5rem;
            box-shadow: var(--card-shadow);
        }
        
        .dark-mode .settings-section {
            background: var(--dark);
        }
        
        .settings-section h3 {
            font-size: 1.2rem;
            margin-bottom: 1.2rem;
            color: var(--text);
            display: flex;
            align-items: center;
            gap: 0.8rem;
        }
        
        .settings-section h3 i {
            color: var(--primary);
        }
        
        .settings-group {
            margin-bottom: 1.5rem;
        }
        
        .settings-group:last-child {
            margin-bottom: 0;
        }
        
        .settings-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 1rem 0;
            border-bottom: 1px solid rgba(0,0,0,0.05);
        }
        
        .dark-mode .settings-item {
            border-bottom: 1px solid rgba(255,255,255,0.05);
        }
        
        .settings-item:last-child {
            border-bottom: none;
        }
        
        .settings-info {
            flex: 1;
        }
        
        .settings-info h4 {
            font-size: 0.95rem;
            font-weight: 600;
            color: var(--text);
            margin-bottom: 0.3rem;
        }
        
        .settings-info p {
            font-size: 0.8rem;
            color: #95a5a6;
        }
        
        .dark-mode .settings-info p {
            color: #b2b2b2;
        }
        
        .toggle-switch {
            position: relative;
            display: inline-block;
            width: 50px;
            height: 24px;
            margin-left: 1rem;
        }
        
        .toggle-switch input {
            opacity: 0;
            width: 0;
            height: 0;
        }
        
        .slider {
            position: absolute;
            cursor: pointer;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background-color: #ccc;
            transition: .4s;
            border-radius: 34px;
        }
        
        .slider:before {
            position: absolute;
            content: "";
            height: 16px;
            width: 16px;
            left: 4px;
            bottom: 4px;
            background-color: white;
            transition: .4s;
            border-radius: 50%;
        }
        
        input:checked + .slider {
            background: linear-gradient(135deg, var(--primary), var(--secondary));
        }
        
        input:checked + .slider:before {
            transform: translateX(26px);
        }
        
        .select-wrapper {
            position: relative;
            width: 150px;
        }
        
        .select-wrapper select {
            width: 100%;
            padding: 0.5rem;
            border: 1px solid rgba(0,0,0,0.1);
            border-radius: 8px;
            font-size: 0.85rem;
            background: var(--light);
            color: var(--text);
            appearance: none;
        }
        
        .dark-mode .select-wrapper select {
            background: #2c2c2c;
            border-color: rgba(255,255,255,0.1);
        }
        
        .select-wrapper::after {
            content: "\f078";
            font-family: "Font Awesome 6 Free";
            font-weight: 900;
            position: absolute;
            right: 10px;
            top: 50%;
            transform: translateY(-50%);
            pointer-events: none;
            color: var(--text);
            font-size: 0.7rem;
        }
        
        .btn-save {
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            color: white;
            border: none;
            padding: 0.8rem 1.5rem;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            margin-left: auto;
        }
        
        .btn-save:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(106, 17, 203, 0.3);
        }
        
        .account-info {
            display: flex;
            align-items: center;
            gap: 1rem;
            margin-bottom: 1.5rem;
        }
        
        .account-avatar {
            width: 70px;
            height: 70px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.8rem;
            font-weight: bold;
        }
        
        .account-details h3 {
            font-size: 1.2rem;
            margin-bottom: 0.3rem;
            color: var(--text);
        }
        
        .account-details p {
            font-size: 0.85rem;
            color: #95a5a6;
        }
        
        .dark-mode .account-details p {
            color: #b2b2b2;
        }
        
        .btn-change-avatar {
            background: none;
            border: none;
            color: var(--primary);
            font-size: 0.8rem;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 0.3rem;
            margin-top: 0.5rem;
        }
        
        .btn-change-avatar i {
            font-size: 0.7rem;
        }
        
        .danger-zone {
            border: 1px solid var(--danger);
            border-radius: var(--border-radius);
            padding: 1.5rem;
            margin-top: 1rem;
        }
        
        .danger-zone h4 {
            color: var(--danger);
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .btn-danger {
            background: none;
            border: 1px solid var(--danger);
            color: var(--danger);
            padding: 0.6rem 1rem;
            border-radius: 6px;
            font-size: 0.85rem;
            cursor: pointer;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .btn-danger:hover {
            background: var(--danger);
            color: white;
        }

        /* Responsive */
        @media (max-width: 992px) {
            .sidebar {
                transform: translateX(-100%);
                border-radius: 0 var(--border-radius) var(--border-radius) 0;
            }
            
            .sidebar.active {
                transform: translateX(0);
            }
            
            .main-content {
                margin-left: 0;
            }
            
            .menu-toggle {
                display: flex;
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
            
            .account-info {
                flex-direction: column;
                text-align: center;
            }
        }

        @media (max-width: 576px) {
            .settings-item {
                flex-direction: column;
                align-items: flex-start;
                gap: 0.8rem;
            }
            
            .select-wrapper {
                width: 100%;
            }
            
            .toggle-switch {
                align-self: flex-end;
            }
        }
        .mobile-menu-btn {
    display: none; /* Caché par défaut - visible seulement sur mobile */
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

@media (max-width: 992px) {
    .mobile-menu-btn {
        display: flex; /* Visible seulement sur mobile/tablette */
    }
}
    </style>
</head>
<body>
   <button class="mobile-menu-btn" id="mobileMenuBtn">
        <i class="fas fa-bars"></i>
    </button>

    <div class="app-container">
       
 
        <!-- Contenu principal -->
        <main class="main-content">
            <div class="content-container">
                <div class="content-header">
                    <div class="page-title">
                        <h1>Paramètres</h1>
                        <p>Personnalisez votre expérience VODAHO</p>
                    </div>
                    <div class="header-actions">
                        <button class="theme-toggle" id="themeToggle">
                            <i class="fas fa-moon"></i>
                        </button>
                        <button class="notification-btn">
                            <i class="fas fa-bell"></i>
                            <span class="notification-badge">3</span>
                        </button>
                    </div>
                </div>

                <div class="settings-container">
                    <!-- Section Compte -->
                    <section class="settings-section">
                        <h3><i class="fas fa-user-circle"></i> Compte</h3>
                        
                        <div class="account-info">
                            <div class="account-avatar">JD</div>
                            <div class="account-details">
                                <h3>John Doe</h3>
                                <p>john.doe@example.com</p>
                                <button class="btn-change-avatar">
                                    <i class="fas fa-camera"></i> Changer la photo
                                </button>
                            </div>
                        </div>
                        
                        <div class="settings-group">
                            <div class="settings-item">
                                <div class="settings-info">
                                    <h4>Nom complet</h4>
                                    <p>John Doe</p>
                                </div>
                                <button class="btn-edit">
                                    <i class="fas fa-pencil-alt"></i>
                                </button>
                            </div>
                            
                            <div class="settings-item">
                                <div class="settings-info">
                                    <h4>Email</h4>
                                    <p>john.doe@example.com</p>
                                </div>
                                <button class="btn-edit">
                                    <i class="fas fa-pencil-alt"></i>
                                </button>
                            </div>
                            
                            <div class="settings-item">
                                <div class="settings-info">
                                    <h4>Téléphone</h4>
                                    <p>+225 07 07 07 07 07</p>
                                </div>
                                <button class="btn-edit">
                                    <i class="fas fa-pencil-alt"></i>
                                </button>
                            </div>
                            
                            <div class="settings-item">
                                <div class="settings-info">
                                    <h4>Mot de passe</h4>
                                    <p>••••••••••</p>
                                </div>
                                <button class="btn-edit">
                                    <i class="fas fa-pencil-alt"></i>
                                </button>
                            </div>
                        </div>
                    </section>
                    
                    <!-- Section Préférences -->
                    <section class="settings-section">
                        <h3><i class="fas fa-sliders-h"></i> Préférences</h3>
                        
                        <div class="settings-group">
                            <div class="settings-item">
                                <div class="settings-info">
                                    <h4>Mode sombre</h4>
                                    <p>Activer l'interface sombre</p>
                                </div>
                                <label class="toggle-switch">
                                    <input type="checkbox" id="darkModeToggle">
                                    <span class="slider"></span>
                                </label>
                            </div>
                            
                            <div class="settings-item">
                                <div class="settings-info">
                                    <h4>Langue</h4>
                                    <p>Définir la langue de l'application</p>
                                </div>
                                <div class="select-wrapper">
                                    <select id="languageSelect">
                                        <option value="fr" selected>Français</option>
                                        <option value="en">English</option>
                                    </select>
                                </div>
                            </div>
                            
                            <div class="settings-item">
                                <div class="settings-info">
                                    <h4>Notifications</h4>
                                    <p>Activer les notifications push</p>
                                </div>
                                <label class="toggle-switch">
                                    <input type="checkbox" id="notificationsToggle" checked>
                                    <span class="slider"></span>
                                </label>
                            </div>
                            
                            <div class="settings-item">
                                <div class="settings-info">
                                    <h4>Notifications par email</h4>
                                    <p>Recevoir des rappels par email</p>
                                </div>
                                <label class="toggle-switch">
                                    <input type="checkbox" id="emailNotificationsToggle" checked>
                                    <span class="slider"></span>
                                </label>
                            </div>
                        </div>
                    </section>
                    
                    <!-- Section Confidentialité -->
                    <section class="settings-section">
                        <h3><i class="fas fa-shield-alt"></i> Confidentialité</h3>
                        
                        <div class="settings-group">
                            <div class="settings-item">
                                <div class="settings-info">
                                    <h4>Partage de données</h4>
                                    <p>Autoriser le partage de données anonymes</p>
                                </div>
                                <label class="toggle-switch">
                                    <input type="checkbox" id="dataSharingToggle">
                                    <span class="slider"></span>
                                </label>
                            </div>
                            
                            <div class="settings-item">
                                <div class="settings-info">
                                    <h4>Historique des réservations</h4>
                                    <p>Conserver l'historique pendant 6 mois</p>
                                </div>
                                <label class="toggle-switch">
                                    <input type="checkbox" id="historyToggle" checked>
                                    <span class="slider"></span>
                                </label>
                            </div>
                        </div>
                        
                        <div class="danger-zone">
                            <h4><i class="fas fa-exclamation-triangle"></i> Zone de danger</h4>
                            <button class="btn-danger">
                                <i class="fas fa-trash-alt"></i> Supprimer mon compte
                            </button>
                        </div>
                    </section>
                    
                    <button class="btn-save">
                        <i class="fas fa-save"></i> Enregistrer les modifications
                    </button>
                </div>
            </div>
        </main>
    </div>

    <script>
      

        // Gestion du thème sombre/clair
        const themeToggle = document.getElementById('themeToggle');
        const darkModeToggle = document.getElementById('darkModeToggle');
        
        themeToggle.addEventListener('click', function() {
            document.body.classList.toggle('dark-mode');
            
            // Synchroniser avec le toggle des paramètres
            darkModeToggle.checked = document.body.classList.contains('dark-mode');
            
            if (document.body.classList.contains('dark-mode')) {
                themeToggle.innerHTML = '<i class="fas fa-sun"></i>';
                themeToggle.style.color = '#FFD43B';
            } else {
                themeToggle.innerHTML = '<i class="fas fa-moon"></i>';
                themeToggle.style.color = '';
            }
        });

        // Synchroniser le toggle du dark mode avec le système
        darkModeToggle.addEventListener('change', function() {
            document.body.classList.toggle('dark-mode', this.checked);
            
            // Mettre à jour l'icône du bouton de thème
            if (this.checked) {
                themeToggle.innerHTML = '<i class="fas fa-sun"></i>';
                themeToggle.style.color = '#FFD43B';
            } else {
                themeToggle.innerHTML = '<i class="fas fa-moon"></i>';
                themeToggle.style.color = '';
            }
        });

        // Vérifier le mode sombre au chargement
        document.addEventListener('DOMContentLoaded', function() {
            // Vérifier si le mode sombre est activé
            if (document.body.classList.contains('dark-mode')) {
                darkModeToggle.checked = true;
                themeToggle.innerHTML = '<i class="fas fa-sun"></i>';
                themeToggle.style.color = '#FFD43B';
            }
            
            // Gestion des boutons d'édition
            document.querySelectorAll('.btn-edit').forEach(btn => {
                btn.addEventListener('click', function(e) {
                    e.preventDefault();
                    const settingItem = this.closest('.settings-item');
                    const currentValue = settingItem.querySelector('p').textContent;
                    const settingName = settingItem.querySelector('h4').textContent;
                    
                    // Ici vous pourriez ouvrir un modal ou transformer le texte en champ d'édition
                    alert(`Édition de ${settingName}: ${currentValue}`);
                });
            });
            
            // Gestion du bouton de changement de photo
            document.querySelector('.btn-change-avatar').addEventListener('click', function() {
                alert('Fonctionnalité de changement de photo à implémenter');
            });
            
            // Gestion du bouton de suppression de compte
            document.querySelector('.btn-danger').addEventListener('click', function() {
                if (confirm('Êtes-vous sûr de vouloir supprimer définitivement votre compte ? Cette action est irréversible.')) {
                    alert('Compte supprimé (simulation)');
                }
            });
            
            // Gestion du bouton d'enregistrement
            document.querySelector('.btn-save').addEventListener('click', function() {
                // Récupérer toutes les valeurs des paramètres
                const settings = {
                    darkMode: document.getElementById('darkModeToggle').checked,
                    language: document.getElementById('languageSelect').value,
                    notifications: document.getElementById('notificationsToggle').checked,
                    emailNotifications: document.getElementById('emailNotificationsToggle').checked,
                    dataSharing: document.getElementById('dataSharingToggle').checked,
                    history: document.getElementById('historyToggle').checked
                };
                
                console.log('Paramètres à enregistrer:', settings);
                alert('Paramètres enregistrés avec succès !');
            });
        });
         document.addEventListener('DOMContentLoaded', function() {
    const mobileMenuBtn = document.getElementById('mobileMenuBtn');
    const sidebar = document.querySelector('.sidebar');
    
    if (mobileMenuBtn && sidebar) {
        mobileMenuBtn.addEventListener('click', function() {
            sidebar.classList.toggle('active');
            this.classList.toggle('active');
        });
    }
});
    </script>
</body>
</html>