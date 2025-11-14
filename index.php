<?php
session_start();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ZenQueue - Gestion de files d'attente intelligente</title>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700&family=Playfair+Display:wght@400;500;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #7F5AF0;
            --secondary: #2CB67D;
            --accent: #FF3864;
            --text: #16161A;
            --light: #FFFFFE;
            --dark: #0E172C;
            --highlight: #F9C74F;
            --purple: #A78BFA;
            --teal: #14B8A6;
            --commerce-color: linear-gradient(135deg, var(--purple), var(--primary));
            --card-shadow: 0 8px 32px rgba(0,0,0,0.1);
            --border-radius: 16px;
            --transition: all 0.4s cubic-bezier(0.23, 1, 0.32, 1);
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Montserrat', sans-serif;
            background-color: var(--light);
            color: var(--text);
            line-height: 1.6;
            overflow-x: hidden;
        }
        
        .container {
            width: 90%;
            max-width: 1200px;
            margin: 0 auto;
        }
        
        /* Header */
        .header {
            background: var(--light);
            padding: 1.5rem 0;
            position: sticky;
            top: 0;
            z-index: 1000;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            border-bottom: 1px solid rgba(0,0,0,0.05);
        }
        
        .header-container {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .logo {
            font-family: 'Playfair Display', serif;
            font-size: 1.8rem;
            font-weight: 700;
            text-decoration: none;
            color: var(--primary);
            letter-spacing: 0.5px;
        }
        
        .logo span {
            color: var(--accent);
        }
        
        .nav-links {
            display: flex;
            gap: 1rem;
        }
        
        .nav-link {
            padding: 0.75rem 1.75rem;
            border-radius: 50px;
            text-decoration: none;
            font-weight: 600;
            transition: var(--transition);
            font-size: 0.95rem;
            letter-spacing: 0.3px;
        }
        
        .nav-link-primary {
            background: var(--primary);
            color: var(--light);
            box-shadow: 0 4px 14px rgba(127, 90, 240, 0.3);
        }
        
        .nav-link-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 24px rgba(127, 90, 240, 0.4);
            background: var(--purple);
        }
        
        .nav-link-secondary {
            color: var(--primary);
            border: 2px solid var(--primary);
        }
        
        .nav-link-secondary:hover {
            background: rgba(127, 90, 240, 0.05);
            transform: translateY(-2px);
        }
        
        /* Main Content */
        .main {
            padding: 4rem 0;
        }
        
        .hero {
            text-align: center;
            margin-bottom: 5rem;
        }
        
        .hero-title {
            font-family: 'Playfair Display', serif;
            font-size: 2.5rem;
            color: var(--dark);
            margin-bottom: 1.5rem;
            font-weight: 700;
            line-height: 1.3;
        }
        
        .hero-title span {
            background: linear-gradient(120deg, var(--primary), var(--accent));
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
        }
        
        .hero-subtitle {
            font-size: 1.1rem;
            max-width: 700px;
            margin: 0 auto 2.5rem;
            color: var(--text);
            opacity: 0.8;
        }
        
        /* Features Grid */
        .features-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 2rem;
            margin-bottom: 4rem;
        }
        
        .feature-card {
            background: var(--light);
            padding: 2.5rem 2rem;
            border-radius: var(--border-radius);
            box-shadow: var(--card-shadow);
            transition: var(--transition);
            position: relative;
            overflow: hidden;
            border: 1px solid rgba(0,0,0,0.03);
        }
        
        .feature-card:nth-child(1) {
            border-top: 4px solid var(--primary);
        }
        
        .feature-card:nth-child(2) {
            border-top: 4px solid var(--secondary);
        }
        
        .feature-card:nth-child(3) {
            border-top: 4px solid var(--accent);
        }
        
        .feature-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 15px 40px rgba(0,0,0,0.12);
        }
        
        .feature-icon {
            width: 50px;
            height: 50px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 1.5rem;
            font-size: 1.5rem;
            color: white;
        }
        
        .feature-card:nth-child(1) .feature-icon {
            background: var(--primary);
        }
        
        .feature-card:nth-child(2) .feature-icon {
            background: var(--secondary);
        }
        
        .feature-card:nth-child(3) .feature-icon {
            background: var(--accent);
        }
        
        .feature-title {
            font-size: 1.3rem;
            color: var(--dark);
            margin-bottom: 1rem;
            font-weight: 600;
        }
        
        .feature-text {
            font-size: 0.95rem;
            color: var(--text);
            opacity: 0.8;
        }
        
        /* CTA Button */
        .cta-container {
            text-align: center;
            position: relative;
        }
        
        .cta-button {
            display: inline-flex;
            align-items: center;
            padding: 1rem 2.5rem;
            background: linear-gradient(135deg, var(--primary), var(--purple));
            color: var(--light);
            border-radius: 50px;
            text-decoration: none;
            font-weight: 600;
            transition: var(--transition);
            box-shadow: 0 10px 30px rgba(127, 90, 240, 0.3);
            font-size: 1rem;
            letter-spacing: 0.5px;
            border: none;
            cursor: pointer;
        }
        
        .cta-button:hover {
            transform: translateY(-3px) scale(1.02);
            box-shadow: 0 15px 35px rgba(127, 90, 240, 0.4);
            background: linear-gradient(135deg, var(--purple), var(--primary));
        }
        
        /* Footer */
        .footer {
            background: var(--dark);
            color: var(--light);
            padding: 3rem 0;
            margin-top: 5rem;
        }
        
        .footer-container {
            display: flex;
            flex-direction: column;
            align-items: center;
        }
        
        .footer-logo {
            font-family: 'Playfair Display', serif;
            font-size: 1.8rem;
            font-weight: 700;
            color: var(--light);
            margin-bottom: 1.5rem;
        }
        
        .footer-text {
            opacity: 0.7;
            font-size: 0.9rem;
            text-align: center;
            max-width: 600px;
            margin: 0 auto;
        }
        
        /* Responsive Adjustments */
        @media (max-width: 768px) {
            .header-container {
                flex-direction: column;
                gap: 1.5rem;
            }
            
            .nav-links {
                width: 100%;
                justify-content: center;
                flex-wrap: wrap;
            }
            
            .hero-title {
                font-size: 2rem;
                padding: 0 1rem;
            }
            
            .hero-subtitle {
                font-size: 1rem;
                padding: 0 1rem;
            }
            
            .features-grid {
                grid-template-columns: 1fr;
                padding: 0 1rem;
            }
            
            .feature-card {
                padding: 2rem 1.5rem;
            }
        }
    </style>
