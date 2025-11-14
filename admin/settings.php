<?php
include 'sidebar_admin.php'
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>VODAHO - Paramètres Système</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary: #6a11cb;
            --primary-light: rgba(106, 17, 203, 0.1);
            --secondary: #2575fc;
            --accent: #ff00cc;
            --text: #2c3e50;
            --text-light: #7f8c8d;
            --light: #f8f9fa;
            --dark: #16213e;
            --danger: #e74c3c;
            --success: #2ecc71;
            --warning: #f39c12;
            --info: #1abc9c;
            --border-radius: 12px;
            --card-shadow: 0 5px 15px rgba(0,0,0,0.05);
            --transition: all 0.3s ease;
        }

        /* Dark Mode Variables */
        body.dark-mode {
            background-color: #121212;
            color: #f8f9fa;
            --light: #1e1e1e;
            --text: #f8f9fa;
            --text-light: #b0b0b0;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        body {
            background-color: var(--light);
            color: var(--text);
            transition: var(--transition);
        }

        .main-content {
            padding: 1.5rem;
            background: var(--light);
            transition: var(--transition);
            overflow-y: auto;
            margin-left: 290px;
        }

        .content-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
            background: white;
            padding: 1rem 1.5rem;
            border-radius: var(--border-radius);
            box-shadow: var(--card-shadow);
            transition: var(--transition);
        }

        .dark-mode .content-header {
            background: var(--dark);
        }

        .page-title h1 {
            font-size: 1.8rem;
            color: rgb(15, 190, 176);
            margin-bottom: 0.5rem;
            transition: var(--transition);
        }

        .dark-mode .page-title h1 {
            color: var(--secondary);
        }

        .page-title p {
            color: var(--text-light);
            font-size: 0.9rem;
            transition: var(--transition);
        }

        .header-actions {
            display: flex;
            gap: 0.8rem;
        }

        .header-btn {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            border: none;
            background: white;
            box-shadow: var(--card-shadow);
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            color: rgb(15, 190, 176);
            transition: var(--transition);
        }

        .dark-mode .header-btn {
            background: rgba(255,255,255,0.1);
            color: white;
        }

        .header-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 10px rgba(0,0,0,0.1);
        }

        /* Tabs Navigation */
        .settings-tabs {
            display: flex;
            border-bottom: 1px solid #ddd;
            margin-bottom: 1.5rem;
            overflow-x: auto;
        }

        .dark-mode .settings-tabs {
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }

        .settings-tab {
            padding: 0.8rem 1.5rem;
            cursor: pointer;
            border-bottom: 3px solid transparent;
            transition: var(--transition);
            white-space: nowrap;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .settings-tab:hover {
            color: rgb(15, 190, 176);
        }

        .settings-tab.active {
            color: rgb(15, 190, 176);
            border-bottom: 3px solid rgb(15, 190, 176);
        }

        /* Settings Content */
        .settings-content {
            background: white;
            border-radius: var(--border-radius);
            box-shadow: var(--card-shadow);
            padding: 1.5rem;
            transition: var(--transition);
        }

        .dark-mode .settings-content {
            background: var(--dark);
        }

        .tab-content {
            display: none;
        }

        .tab-content.active {
            display: block;
        }

        .settings-section {
            margin-bottom: 2rem;
        }

        .settings-section h2 {
            font-size: 1.3rem;
            margin-bottom: 1.5rem;
            padding-bottom: 0.8rem;
            border-bottom: 1px solid #eee;
        }

        .dark-mode .settings-section h2 {
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }

        .form-group {
            margin-bottom: 1.5rem;
        }

        .form-group label {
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
            transition: var(--transition);
        }

        .dark-mode .form-control {
            background-color: rgba(255,255,255,0.1);
            border-color: rgba(255,255,255,0.2);
            color: white;
        }

        .form-control:focus {
            border-color: var(--primary);
            outline: none;
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
        }

        .form-actions {
            display: flex;
            justify-content: flex-end;
            gap: 1rem;
            margin-top: 2rem;
        }

        .form-btn {
            padding: 0.8rem 1.5rem;
            border: none;
            border-radius: var(--border-radius);
            font-weight: 500;
            cursor: pointer;
            transition: var(--transition);
        }

        .form-btn.cancel {
            background: none;
            color: var(--text-light);
        }

        .form-btn.save {
            background: rgb(15, 190, 176);
            color: white;
        }

        .form-btn:hover {
            opacity: 0.9;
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
            border-radius: 24px;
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
            background-color: rgb(15, 190, 176);
        }

        input:checked + .slider:before {
            transform: translateX(26px);
        }

        .toggle-group {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0.8rem 0;
            border-bottom: 1px solid #eee;
        }

        .dark-mode .toggle-group {
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }

        .toggle-label {
            flex: 1;
        }

        .toggle-description {
            font-size: 0.9rem;
            color: var(--text-light);
            margin-top: 0.3rem;
        }

        .badge {
            display: inline-block;
            padding: 0.3rem 0.6rem;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 500;
        }

        .badge-primary {
            background: var(--primary-light);
            color: rgb(15, 190, 176);
        }

        .badge-success {
            background: rgba(46, 204, 113, 0.1);
            color: var(--success);
        }

        .badge-warning {
            background: rgba(243, 156, 18, 0.1);
            color: var(--warning);
        }

        .badge-danger {
            background: rgba(231, 76, 60, 0.1);
            color: var(--danger);
        }

        .api-key {
            display: flex;
            align-items: center;
            background: var(--primary-light);
            padding: 0.8rem;
            border-radius: var(--border-radius);
            font-family: monospace;
            margin-bottom: 1rem;
        }

        .api-key button {
            margin-left: auto;
            background: none;
            border: none;
            color: rgb(15, 190, 176);
            cursor: pointer;
        }

        .logs-container {
            max-height: 400px;
            overflow-y: auto;
            border: 1px solid #eee;
            border-radius: var(--border-radius);
            padding: 1rem;
            font-family: monospace;
            font-size: 0.9rem;
            background: var(--light);
        }

        .dark-mode .logs-container {
            border-color: rgba(255,255,255,0.1);
            background: rgba(255,255,255,0.05);
        }

        .log-entry {
            padding: 0.5rem 0;
            border-bottom: 1px solid #eee;
        }

        .dark-mode .log-entry {
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }

        .log-entry:last-child {
            border-bottom: none;
        }

        .log-date {
            color: var(--text-light);
            margin-right: 1rem;
        }

        .log-info {
            color: var(--info);
        }

        .log-warning {
            color: var(--warning);
        }

        .log-error {
            color: var(--danger);
        }

        /* Permissions Table */
        .permissions-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 1.5rem;
        }

        .permissions-table th {
            text-align: left;
            padding: 1rem;
            background: var(--light);
            color: var(--text-light);
            font-weight: 500;
            font-size: 0.9rem;
        }

        .dark-mode .permissions-table th {
            background: rgba(255,255,255,0.05);
        }

        .permissions-table td {
            padding: 1rem;
            border-bottom: 1px solid #eee;
        }

        .dark-mode .permissions-table td {
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }

        .permissions-table tr:last-child td {
            border-bottom: none;
        }

        .permission-checkbox {
            width: 20px;
            height: 20px;
        }

        /* Integration Cards */
        .integration-cards {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 1.5rem;
            margin-bottom: 1.5rem;
        }

        .integration-card {
            background: white;
            border-radius: var(--border-radius);
            padding: 1.5rem;
            box-shadow: var(--card-shadow);
            transition: var(--transition);
        }

        .dark-mode .integration-card {
            background: var(--dark);
        }

        .integration-header {
            display: flex;
            align-items: center;
            margin-bottom: 1rem;
        }

        .integration-icon {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            background: var(--primary-light);
            display: flex;
            align-items: center;
            justify-content: center;
            color: rgb(15, 190, 176);
            font-size: 1.5rem;
            margin-right: 1rem;
        }

        .integration-name {
            font-weight: 600;
            margin-bottom: 0.3rem;
        }

        .integration-status {
            font-size: 0.8rem;
        }

        .integration-status.active {
            color: var(--success);
        }

        .integration-status.inactive {
            color: var(--text-light);
        }

        .integration-actions {
            display: flex;
            justify-content: space-between;
            margin-top: 1rem;
        }

        /* Backup Section */
        .backup-options {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
            gap: 1.5rem;
            margin-bottom: 1.5rem;
        }

        .backup-card {
            background: white;
            border-radius: var(--border-radius);
            padding: 1.5rem;
            box-shadow: var(--card-shadow);
            transition: var(--transition);
            text-align: center;
        }

        .dark-mode .backup-card {
            background: var(--dark);
        }

        .backup-icon {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            background: var(--primary-light);
            display: flex;
            align-items: center;
            justify-content: center;
            color: rgb(15, 190, 176);
            font-size: 1.5rem;
            margin: 0 auto 1rem;
        }

        .backup-title {
            font-weight: 600;
            margin-bottom: 0.5rem;
        }

        .backup-description {
            font-size: 0.9rem;
            color: var(--text-light);
            margin-bottom: 1rem;
        }

        /* About Section */
        .about-card {
            background: white;
            border-radius: var(--border-radius);
            padding: 1.5rem;
            box-shadow: var(--card-shadow);
            transition: var(--transition);
            margin-bottom: 1.5rem;
        }

        .dark-mode .about-card {
            background: var(--dark);
        }

        .about-header {
            display: flex;
            align-items: center;
            margin-bottom: 1.5rem;
        }

        .about-logo {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            background: var(--primary-light);
            display: flex;
            align-items: center;
            justify-content: center;
            color: rgb(15, 190, 176);
            font-size: 2rem;
            margin-right: 1.5rem;
        }

        .about-title {
            font-size: 1.5rem;
            font-weight: 700;
            margin-bottom: 0.3rem;
        }

        .about-version {
            font-size: 0.9rem;
            color: var(--text-light);
        }

        .about-info {
            margin-bottom: 1.5rem;
        }

        .about-info-item {
            display: flex;
            margin-bottom: 0.8rem;
        }

        .about-info-label {
            font-weight: 500;
            width: 150px;
        }

        /* Responsive */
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

            .form-row {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <!-- Main Content -->
    <main class="main-content">
        <div class="content-header">
            <div class="page-title">
                <h1>Paramètres Système</h1>
                <p>Configuration avancée du système ZenQueue</p>
            </div>
            <div class="header-actions">
                <!-- <button class="header-btn notification-btn">
                    <i class="fas fa-bell"></i>
                    <span class="notification-badge">3</span>
                </button> -->
                <button class="header-btn">
                    <i class="fas fa-question-circle"></i>
                </button>
                <button class="header-btn" id="themeToggle">
                    <i class="fas fa-moon"></i>
                </button>
            </div>
        </div>

        <!-- Settings Tabs -->
        <div class="settings-tabs">
            <div class="settings-tab active" data-tab="general">
                <i class="fas fa-cog"></i> Général
            </div>
            <div class="settings-tab" data-tab="permissions">
                <i class="fas fa-users-cog"></i> Permissions
            </div>
            <div class="settings-tab" data-tab="integrations">
                <i class="fas fa-plug"></i> Intégrations
            </div>
            <div class="settings-tab" data-tab="security">
                <i class="fas fa-shield-alt"></i> Sécurité
            </div>
            <div class="settings-tab" data-tab="api">
                <i class="fas fa-terminal"></i> API
            </div>
            <div class="settings-tab" data-tab="backup">
                <i class="fas fa-file-export"></i> Sauvegarde
            </div>
            <div class="settings-tab" data-tab="logs">
                <i class="fas fa-history"></i> Journaux
            </div>
            <div class="settings-tab" data-tab="about">
                <i class="fas fa-info-circle"></i> À propos
            </div>
        </div>

        <!-- Settings Content -->
        <div class="settings-content">
            <!-- General Settings Tab -->
            <div id="general-tab" class="tab-content active">
                <div class="settings-section">
                    <h2><i class="fas fa-cog"></i> Paramètres Généraux</h2>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="system-name">Nom du système</label>
                            <input type="text" id="system-name" class="form-control" value="ZenQueue">
                        </div>
                        
                        <div class="form-group">
                            <label for="timezone">Fuseau horaire</label>
                            <select id="timezone" class="form-control">
                                <option>Afrique/Abidjan</option>
                                <option selected>Afrique/Dakar</option>
                                <option>Afrique/Casablanca</option>
                                <option>Europe/Paris</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="date-format">Format de date</label>
                            <select id="date-format" class="form-control">
                                <option>JJ/MM/AAAA</option>
                                <option selected>JJ-MM-AAAA</option>
                                <option>AAAA-MM-JJ</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="time-format">Format d'heure</label>
                            <select id="time-format" class="form-control">
                                <option selected>24 heures</option>
                                <option>12 heures</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="default-language">Langue par défaut</label>
                            <select id="default-language" class="form-control">
                                <option selected>Français</option>
                                <option>Anglais</option>
                                <option>Espagnol</option>
                                <option>Arabe</option>
                            </select>
                    </div>
                </div>
                
                <div class="settings-section">
                    <h2><i class="fas fa-toggle-on"></i> Fonctionnalités du Système</h2>
                    
                    <div class="toggle-group">
                        <div class="toggle-label">
                            <div>Mode maintenance</div>
                            <div class="toggle-description">Bloque l'accès au système pour tous sauf les administrateurs</div>
                        </div>
                        <label class="switch">
                            <input type="checkbox">
                            <span class="slider"></span>
                        </label>
                    </div>
                    
                    <div class="toggle-group">
                        <div class="toggle-label">
                            <div>Notifications par email</div>
                            <div class="toggle-description">Active l'envoi de notifications par email aux utilisateurs</div>
                        </div>
                        <label class="switch">
                            <input type="checkbox" checked>
                            <span class="slider"></span>
                        </label>
                    </div>
                    
                    <div class="toggle-group">
                        <div class="toggle-label">
                            <div>Analyse des performances</div>
                            <div class="toggle-description">Collecte des données pour améliorer le système</div>
                        </div>
                        <label class="switch">
                            <input type="checkbox" checked>
                            <span class="slider"></span>
                        </label>
                    </div>
                    
                    <div class="toggle-group">
                        <div class="toggle-label">
                            <div>Validation SMS</div>
                            <div class="toggle-description">Active la vérification en deux étapes par SMS</div>
                        </div>
                        <label class="switch">
                            <input type="checkbox">
                            <span class="slider"></span>
                        </label>
                    </div>
                </div>
                
                <div class="form-actions">
                    <button class="form-btn cancel">Annuler</button>
                    <button class="form-btn save">Enregistrer les modifications</button>
                </div>
            </div>

            <!-- Permissions Tab -->
            <div id="permissions-tab" class="tab-content">
                <div class="settings-section">
                    <h2><i class="fas fa-user-lock"></i> Gestion des Permissions</h2>
                    
                    <div class="form-group">
                        <label for="role-select">Rôle</label>
                        <select id="role-select" class="form-control">
                            <option value="admin">Administrateur</option>
                            <option value="supervisor">Superviseur</option>
                            <option value="agent" selected>Agent</option>
                            <option value="guest">Invité</option>
                        </select>
                    </div>
                    
                    <table class="permissions-table">
                        <thead>
                            <tr>
                                <th>Permission</th>
                                <th>Description</th>
                                <th>Accès</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td>Gestion des agents</td>
                                <td>Ajouter, modifier ou supprimer des agents</td>
                                <td><input type="checkbox" class="permission-checkbox"></td>
                            </tr>
                            <tr>
                                <td>Gestion des files d'attente</td>
                                <td>Créer ou modifier des files d'attente</td>
                                <td><input type="checkbox" class="permission-checkbox" checked></td>
                            </tr>
                            <tr>
                                <td>Vue analytique</td>
                                <td>Accéder aux tableaux de bord analytiques</td>
                                <td><input type="checkbox" class="permission-checkbox" checked></td>
                            </tr>
                            <tr>
                                <td>Export de données</td>
                                <td>Exporter des données du système</td>
                                <td><input type="checkbox" class="permission-checkbox"></td>
                            </tr>
                            <tr>
                                <td>Paramètres système</td>
                                <td>Modifier les paramètres globaux</td>
                                <td><input type="checkbox" class="permission-checkbox"></td>
                            </tr>
                        </tbody>
                    </table>
                    
                    <div class="form-actions">
                        <button class="form-btn cancel">Annuler</button>
                        <button class="form-btn save">Enregistrer les permissions</button>
                    </div>
                </div>
            </div>

            <!-- Integrations Tab -->
            <div id="integrations-tab" class="tab-content">
                <div class="settings-section">
                    <h2><i class="fas fa-puzzle-piece"></i> Intégrations Tierces</h2>
                    <p>Connectez ZenQueue à d'autres services pour étendre ses fonctionnalités.</p>
                    
                    <div class="integration-cards">
                        <div class="integration-card">
                            <div class="integration-header">
                                <div class="integration-icon">
                                    <i class="fas fa-sms"></i>
                                </div>
                                <div>
                                    <div class="integration-name">Service SMS</div>
                                    <div class="integration-status active">Connecté</div>
                                </div>
                            </div>
                            <p>Envoyez des notifications SMS aux clients et agents.</p>
                            <div class="integration-actions">
                                <button class="form-btn cancel">Configurer</button>
                                <button class="form-btn save">Déconnecter</button>
                            </div>
                        </div>
                        
                        <div class="integration-card">
                            <div class="integration-header">
                                <div class="integration-icon">
                                    <i class="fas fa-envelope"></i>
                                </div>
                                <div>
                                    <div class="integration-name">Email Professionnel</div>
                                    <div class="integration-status inactive">Non connecté</div>
                                </div>
                            </div>
                            <p>Envoyez des emails professionnels directement depuis ZenQueue.</p>
                            <div class="integration-actions">
                                <button class="form-btn save">Connecter</button>
                            </div>
                        </div>
                        
                        <div class="integration-card">
                            <div class="integration-header">
                                <div class="integration-icon">
                                    <i class="fas fa-calendar-alt"></i>
                                </div>
                                <div>
                                    <div class="integration-name">Google Calendar</div>
                                    <div class="integration-status inactive">Non connecté</div>
                                </div>
                            </div>
                            <p>Synchronisez les rendez-vous avec Google Calendar.</p>
                            <div class="integration-actions">
                                <button class="form-btn save">Connecter</button>
                            </div>
                        </div>
                        
                        <div class="integration-card">
                            <div class="integration-header">
                                <div class="integration-icon">
                                    <i class="fas fa-file-invoice"></i>
                                </div>
                                <div>
                                    <div class="integration-name">Système de Facturation</div>
                                    <div class="integration-status active">Connecté</div>
                                </div>
                            </div>
                            <p>Intégrez un système de facturation pour les services payants.</p>
                            <div class="integration-actions">
                                <button class="form-btn cancel">Configurer</button>
                                <button class="form-btn save">Déconnecter</button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Security Tab -->
            <div id="security-tab" class="tab-content">
                <div class="settings-section">
                    <h2><i class="fas fa-shield-alt"></i> Paramètres de Sécurité</h2>
                    
                    <div class="toggle-group">
                        <div class="toggle-label">
                            <div>Authentification à deux facteurs</div>
                            <div class="toggle-description">Requiert un code de vérification supplémentaire pour se connecter</div>
                        </div>
                        <label class="switch">
                            <input type="checkbox">
                            <span class="slider"></span>
                        </label>
                    </div>
                    
                    <div class="toggle-group">
                        <div class="toggle-label">
                            <div>Exigences de mot de passe complexes</div>
                            <div class="toggle-description">Force les utilisateurs à créer des mots de passe forts</div>
                        </div>
                        <label class="switch">
                            <input type="checkbox" checked>
                            <span class="slider"></span>
                        </label>
                    </div>
                    
                    <div class="toggle-group">
                        <div class="toggle-label">
                            <div>Expiration des mots de passe</div>
                            <div class="toggle-description">Requiert le changement de mot de passe tous les 90 jours</div>
                        </div>
                        <label class="switch">
                            <input type="checkbox" checked>
                            <span class="slider"></span>
                        </label>
                    </div>
                    
                    <div class="form-group">
                        <label for="session-timeout">Délai d'expiration de session (minutes)</label>
                        <input type="number" id="session-timeout" class="form-control" value="30" min="5" max="1440">
                    </div>
                    
                    <div class="form-group">
                        <label for="ip-restriction">Restriction d'adresse IP</label>
                        <textarea id="ip-restriction" class="form-control" rows="3" placeholder="Entrez les adresses IP autorisées, une par ligne"></textarea>
                    </div>
                    
                    <div class="form-actions">
                        <button class="form-btn cancel">Annuler</button>
                        <button class="form-btn save">Enregistrer les paramètres</button>
                    </div>
                </div>
                
                <div class="settings-section">
                    <h2><i class="fas fa-history"></i> Historique de Connexion</h2>
                    
                    <div class="logs-container">
                        <div class="log-entry">
                            <span class="log-date">[12/06/2023 09:45:23]</span>
                            <span class="log-info">Connexion réussie depuis 192.168.1.10 (Parakou)</span>
                        </div>
                        <div class="log-entry">
                            <span class="log-date">[11/06/2023 22:15:45]</span>
                            <span class="log-warning">Tentative de connexion échouée depuis 41.215.84.12 (Cotonou)</span>
                        </div>
                        <div class="log-entry">
                            <span class="log-date">[10/06/2023 15:30:18]</span>
                            <span class="log-info">Connexion réussie depuis 192.168.1.15 (Parakou)</span>
                        </div>
                        <div class="log-entry">
                            <span class="log-date">[09/06/2023 08:12:33]</span>
                            <span class="log-error">Tentative de connexion bloquée depuis 185.143.223.67 (inconnu)</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- API Tab -->
            <div id="api-tab" class="tab-content">
                <div class="settings-section">
                    <h2><i class="fas fa-code"></i> Accès API</h2>
                    <p>Configurez l'accès à l'API pour les développeurs et les intégrations tierces.</p>
                    
                    <div class="form-group">
                        <label>Clé API principale</label>
                        <div class="api-key">
                            <span><?php echo getenv('STRIPE_API_KEY') ? '••••••••••••••••••••••••••••••••' : 'Non configurée'; ?></span>
                            <button title="Copier">
                                <i class="fas fa-copy"></i>
                            </button>
                        </div>
                        <p class="toggle-description">Cette clé donne un accès complet à l'API. Gardez-la secrète.</p>
                    </div>
                    
                    <div class="form-group">
                        <label>Générer une nouvelle clé API</label>
                        <select class="form-control">
                            <option>Accès complet</option>
                            <option>Accès en lecture seule</option>
                            <option>Accès limité aux files d'attente</option>
                        </select>
                    </div>
                    
                    <button class="form-btn save">
                        <i class="fas fa-key"></i> Générer une clé API
                    </button>
                    
                    <div class="settings-section">
                        <h3><i class="fas fa-list"></i> Clés API Actives</h3>
                        
                        <table class="permissions-table">
                            <thead>
                                <tr>
                                    <th>Nom</th>
                                    <th>Clé</th>
                                    <th>Permissions</th>
                                    <th>Créée le</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td>Intégration SMS</td>
                                    <td>sk_live_...789abc</td>
                                    <td>Envoi de SMS</td>
                                    <td>10/05/2023</td>
                                    <td>
                                        <button class="form-btn cancel" style="padding: 0.3rem 0.6rem;">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </td>
                                </tr>
                                <tr>
                                    <td>Tableau de bord</td>
                                    <td>sk_live_...defghi</td>
                                    <td>Lecture seule</td>
                                    <td>22/05/2023</td>
                                    <td>
                                        <button class="form-btn cancel" style="padding: 0.3rem 0.6rem;">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Backup Tab -->
            <div id="backup-tab" class="tab-content">
                <div class="settings-section">
                    <h2><i class="fas fa-database"></i> Sauvegarde des Données</h2>
                    <p>Protégez vos données contre les pertes accidentelles.</p>
                    
                    <div class="backup-options">
                        <div class="backup-card">
                            <div class="backup-icon">
                                <i class="fas fa-cloud-download-alt"></i>
                            </div>
                            <div class="backup-title">Sauvegarde manuelle</div>
                            <div class="backup-description">Téléchargez une copie complète de vos données</div>
                            <button class="form-btn save">
                                <i class="fas fa-download"></i> Télécharger
                            </button>
                        </div>
                        
                        <div class="backup-card">
                            <div class="backup-icon">
                                <i class="fas fa-cloud-upload-alt"></i>
                            </div>
                            <div class="backup-title">Restaurer</div>
                            <div class="backup-description">Restaurer les données à partir d'une sauvegarde</div>
                            <button class="form-btn save">
                                <i class="fas fa-upload"></i> Restaurer
                            </button>
                        </div>
                        
                        <div class="backup-card">
                            <div class="backup-icon">
                                <i class="fas fa-cloud"></i>
                            </div>
                            <div class="backup-title">Sauvegarde automatique</div>
                            <div class="backup-description">Configurez des sauvegardes automatiques quotidiennes</div>
                            <button class="form-btn save">
                                <i class="fas fa-cog"></i> Configurer
                            </button>
                        </div>
                    </div>
                    
                    <div class="settings-section">
                        <h3><i class="fas fa-history"></i> Historique des Sauvegardes</h3>
                        
                        <table class="permissions-table">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Taille</th>
                                    <th>Type</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td>12/06/2023 02:00</td>
                                    <td>45 MB</td>
                                    <td>Automatique</td>
                                    <td>
                                        <button class="form-btn cancel" style="padding: 0.3rem 0.6rem; margin-right: 0.3rem;">
                                            <i class="fas fa-download"></i>
                                        </button>
                                        <button class="form-btn cancel" style="padding: 0.3rem 0.6rem;">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </td>
                                </tr>
                                <tr>
                                    <td>05/06/2023 02:00</td>
                                    <td>43 MB</td>
                                    <td>Automatique</td>
                                    <td>
                                        <button class="form-btn cancel" style="padding: 0.3rem 0.6rem; margin-right: 0.3rem;">
                                            <i class="fas fa-download"></i>
                                        </button>
                                        <button class="form-btn cancel" style="padding: 0.3rem 0.6rem;">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </td>
                                </tr>
                                <tr>
                                    <td>29/05/2023 15:30</td>
                                    <td>42 MB</td>
                                    <td>Manuelle</td>
                                    <td>
                                        <button class="form-btn cancel" style="padding: 0.3rem 0.6rem; margin-right: 0.3rem;">
                                            <i class="fas fa-download"></i>
                                        </button>
                                        <button class="form-btn cancel" style="padding: 0.3rem 0.6rem;">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Logs Tab -->
            <div id="logs-tab" class="tab-content">
                <div class="settings-section">
                    <h2><i class="fas fa-clipboard-list"></i> Journaux Système</h2>
                    <p>Surveillez l'activité et les erreurs du système.</p>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="log-level">Niveau de journalisation</label>
                            <select id="log-level" class="form-control">
                                <option>Débogage (tous les événements)</option>
                                <option selected>Information (recommandé)</option>
                                <option>Avertissements et erreurs</option>
                                <option>Erreurs seulement</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="log-retention">Conservation des journaux</label>
                            <select id="log-retention" class="form-control">
                                <option>7 jours</option>
                                <option selected>30 jours</option>
                                <option>90 jours</option>
                                <option>1 an</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="logs-container">
                        <div class="log-entry">
                            <span class="log-date">[12/06/2023 09:45:23]</span>
                            <span class="log-info">Système: Mise à jour des paramètres généraux par Admin</span>
                        </div>
                        <div class="log-entry">
                            <span class="log-date">[12/06/2023 08:30:12]</span>
                            <span class="log-info">Base de données: Sauvegarde automatique effectuée</span>
                        </div>
                        <div class="log-entry">
                            <span class="log-date">[11/06/2023 22:15:45]</span>
                            <span class="log-warning">Sécurité: Tentative de connexion échouée pour l'utilisateur "admin"</span>
                        </div>
                        <div class="log-entry">
                            <span class="log-date">[11/06/2023 18:20:33]</span>
                            <span class="log-info">API: Nouvelle connexion depuis 192.168.1.45</span>
                        </div>
                        <div class="log-entry">
                            <span class="log-date">[11/06/2023 15:10:28]</span>
                            <span class="log-error">Erreur: Échec de connexion au service SMS</span>
                        </div>
                        <div class="log-entry">
                            <span class="log-date">[10/06/2023 10:05:17]</span>
                            <span class="log-info">Système: Mise à jour des permissions des agents</span>
                        </div>
                        <div class="log-entry">
                            <span class="log-date">[10/06/2023 09:30:45]</span>
                            <span class="log-info">File d'attente: Nouveau ticket créé #4587</span>
                        </div>
                        <div class="log-entry">
                            <span class="log-date">[09/06/2023 16:45:12]</span>
                            <span class="log-warning">Performance: Temps de réponse élevé sur le serveur</span>
                        </div>
                        <div class="log-entry">
                            <span class="log-date">[09/06/2023 14:20:33]</span>
                            <span class="log-info">Utilisateur: Nouvel agent créé (Marie Bernard)</span>
                        </div>
                        <div class="log-entry">
                            <span class="log-date">[08/06/2023 11:15:28]</span>
                            <span class="log-error">Base de données: Erreur de connexion temporaire</span>
                        </div>
                    </div>
                    
                    <div class="form-actions">
                        <button class="form-btn cancel">
                            <i class="fas fa-download"></i> Télécharger les journaux
                        </button>
                        <button class="form-btn save">
                            <i class="fas fa-sync-alt"></i> Actualiser
                        </button>
                    </div>
                </div>
            </div>

            <!-- About Tab -->
            <div id="about-tab" class="tab-content">
                <div class="about-card">
                    <div class="about-header">
                        <div class="about-logo">
                            <i class="fas fa-users"></i>
                        </div>
                        <div>
                            <div class="about-title">ZenQueue</div>
                            <div class="about-version">Version 2.5.1</div>
                        </div>
                    </div>
                    
                    <div class="about-info">
                        <div class="about-info-item">
                            <div class="about-info-label">Dernière mise à jour:</div>
                            <div>05/06/2023</div>
                        </div>
                        <div class="about-info-item">
                            <div class="about-info-label">Licence:</div>
                            <div>Entreprise</div>
                        </div>
                        <div class="about-info-item">
                            <div class="about-info-label">Expiration de la licence:</div>
                            <div>15/12/2024</div>
                        </div>
                        <div class="about-info-item">
                            <div class="about-info-label">Serveur:</div>
                            <div>production-vodaho-01</div>
                        </div>
                        <div class="about-info-item">
                            <div class="about-info-label">Base de données:</div>
                            <div>MySQL 8.0.32</div>
                        </div>
                    </div>
                    
                    <p>Système de gestion de file d'attente développé par VODAHO Solutions pour optimiser le flux des clients et améliorer l'efficacité des services.</p>
                </div>
                
                <div class="settings-section">
                    <h2><i class="fas fa-question-circle"></i> Support Technique</h2>
                    
                    <div class="form-group">
                        <label>Email de support</label>
                        <div class="api-key">
                            <span>support@vodaho.com</span>
                            <button title="Copier">
                                <i class="fas fa-copy"></i>
                            </button>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label>Numéro de support</label>
                        <div class="api-key">
                            <span>+229 01 62 04 04 44</span>
                            <button title="Copier">
                                <i class="fas fa-copy"></i>
                            </button>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label>Documentation</label>
                        <button class="form-btn save" style="width: 100%;">
                            <i class="fas fa-book"></i> Accéder à la documentation
                        </button>
                    </div>
                    
                    <div class="form-group">
                        <label>Mises à jour</label>
                        <button class="form-btn save" style="width: 100%;">
                            <i class="fas fa-sync-alt"></i> Vérifier les mises à jour
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <script>
        // Gestion du thème sombre/clair
        const themeToggle = document.getElementById('themeToggle');
        themeToggle.addEventListener('click', function() {
            document.body.classList.toggle('dark-mode');
            if (document.body.classList.contains('dark-mode')) {
                themeToggle.innerHTML = '<i class="fas fa-sun"></i>';
                localStorage.setItem('darkMode', 'enabled');
            } else {
                themeToggle.innerHTML = '<i class="fas fa-moon"></i>';
                localStorage.setItem('darkMode', 'disabled');
            }
        });

        if (localStorage.getItem('darkMode') === 'enabled') {
            document.body.classList.add('dark-mode');
            themeToggle.innerHTML = '<i class="fas fa-sun"></i>';
        }

        // Gestion des onglets
        document.querySelectorAll('.settings-tab').forEach(tab => {
            tab.addEventListener('click', function() {
                // Désactiver tous les onglets
                document.querySelectorAll('.settings-tab').forEach(t => t.classList.remove('active'));
                document.querySelectorAll('.tab-content').forEach(c => c.classList.remove('active'));
                
                // Activer l'onglet cliqué
                this.classList.add('active');
                const tabId = this.getAttribute('data-tab');
                document.getElementById(`${tabId}-tab`).classList.add('active');
            });
        });

        // Simulation d'enregistrement
        document.querySelectorAll('.form-btn.save').forEach(btn => {
            btn.addEventListener('click', function() {
                // Trouver l'onglet parent
                let tabContent = this.closest('.tab-content');
                while(tabContent && !tabContent.id) {
                    tabContent = tabContent.parentElement;
                }
                
                if(tabContent && tabContent.id) {
                    const tabName = tabContent.id.replace('-tab', '');
                    alert(`Paramètres ${tabName} enregistrés avec succès`);
                } else {
                    alert('Paramètres enregistrés avec succès');
                }
            });
        });

        // Copier les clés API
        document.querySelectorAll('.api-key button').forEach(btn => {
            btn.addEventListener('click', function() {
                const apiKey = this.parentElement.querySelector('span').textContent;
                navigator.clipboard.writeText(apiKey.trim());
                
                // Afficher un feedback
                const originalHtml = this.innerHTML;
                this.innerHTML = '<i class="fas fa-check"></i>';
                setTimeout(() => {
                    this.innerHTML = originalHtml;
                }, 2000);
            });
        });

        // Gestion des permissions
        document.getElementById('role-select').addEventListener('change', function() {
            const role = this.value;
            
            // Simuler le chargement des permissions selon le rôle
            console.log(`Chargement des permissions pour le rôle: ${role}`);
            
            // Ici vous mettriez à jour les cases à cocher selon le rôle sélectionné
            document.querySelectorAll('.permission-checkbox').forEach(checkbox => {
                checkbox.checked = Math.random() > 0.5; // Simulation aléatoire
            });
        });
    </script>
</body>
</html>