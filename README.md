# ZenQueue - Système de Gestion de File d'Attente

[![License: MIT](https://img.shields.io/badge/License-MIT-yellow.svg)](https://opensource.org/licenses/MIT)

ZenQueue est une application web complète de gestion de file d'attente conçue pour les entreprises et les établissements souhaitant optimiser l'expérience d'attente de leurs clients.

## 🚀 Fonctionnalités

- **Gestion des files d'attente** en temps réel
- **Tableau de bord** intuitif pour le suivi des clients
- **Notifications** par SMS et email
- **Rapports** et statistiques détaillés
- **Interface utilisateur** moderne et réactive
- **Gestion multi-agences** (si applicable)
- **Système de notation** des services

## 📋 Prérequis

- PHP 7.4 ou supérieur
- MySQL 5.7 ou supérieur
- Serveur web (Apache/Nginx)
- Composer (pour les dépendances PHP)
- Node.js et NPM (pour les assets frontend)

## 🛠 Installation

1. **Cloner le dépôt**
   ```bash
   git clone git@github.com:MariusAGONDANOU/zenqueue.git
   cd zenqueue
   ```

2. **Installer les dépendances**
   ```bash
   composer install
   npm install
   ```

3. **Configurer l'environnement**
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```

4. **Configurer la base de données**
   - Créer une base de données MySQL
   - Mettre à jour le fichier `.env` avec les informations de connexion
   
5. **Exécuter les migrations**
   ```bash
   php artisan migrate --seed
   ```

6. **Compiler les assets**
   ```bash
   npm run dev
   # ou pour la production :
   # npm run prod
   ```

7. **Démarrer le serveur**
   ```bash
   php artisan serve
   ```

## 🔒 Sécurité

- Toutes les données sensibles sont stockées dans des variables d'environnement
- Mots de passe hashés avec bcrypt
- Protection CSRF activée
- Headers de sécurité HTTP configurés

## 📄 Licence

Ce projet est sous licence MIT. Voir le fichier `LICENSE` pour plus de détails.

## 🤝 Contribution

Les contributions sont les bienvenues ! N'hésitez pas à ouvrir une issue ou à soumettre une pull request.

## 📧 Contact

Pour toute question ou suggestion, voici nos contacts :
E-mail : agondanoumarius3@gmail.com
Téléphone : +229 0168532046 
---

Développé avec ❤️ par Marius AGONDANOU
