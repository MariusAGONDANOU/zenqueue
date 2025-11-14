<?php
include 'sidebar.php'
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>VODAHO - Aide & Support</title>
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
            --sidebar-width-collapsed: 80px;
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
            position: relative;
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
            flex-direction: column;
            gap: 1rem;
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
            justify-content: flex-end;
            width: 100%;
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

        /* Styles spécifiques à l'aide et support */
        .help-container {
            display: flex;
            flex-direction: column;
            gap: 1.5rem;
        }
        
        .help-search {
            position: relative;
            margin-bottom: 1.5rem;
        }
        
        .help-search input {
            width: 100%;
            padding: 0.8rem 1rem 0.8rem 3rem;
            border: 1px solid rgba(0,0,0,0.1);
            border-radius: 30px;
            font-size: 0.9rem;
            background: var(--light);
            color: var(--text);
            transition: all 0.3s;
        }
        
        .dark-mode .help-search input {
            background: #2c2c2c;
            border-color: rgba(255,255,255,0.1);
        }
        
        .help-search i {
            position: absolute;
            left: 1.2rem;
            top: 50%;
            transform: translateY(-50%);
            color: var(--primary);
        }
        
        .help-section {
            background: white;
            border-radius: var(--border-radius);
            padding: 1.5rem;
            box-shadow: var(--card-shadow);
        }
        
        .dark-mode .help-section {
            background: var(--dark);
        }
        
        .help-section h3 {
            font-size: 1.2rem;
            margin-bottom: 1.2rem;
            color: var(--text);
            display: flex;
            align-items: center;
            gap: 0.8rem;
        }
        
        .help-section h3 i {
            color: var(--primary);
        }
        
        .faq-list {
            display: flex;
            flex-direction: column;
            gap: 0.8rem;
        }
        
        .faq-item {
            border: 1px solid rgba(0,0,0,0.05);
            border-radius: 8px;
            overflow: hidden;
            transition: all 0.3s;
        }
        
        .dark-mode .faq-item {
            border-color: rgba(255,255,255,0.1);
        }
        
        .faq-question {
            padding: 1rem;
            background: rgba(0,0,0,0.02);
            display: flex;
            justify-content: space-between;
            align-items: center;
            cursor: pointer;
            font-weight: 500;
        }
        
        .dark-mode .faq-question {
            background: rgba(255,255,255,0.05);
        }
        
        .faq-question i {
            transition: transform 0.3s;
            color: var(--primary);
        }
        
        .faq-item.active .faq-question i {
            transform: rotate(180deg);
        }
        
        .faq-answer {
            padding: 0 1rem;
            max-height: 0;
            overflow: hidden;
            transition: all 0.3s;
        }
        
        .faq-item.active .faq-answer {
            padding: 0 1rem 1rem;
            max-height: 500px;
        }
        
        .contact-methods {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1.5rem;
            margin-top: 1.5rem;
        }
        
        .contact-card {
            background: rgba(106, 17, 203, 0.05);
            border-radius: var(--border-radius);
            padding: 1.5rem;
            display: flex;
            flex-direction: column;
            align-items: center;
            text-align: center;
            transition: all 0.3s;
            border: 1px solid rgba(106, 17, 203, 0.1);
        }
        
        .dark-mode .contact-card {
            background: rgba(106, 17, 203, 0.1);
            border-color: rgba(106, 17, 203, 0.2);
        }
        
        .contact-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 20px rgba(106, 17, 203, 0.1);
        }
        
        .contact-icon {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.2rem;
            margin-bottom: 1rem;
        }
        
        .contact-card h4 {
            font-size: 1rem;
            margin-bottom: 0.5rem;
            color: var(--text);
        }
        
        .contact-card p {
            font-size: 0.85rem;
            color: #95a5a6;
            margin-bottom: 1rem;
        }
        
        .dark-mode .contact-card p {
            color: #b2b2b2;
        }
        
        .contact-btn {
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            color: white;
            border: none;
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-size: 0.8rem;
            cursor: pointer;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .contact-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(106, 17, 203, 0.2);
        }
        
        .ticket-form .form-group {
            margin-bottom: 1.2rem;
        }
        
        .ticket-form label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 500;
            color: var(--text);
            font-size: 0.9rem;
        }
        
        .ticket-form input,
        .ticket-form textarea,
        .ticket-form select {
            width: 100%;
            padding: 0.8rem;
            border: 1px solid rgba(0,0,0,0.1);
            border-radius: 8px;
            font-size: 0.9rem;
            background: var(--light);
            color: var(--text);
            transition: all 0.3s;
        }
        
        .dark-mode .ticket-form input,
        .dark-mode .ticket-form textarea,
        .dark-mode .ticket-form select {
            background: #2c2c2c;
            border-color: rgba(255,255,255,0.1);
        }
        
        .ticket-form textarea {
            min-height: 120px;
            resize: vertical;
        }
        
        .btn-submit {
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
            margin-top: 1rem;
        }
        
        .btn-submit:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(106, 17, 203, 0.3);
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

        /* Responsive Design */
        @media (max-width: 992px) {
            .main-content {
                margin-left: var(--sidebar-width-collapsed);
                padding: 1rem;
            }
        }

        @media (max-width: 768px) {
            .mobile-menu-btn {
                display: flex;
            }

            .main-content {
                margin-left: 0;
                padding: 1rem;
                padding-top: 70px; /* Pour laisser de l'espace pour le bouton mobile */
            }

            .content-header {
                flex-direction: column;
                gap: 1rem;
            }

            .header-actions {
                justify-content: flex-end;
            }

            .contact-methods {
                grid-template-columns: 1fr;
            }

            .help-section {
                padding: 1rem;
            }

            .content-container {
                padding: 1rem;
            }
        }

        @media (max-width: 576px) {
            .page-title h1 {
                font-size: 1.3rem;
            }

            .help-search input {
                padding-left: 2.5rem;
            }
            
            .help-search i {
                left: 0.8rem;
            }

            .contact-card {
                padding: 1rem;
            }

            .ticket-form textarea {
                min-height: 100px;
            }
        }

        @media (max-width: 400px) {
            .main-content {
                padding: 0.8rem;
                padding-top: 60px;
            }

            .content-container {
                padding: 0.8rem;
            }

            .help-section h3 {
                font-size: 1.1rem;
            }

            .faq-question {
                padding: 0.8rem;
                font-size: 0.9rem;
            }

            .btn-submit {
                padding: 0.7rem 1.2rem;
                font-size: 0.9rem;
            }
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
                        <h1>Aide & Support</h1>
                        <p>Nous sommes là pour vous aider</p>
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

                <div class="help-container">
                    <!-- Barre de recherche -->
                    <div class="help-search">
                        <i class="fas fa-search"></i>
                        <input type="text" placeholder="Rechercher dans l'aide...">
                    </div>
                    
                    <!-- FAQ -->
                    <section class="help-section">
                        <h3><i class="fas fa-question-circle"></i> Foire aux questions</h3>
                        <div class="faq-list">
                            <div class="faq-item">
                                <div class="faq-question">
                                    <span>Comment faire une réservation ?</span>
                                    <i class="fas fa-chevron-down"></i>
                                </div>
                                <div class="faq-answer">
                                    <p>Pour faire une réservation, sélectionnez simplement la branche correspondante à votre besoin, choisissez le service désiré, puis sélectionnez une date et un créneau horaire disponible. Confirmez votre réservation et vous recevrez un ticket avec un QR code.</p>
                                </div>
                            </div>
                            
                            <div class="faq-item">
                                <div class="faq-question">
                                    <span>Puis-je annuler ou modifier une réservation ?</span>
                                    <i class="fas fa-chevron-down"></i>
                                </div>
                                <div class="faq-answer">
                                    <p>Oui, vous pouvez annuler une réservation depuis la section "Mes réservations". Pour les modifications, vous devrez annuler la réservation existante et en créer une nouvelle avec les paramètres souhaités.</p>
                                </div>
                            </div>
                            
                            <div class="faq-item">
                                <div class="faq-question">
                                    <span>Que faire si je suis en retard à mon rendez-vous ?</span>
                                    <i class="fas fa-chevron-down"></i>
                                </div>
                                <div class="faq-answer">
                                    <p>En cas de retard, votre place dans la file d'attente sera maintenue pendant les 15 premières minutes. Passé ce délai, vous serez redirigé vers la fin de la file actuelle. Nous vous recommandons d'arriver 5 minutes avant votre créneau horaire.</p>
                                </div>
                            </div>
                            
                            <div class="faq-item">
                                <div class="faq-question">
                                    <span>Comment fonctionne le système de file d'attente ?</span>
                                    <i class="fas fa-chevron-down"></i>
                                </div>
                                <div class="faq-answer">
                                    <p>VODAHO utilise un système intelligent qui estime le temps d'attente en fonction du nombre de personnes devant vous et de la complexité moyenne des demandes. Vous pouvez suivre en temps réel votre position dans la file via l'application.</p>
                                </div>
                            </div>
                            
                            <div class="faq-item">
                                <div class="faq-question">
                                    <span>Est-ce que le service est disponible 24h/24 ?</span>
                                    <i class="fas fa-chevron-down"></i>
                                </div>
                                <div class="faq-answer">
                                    <p>Les réservations peuvent être faites 24h/24, mais les services en agence sont disponibles selon les horaires d'ouverture de chaque branche. Ces horaires sont indiqués lors de la sélection d'un créneau.</p>
                                </div>
                            </div>
                        </div>
                    </section>
                    
                    <!-- Contact -->
                    <section class="help-section">
                        <h3><i class="fas fa-headset"></i> Contactez-nous</h3>
                        <div class="contact-methods">
                            <div class="contact-card">
                                <div class="contact-icon">
                                    <i class="fas fa-phone-alt"></i>
                                </div>
                                <h4>Support téléphonique</h4>
                                <p>Parlez directement avec un conseiller</p>
                                <button class="contact-btn">
                                    <i class="fas fa-phone"></i> Appeler
                                </button>
                            </div>
                            
                            <div class="contact-card">
                                <div class="contact-icon">
                                    <i class="fas fa-envelope"></i>
                                </div>
                                <h4>Email</h4>
                                <p>Envoyez-nous un message détaillé</p>
                                <button class="contact-btn">
                                    <i class="fas fa-paper-plane"></i> Écrire
                                </button>
                            </div>
                            
                            <div class="contact-card">
                                <div class="contact-icon">
                                    <i class="fas fa-comment-dots"></i>
                                </div>
                                <h4>Chat en direct</h4>
                                <p>Discutez en temps réel avec notre équipe</p>
                                <button class="contact-btn">
                                    <i class="fas fa-comments"></i> Démarrer
                                </button>
                            </div>
                        </div>
                    </section>
                    
                    <!-- Formulaire de ticket -->
                    <section class="help-section">
                        <h3><i class="fas fa-ticket-alt"></i> Ouvrir un ticket</h3>
                        <form class="ticket-form">
                            <div class="form-group">
                                <label for="ticket-subject">Sujet</label>
                                <input type="text" id="ticket-subject" placeholder="Décrivez brièvement votre problème">
                            </div>
                            
                            <div class="form-group">
                                <label for="ticket-category">Catégorie</label>
                                <select id="ticket-category">
                                    <option value="">Sélectionnez une catégorie</option>
                                    <option value="reservation">Problème de réservation</option>
                                    <option value="payment">Problème de paiement</option>
                                    <option value="account">Problème de compte</option>
                                    <option value="other">Autre</option>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label for="ticket-message">Description détaillée</label>
                                <textarea id="ticket-message" placeholder="Décrivez votre problème en détail..."></textarea>
                            </div>
                            
                            <div class="form-group">
                                <label for="ticket-attachments">Pièces jointes (optionnel)</label>
                                <input type="file" id="ticket-attachments">
                            </div>
                            
                            <button type="submit" class="btn-submit">
                                <i class="fas fa-paper-plane"></i> Envoyer la demande
                            </button>
                        </form>
                    </section>
                </div>
            </div>
        </main>
    </div>

    <script>
        // Gestion du menu mobile
        const mobileMenuBtn = document.getElementById('mobileMenuBtn');
        const sidebar = document.querySelector('.sidebar');
        
        mobileMenuBtn.addEventListener('click', function() {
            if (sidebar) {
                sidebar.classList.toggle('active');
            }
            this.classList.toggle('active');
        });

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

        // Gestion des FAQ
        document.querySelectorAll('.faq-question').forEach(question => {
            question.addEventListener('click', () => {
                const item = question.parentElement;
                item.classList.toggle('active');
                
                // Fermer les autres items
                document.querySelectorAll('.faq-item').forEach(otherItem => {
                    if (otherItem !== item && otherItem.classList.contains('active')) {
                        otherItem.classList.remove('active');
                    }
                });
            });
        });

        // Gestion des boutons de contact
        document.querySelectorAll('.contact-btn').forEach(btn => {
            btn.addEventListener('click', function(e) {
                e.preventDefault();
                const method = this.closest('.contact-card').querySelector('h4').textContent;
                alert(`Ouverture du ${method}... (simulation)`);
            });
        });

        // Gestion du formulaire de ticket
        document.querySelector('.ticket-form').addEventListener('submit', function(e) {
            e.preventDefault();
            const subject = document.getElementById('ticket-subject').value;
            const category = document.getElementById('ticket-category').value;
            
            if (!subject || !category) {
                alert('Veuillez remplir tous les champs obligatoires');
                return;
            }
            
            alert('Ticket envoyé avec succès! Notre équipe vous répondra dans les plus brefs délais.');
            this.reset();
        });

        // Gestion de la recherche
        const searchInput = document.querySelector('.help-search input');
        searchInput.addEventListener('input', function() {
            const searchTerm = this.value.toLowerCase();
            
            document.querySelectorAll('.faq-item').forEach(item => {
                const question = item.querySelector('.faq-question span').textContent.toLowerCase();
                const answer = item.querySelector('.faq-answer p').textContent.toLowerCase();
                
                if (question.includes(searchTerm) || answer.includes(searchTerm)) {
                    item.style.display = '';
                } else {
                    item.style.display = 'none';
                }
            });
        });

        // Adaptation dynamique pour les très petits écrans
        function handleResize() {
            if (window.innerWidth < 400) {
                document.querySelectorAll('.contact-btn').forEach(btn => {
                    btn.innerHTML = `<i class="fas ${btn.querySelector('i').className.split(' ')[1]}"></i>`;
                });
            } else {
                document.querySelectorAll('.contact-btn').forEach(btn => {
                    const iconClass = btn.querySelector('i').className.split(' ')[1];
                    const textMap = {
                        'fa-phone': 'Appeler',
                        'fa-paper-plane': 'Écrire',
                        'fa-comments': 'Démarrer'
                    };
                    btn.innerHTML = `<i class="fas ${iconClass}"></i> ${textMap[iconClass] || ''}`;
                });
            }
        }

        window.addEventListener('resize', handleResize);
        handleResize(); // Appel initial
    </script>
</body>
</html>