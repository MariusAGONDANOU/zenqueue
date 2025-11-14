<?php
include 'sidebar_agent.php'
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Paramètres - Agent Agro-Business</title>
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
            --agro-color: linear-gradient(135deg, #FDC830, #F37335);
            --sidebar-width: 280px;
            --border-radius: 12px;
            --card-shadow: 0 5px 15px rgba(0,0,0,0.05);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        body {
            background-color: #f5f7fa;
            color: #333;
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
            font-size: 1.8rem;
            color: var(--secondary);
            margin-bottom: 0.5rem;
        }

        .page-title p {
            color: #7f8c8d;
            font-size: 0.9rem;
        }

        /* Onglets de navigation */
        .settings-tabs {
            display: flex;
            border-bottom: 1px solid #ddd;
            margin-bottom: 1.5rem;
            overflow-x: auto;
            padding-bottom: 1px;
        }

        .dark-mode .settings-tabs {
            border-bottom-color: #444;
        }

        .tab-item {
            padding: 0.8rem 1.5rem;
            cursor: pointer;
            border-bottom: 3px solid transparent;
            transition: all 0.3s;
            white-space: nowrap;
            font-weight: 500;
            color: #7f8c8d;
            display: flex;
            align-items: center;
            gap: 0.6rem;
        }

        .tab-item:hover {
            color: var(--primary);
        }

        .tab-item.active {
            color: var(--primary);
            border-bottom-color: var(--primary);
            background-color: rgba(106, 17, 203, 0.05);
        }

        .dark-mode .tab-item.active {
            background-color: rgba(106, 17, 203, 0.2);
        }

        .tab-item i {
            font-size: 0.9rem;
        }

        /* Contenu des paramètres */
        .settings-content {
            background: white;
            border-radius: var(--border-radius);
            box-shadow: var(--card-shadow);
            padding: 1.5rem;
        }

        .dark-mode .settings-content {
            background: var(--dark);
        }

        .settings-section {
            display: none;
        }

        .settings-section.active {
            display: block;
        }

        .section-title {
            font-size: 1.3rem;
            color: var(--secondary);
            margin-bottom: 1.5rem;
            padding-bottom: 0.5rem;
            border-bottom: 1px solid #eee;
        }

        .dark-mode .section-title {
            border-bottom-color: #333;
        }

        /* Formulaire */
        .form-group {
            margin-bottom: 1.5rem;
        }

        .form-label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 500;
        }

        .form-control {
            width: 100%;
            padding: 0.8rem;
            border: 1px solid #ddd;
            border-radius: var(--border-radius);
            font-size: 1rem;
            transition: all 0.3s;
        }

        .dark-mode .form-control {
            background: #2c2c2c;
            border-color: #444;
            color: #f8f9fa;
        }

        .form-control:focus {
            border-color: var(--primary);
            outline: none;
            box-shadow: 0 0 0 3px rgba(106, 17, 203, 0.2);
        }

        .form-text {
            font-size: 0.8rem;
            color: #7f8c8d;
            margin-top: 0.3rem;
        }

        .btn {
            padding: 0.8rem 1.5rem;
            border: none;
            border-radius: var(--border-radius);
            font-size: 1rem;
            cursor: pointer;
            transition: all 0.3s;
        }

        .btn-primary {
            background: var(--primary);
            color: white;
        }

        .btn-primary:hover {
            background: #5a0db5;
            transform: translateY(-2px);
        }

        /* Notifications */
        .notification-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 1rem 0;
            border-bottom: 1px solid #eee;
        }

        .dark-mode .notification-item {
            border-bottom-color: #333;
        }

        .notification-info {
            flex: 1;
        }

        .notification-title {
            font-weight: 500;
            margin-bottom: 0.3rem;
        }

        .notification-desc {
            font-size: 0.9rem;
            color: #7f8c8d;
        }

        .switch {
            position: relative;
            display: inline-block;
            width: 50px;
            height: 24px;
        }

        .switch input {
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
            background-color: var(--success);
        }

        input:checked + .slider:before {
            transform: translateX(26px);
        }

        /* Responsive */
        @media (max-width: 768px) {
            .content-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 1rem;
            }
            
            .settings-tabs {
                flex-wrap: wrap;
                border-bottom: none;
            }
            
            .tab-item {
                padding: 0.6rem 1rem;
                border-bottom: none;
                border-radius: 20px;
                margin-bottom: 0.5rem;
                background: rgba(0,0,0,0.05);
            }
            
            .dark-mode .tab-item {
                background: rgba(255,255,255,0.1);
            }
            
            .tab-item.active {
                border-bottom: none;
                background: rgba(106, 17, 203, 0.1);
            }
            
            .dark-mode .tab-item.active {
                background: rgba(106, 17, 203, 0.3);
            }
        }
    </style>