</head>
<body>
    <header class="header">
        <div class="header-container container">
            <a href="#" class="logo">Zen<span>Queue</span></a>
            <nav class="nav-links">
                <a href="connexion.php" class="nav-link nav-link-primary">Connexion</a>
                <a href="connexion.php" class="nav-link nav-link-secondary">Inscription</a>
            </nav>
        </div>
    </header>

    <main class="main container">
        <section class="hero">
            <h2 class="hero-title">Optimisez votre temps avec <span>ZenQueue</span></h2>
            <p class="hero-subtitle">
                ZenQueue révolutionne la gestion des files d'attente en vous permettant de réserver votre place à distance,
                recevoir des notifications en temps réel et éviter les attentes inutiles.
            </p>
        </section>

        <div class="features-grid">
            <div class="feature-card">
                <div class="feature-icon">✧</div>
                <h3 class="feature-title">Réservation en ligne</h3>
                <p class="feature-text">Réservez votre place dans la file d'attente depuis chez vous ou votre bureau en quelques clics seulement.</p>
            </div>
            <div class="feature-card">
                <div class="feature-icon">✦</div>
                <h3 class="feature-title">Notifications temps réel</h3>
                <p class="feature-text">Recevez des alertes instantanées sur l'évolution de votre position dans la file d'attente.</p>
            </div>
            <div class="feature-card">
                <div class="feature-icon">✶</div>
                <h3 class="feature-title">Gestion optimisée</h3>
                <p class="feature-text">Solution complète pour les entreprises souhaitant optimiser leur flux clients et réduire les temps d'attente.</p>
            </div>
        </div>

        <div class="cta-container">
            <a href="connexion.php" class="cta-button">
                Démarrer l'expérience ZenQueue
            </a>
        </div>
    </main>

    <footer class="footer">
        <div class="footer-container container">
            <div class="footer-logo">ZenQueue</div>
            <p class="footer-text">&copy; <?php echo date('Y'); ?> ZenQueue. Tous droits réservés. Une solution innovante pour la gestion des files d'attente.</p>
        </div>
    </footer>
</body>
</html>