</head>
<body>
    <div class="app-container">
        <!-- Contenu principal -->
        <main class="main-content">
            <div class="content-container">
                <div class="content-header">
                    <div class="page-title">
                        <h1>Paramètres</h1>
                        <p>Gérez vos préférences et votre compte</p>
                    </div>
                </div>

                <!-- Onglets de navigation horizontale -->
                <div class="settings-tabs">
                    <div class="tab-item active" data-target="profile">
                        <i class="fas fa-user"></i>
                        <span>Profil</span>
                    </div>
                    <div class="tab-item" data-target="notifications">
                        <i class="fas fa-bell"></i>
                        <span>Notifications</span>
                    </div>
                    <div class="tab-item" data-target="security">
                        <i class="fas fa-lock"></i>
                        <span>Sécurité</span>
                    </div>
                    <div class="tab-item" data-target="preferences">
                        <i class="fas fa-cog"></i>
                        <span>Préférences</span>
                    </div>
                    <div class="tab-item" data-target="queue-settings">
                        <i class="fas fa-tractor"></i>
                        <span>File Agro</span>
                    </div>
                </div>

                <!-- Contenu des paramètres -->
                <div class="settings-content">
                    <!-- Section Profil -->
                    <div class="settings-section active" id="profile-section">
                        <h2 class="section-title">Profil</h2>
                        <form>
                            <div class="form-group">
                                <label class="form-label">Nom complet</label>
                                <input type="text" class="form-control" value="Jean Dupont">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Email</label>
                                <input type="email" class="form-control" value="j.dupont@agrobusiness.com">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Téléphone</label>
                                <input type="tel" class="form-control" value="+33 6 12 34 56 78">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Poste</label>
                                <input type="text" class="form-control" value="Conseiller Agro-Business" disabled>
                            </div>
                            <button type="submit" class="btn btn-primary">Enregistrer</button>
                        </form>
                    </div>

                    <!-- Section Notifications -->
                    <div class="settings-section" id="notifications-section">
                        <h2 class="section-title">Préférences de notifications</h2>
                        
                        <div class="notification-item">
                            <div class="notification-info">
                                <div class="notification-title">Nouveaux tickets</div>
                                <div class="notification-desc">Recevoir une notification pour chaque nouveau ticket</div>
                            </div>
                            <label class="switch">
                                <input type="checkbox" checked>
                                <span class="slider"></span>
                            </label>
                        </div>
                        
                        <div class="notification-item">
                            <div class="notification-info">
                                <div class="notification-title">Rappels de tickets</div>
                                <div class="notification-desc">Notifications pour les tickets en attente trop longtemps</div>
                            </div>
                            <label class="switch">
                                <input type="checkbox" checked>
                                <span class="slider"></span>
                            </label>
                        </div>
                        
                        <div class="notification-item">
                            <div class="notification-info">
                                <div class="notification-title">Transferts de tickets</div>
                                <div class="notification-desc">Notifications lorsque un ticket vous est transféré</div>
                            </div>
                            <label class="switch">
                                <input type="checkbox">
                                <span class="slider"></span>
                            </label>
                        </div>
                        
                        <div class="notification-item">
                            <div class="notification-info">
                                <div class="notification-title">Résumé quotidien</div>
                                <div class="notification-desc">Recevoir un résumé de votre activité en fin de journée</div>
                            </div>
                            <label class="switch">
                                <input type="checkbox" checked>
                                <span class="slider"></span>
                            </label>
                        </div>
                    </div>

                    <!-- Section Sécurité -->
                    <div class="settings-section" id="security-section">
                        <h2 class="section-title">Sécurité</h2>
                        <form>
                            <div class="form-group">
                                <label class="form-label">Mot de passe actuel</label>
                                <input type="password" class="form-control">
                                <small class="form-text">Entrez votre mot de passe actuel pour confirmer les changements</small>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Nouveau mot de passe</label>
                                <input type="password" class="form-control">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Confirmer le nouveau mot de passe</label>
                                <input type="password" class="form-control">
                            </div>
                            <button type="submit" class="btn btn-primary">Changer le mot de passe</button>
                        </form>
                        
                        <h3 style="margin-top: 2rem; margin-bottom: 1rem;">Sécurité avancée</h3>
                        <div class="notification-item">
                            <div class="notification-info">
                                <div class="notification-title">Authentification à deux facteurs</div>
                                <div class="notification-desc">Ajoutez une couche de sécurité supplémentaire à votre compte</div>
                            </div>
                            <label class="switch">
                                <input type="checkbox">
                                <span class="slider"></span>
                            </label>
                        </div>
                    </div>

                    <!-- Section Préférences -->
                    <div class="settings-section" id="preferences-section">
                        <h2 class="section-title">Préférences</h2>
                        
                        <form>
                            <div class="form-group">
                                <label class="form-label">Thème de l'interface</label>
                                <select class="form-control" id="themeSelect">
                                    <option value="light">Clair</option>
                                    <option value="dark">Sombre</option>
                                    <option value="auto">Automatique (selon l'appareil)</option>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label">Langue</label>
                                <select class="form-control">
                                    <option value="fr" selected>Français</option>
                                    <option value="en">English</option>
                                    <option value="es">Español</option>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label">Format des dates</label>
                                <select class="form-control">
                                    <option value="dd/mm/yyyy" selected>JJ/MM/AAAA</option>
                                    <option value="mm/dd/yyyy">MM/JJ/AAAA</option>
                                    <option value="yyyy-mm-dd">AAAA-MM-JJ</option>
                                </select>
                            </div>
                            
                            <button type="submit" class="btn btn-primary">Enregistrer</button>
                        </form>
                    </div>

                    <!-- Section File Agro-Business -->
                    <div class="settings-section" id="queue-settings-section">
                        <h2 class="section-title">Paramètres de la file Agro-Business</h2>
                        
                        <form>
                            <div class="form-group">
                                <label class="form-label">Statut de disponibilité</label>
                                <select class="form-control">
                                    <option value="available" selected>Disponible</option>
                                    <option value="busy">Occupé</option>
                                    <option value="away">Absent</option>
                                    <option value="offline">Hors ligne</option>
                                </select>
                                <small class="form-text">Ce statut détermine si vous recevez de nouveaux tickets</small>
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label">Limite de tickets simultanés</label>
                                <select class="form-control">
                                    <option value="1">1 ticket</option>
                                    <option value="2">2 tickets</option>
                                    <option value="3" selected>3 tickets</option>
                                    <option value="4">4 tickets</option>
                                    <option value="5">5 tickets</option>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label">Temps moyen de traitement</label>
                                <select class="form-control">
                                    <option value="10">10 minutes</option>
                                    <option value="15" selected>15 minutes</option>
                                    <option value="20">20 minutes</option>
                                    <option value="25">25 minutes</option>
                                    <option value="30">30 minutes</option>
                                </select>
                                <small class="form-text">Utilisé pour estimer les temps d'attente des clients</small>
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label">Spécialités</label>
                                <div style="margin-top: 0.5rem;">
                                    <label style="display: block;">
                                        <input type="checkbox" checked> Agriculture durable
                                    </label>
                                    <label style="display: block;">
                                        <input type="checkbox" checked> Équipements agricoles
                                    </label>
                                    <label style="display: block;">
                                        <input type="checkbox"> Agroalimentaire
                                    </label>
                                    <label style="display: block;">
                                        <input type="checkbox" checked> Financement agricole
                                    </label>
                                    <label style="display: block;">
                                        <input type="checkbox"> Irrigation
                                    </label>
                                </div>
                                <small class="form-text">Ces spécialités déterminent les types de tickets que vous recevez</small>
                            </div>
                            
                            <button type="submit" class="btn btn-primary">Enregistrer</button>
                        </form>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <script>
        // Navigation entre les onglets
        document.querySelectorAll('.tab-item').forEach(item => {
            item.addEventListener('click', function() {
                // Retirer la classe active de tous les onglets
                document.querySelectorAll('.tab-item').forEach(i => i.classList.remove('active'));
                document.querySelectorAll('.settings-section').forEach(s => s.classList.remove('active'));
                
                // Ajouter la classe active à l'onglet cliqué
                this.classList.add('active');
                
                // Afficher la section correspondante
                const target = this.getAttribute('data-target');
                document.getElementById(`${target}-section`).classList.add('active');
            });
        });

        // Gestion du thème
        const themeToggle = document.createElement('button');
        themeToggle.className = 'header-btn';
        themeToggle.id = 'themeToggle';
        themeToggle.title = 'Changer de thème';
        themeToggle.innerHTML = '<i class="fas fa-moon"></i>';
        
        themeToggle.addEventListener('click', function() {
            document.body.classList.toggle('dark-mode');
            if (document.body.classList.contains('dark-mode')) {
                themeToggle.innerHTML = '<i class="fas fa-sun"></i>';
                themeToggle.title = 'Thème clair';
                localStorage.setItem('darkMode', 'enabled');
                document.getElementById('themeSelect').value = 'dark';
            } else {
                themeToggle.innerHTML = '<i class="fas fa-moon"></i>';
                themeToggle.title = 'Thème sombre';
                localStorage.setItem('darkMode', 'disabled');
                document.getElementById('themeSelect').value = 'light';
            }
        });

        // Synchronisation du sélecteur de thème
        document.getElementById('themeSelect').addEventListener('change', function() {
            if (this.value === 'dark' || (this.value === 'auto' && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
                document.body.classList.add('dark-mode');
                localStorage.setItem('darkMode', 'enabled');
                themeToggle.innerHTML = '<i class="fas fa-sun"></i>';
                themeToggle.title = 'Thème clair';
            } else {
                document.body.classList.remove('dark-mode');
                localStorage.setItem('darkMode', 'disabled');
                themeToggle.innerHTML = '<i class="fas fa-moon"></i>';
                themeToggle.title = 'Thème sombre';
            }
        });

        // Vérifier le thème au chargement
        if (localStorage.getItem('darkMode') === 'enabled') {
            document.body.classList.add('dark-mode');
            themeToggle.innerHTML = '<i class="fas fa-sun"></i>';
            themeToggle.title = 'Thème clair';
            document.getElementById('themeSelect').value = 'dark';
        } else if (localStorage.getItem('darkMode') === 'disabled') {
            document.body.classList.remove('dark-mode');
            themeToggle.innerHTML = '<i class="fas fa-moon"></i>';
            themeToggle.title = 'Thème sombre';
            document.getElementById('themeSelect').value = 'light';
        }

        // Ajouter le bouton de thème au header
        document.querySelector('.content-header').appendChild(themeToggle);
    </script>
</body>
</html>