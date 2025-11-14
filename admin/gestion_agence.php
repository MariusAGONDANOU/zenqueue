<?php
session_start();
require_once '../database.php';

// Vérification de l'authentification et du rôle
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header('Location: ../connexion.php');
    exit();
}

// Récupération des données
$agences = $pdo->query("SELECT * FROM agences WHERE est_supprime = 0 ORDER BY date_creation DESC")->fetchAll();

// Pagination pour les services
$servicesPerPage = 10;
$currentServicesPage = isset($_GET['services_page']) ? (int)$_GET['services_page'] : 1;
$servicesOffset = ($currentServicesPage - 1) * $servicesPerPage;
$totalServices = $pdo->query("SELECT COUNT(*) FROM services WHERE est_supprime = 0")->fetchColumn();
$totalServicesPages = ceil($totalServices / $servicesPerPage);

$services = $pdo->query("
    SELECT s.*, a.nom as agence_nom 
    FROM services s
    JOIN agences a ON s.agence_id = a.id
    WHERE s.est_supprime = 0
    ORDER BY s.date_creation DESC
    LIMIT $servicesPerPage OFFSET $servicesOffset
")->fetchAll();

// Pagination pour les files d'attente
$filesPerPage = 10;
$currentFilesPage = isset($_GET['files_page']) ? (int)$_GET['files_page'] : 1;
$filesOffset = ($currentFilesPage - 1) * $filesPerPage;
$totalFiles = $pdo->query("SELECT COUNT(*) FROM files_attente WHERE est_supprime = 0")->fetchColumn();
$totalFilesPages = ceil($totalFiles / $filesPerPage);

$files = $pdo->query("
    SELECT f.*, s.nom as service_nom, u.nom as agent_nom 
    FROM files_attente f
    JOIN services s ON f.service_id = s.id
    JOIN utilisateurs u ON f.agent_id = u.id
    WHERE f.est_supprime = 0
    ORDER BY f.date_creation DESC
    LIMIT $filesPerPage OFFSET $filesOffset
")->fetchAll();

// Récupération du nombre de services par agence
$servicesCount = [];
foreach ($services as $service) {
    $agenceId = $service['agence_id'];
    if (!isset($servicesCount[$agenceId])) {
        $servicesCount[$agenceId] = 0;
    }
    $servicesCount[$agenceId]++;
}

// Récupération du nombre d'agents
$agentsCount = $pdo->query("SELECT COUNT(*) FROM utilisateurs WHERE role = 'agent' AND est_supprime = 0")->fetchColumn();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>VODAHO - Gestion Agences & Services</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="style.css">
    <!-- SweetAlert CSS -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <!-- SweetAlert JS -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        .status-active { background-color: #d1fae5; color: #065f46; }
        .status-suspendue { background-color: #fef3c7; color: #92400e; }
        .status-en-pause { background-color: #fee2e2; color: #991b1b; }

        /* Search box styles */
        .search-box {
            padding: 8px 15px;
            border-radius: 20px;
            border: 1px solid #ddd;
            width: 250px;
            margin-right: 10px;
        }
        
        /* Pagination styles */
        .pagination {
            display: flex;
            justify-content: center;
            margin-top: 20px;
            gap: 5px;
        }
        
        .pagination a, .pagination span {
            padding: 8px 12px;
            border-radius: 4px;
            text-decoration: none;
            color: #333;
            border: 1px solid #ddd;
        }
        
        .pagination a:hover {
            background-color: #f0f0f0;
        }
        
        .pagination .active {
            background-color: #11998E;
            color: white;
            border-color: #11998E;
        }
        
        .pagination .disabled {
            color: #aaa;
            pointer-events: none;
        }
        
        /* Dark mode styles */
        .dark-mode .search-box {
            background-color: #2d3748;
            border-color: #4a5568;
            color: #f7fafc;
        }
        
        .dark-mode .pagination a, 
        .dark-mode .pagination span {
            background-color: #2d3748;
            border-color: #4a5568;
            color: #f7fafc;
        }
        
        .dark-mode .pagination a:hover {
            background-color: #4a5568;
        }
        
        .dark-mode .pagination .active {
            background-color: #11998E;
        }
    </style>
</head>
<body>
    <?php include 'sidebar_admin.php'; ?>
    <div class="app-container">
        <!-- Main Content -->
        <main class="main-content">
            <div class="content-header">
                <div class="page-title">
                    <h1>Gestion des Agences & Services</h1>
                    <p>Configuration des agences et de leurs services</p>
                </div>
                <div class="header-actions">
                    <!-- <button class="header-btn notification-btn">
                        <i class="fas fa-bell"></i>
                        <span class="notification-badge">3</span>
                    </button> -->
                    <!-- <button class="header-btn">
                        <i class="fas fa-question-circle"></i>
                    </button> -->
                    <button class="header-btn" id="themeToggle">
                        <i class="fas fa-moon"></i>
                    </button>
                </div>
            </div>

            <!-- Tabs -->
            <div class="tabs">
                <div class="tab active" data-tab="agences">Agences</div>
                <div class="tab" data-tab="services">Services</div>
                <div class="tab" data-tab="files">Files d'attente</div>
            </div>

            <!-- Agences Section -->
            <div id="agences-section" class="tab-content">
                <h2 style="margin-bottom: 1.5rem; color:rgb(15, 190, 176);">Liste des agences</h2>
                
                <div class="agency-cards">
                    <?php foreach ($agences as $agence): ?>
                    <div class="agency-card">
                        <div class="agency-header">
                            <?php
                            $agencyTypes = [
                                'BTP' => ['color' => 'linear-gradient(135deg, #FF7E5F, #FEB47B)', 'icon' => 'fa-hard-hat'],
                                'Commerce' => ['color' => 'linear-gradient(135deg, #6A11CB, #2575FC)', 'icon' => 'fa-shopping-cart'],
                                'Assurance' => ['color' => 'linear-gradient(135deg, #11998E, #38EF7D)', 'icon' => 'fa-shield-alt'],
                                'Stylisme' => ['color' => 'linear-gradient(135deg, #FF00CC, #333399)', 'icon' => 'fa-tshirt'],
                                'Agro-Business' => ['color' => 'linear-gradient(135deg, #FDC830, #F37335)', 'icon' => 'fa-tractor'],
                            ];

                            $agenceNom = $agence['nom'];
                            $type = $agencyTypes[$agenceNom] ?? ['color' => '#3b82f6', 'icon' => 'fa-building'];
                            ?>
                            <div class="agency-icon" style="background: <?php echo $type['color']; ?>;">
                                <i class="fas <?php echo $type['icon']; ?>"></i>
                            </div>

                            <div class="agency-info">
                                <div class="agency-name"><?php echo htmlspecialchars($agence['nom']); ?></div>
                                <div class="agency-location"><?php echo htmlspecialchars($agence['adresse']); ?></div>
                            </div>
                        </div>
                        
                        <div class="agency-details">
                            <div><i class="fas fa-envelope"></i> <?php echo htmlspecialchars($agence['email']); ?></div>
                            <div><i class="fas fa-phone"></i> <?php echo htmlspecialchars($agence['telephone']); ?></div>
                            <!-- <div><i class="fas fa-calendar-alt"></i> <?php echo htmlspecialchars($agence['jours_ouvrables']); ?></div> -->
                            <div><i class="fas fa-clock"></i> <?php echo htmlspecialchars($agence['horaires']); ?></div>
                        </div>
                        
                        <div class="agency-actions">
                            <button class="action-btn primary" onclick="openModal('edit_agence', <?php echo $agence['id']; ?>)">
                                <i class="fas fa-edit"></i> Modifier
                            </button>
                            <button class="action-btn danger" onclick="confirmDelete('agence', <?php echo $agence['id']; ?>)">
                                <i class="fas fa-trash"></i> Supprimer
                            </button>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                
                <div style="text-align: center; margin-top: 2rem;">
                    <button class="add-btn" onclick="openModal('add_agence')">
                        <i class="fas fa-plus"></i> Ajouter une agence
                    </button>
                </div>
            </div>

            <!-- Services Section -->
            <div id="services-section" class="tab-content" style="display: none;">
                <div class="services-table-container">
                    <div class="table-header">
                        <h3 class="table-title">Liste des services</h3>
                        <div>
                            <input type="text" class="search-box" id="services-search" placeholder="Rechercher un service...">
                            <select class="form-control" id="agency-filter" style="width: auto; display: inline-block; margin: 0 10px;">
                                <option value="">Toutes les agences</option>
                                <?php foreach ($agences as $agence): ?>
                                <option value="<?php echo $agence['id']; ?>"><?php echo htmlspecialchars($agence['nom']); ?></option>
                                <?php endforeach; ?>
                            </select>
                            <button class="add-btn" style="margin-left: 350px; margin-top: 10px;" onclick="openModal('add_service')">
                                <i class="fas fa-plus"></i> Ajouter
                            </button>
                        </div>
                    </div>
                    
                    <table>
                        <thead>
                            <tr>
                                <th>Service</th>
                                <th>Agence</th>
                                <th>Description</th>
                                <th>Durée</th>
                                <th>Max files</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($services as $service): ?>
                            <tr data-agence-id="<?php echo $service['agence_id']; ?>">
                                <td>
                                    <div class="service-name"><?php echo htmlspecialchars($service['nom']); ?></div>
                                </td>
                                <td>
                                    <div class="service-agency"><?php echo htmlspecialchars($service['agence_nom']); ?></div>
                                </td>
                                <td>
                                    <div class="service-desc"><?php echo htmlspecialchars(substr($service['description'], 0, 50)); ?><?php echo strlen($service['description']) > 50 ? '...' : ''; ?></div>
                                </td>
                                <td>
                                    <span class="service-duration"><?php echo $service['duree_service']; ?> min</span>
                                </td>
                                <td>
                                    <span class="service-max-files"><?php echo $service['max_files']; ?></span>
                                </td>
                                <td>
                                    <div class="table-actions">
                                        <button class="table-btn edit" onclick="openModal('edit_service', <?php echo $service['id']; ?>)">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <button class="table-btn delete" onclick="confirmDelete('service', <?php echo $service['id']; ?>)">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    
                    <!-- Pagination pour les services -->
                    <div class="pagination">
                        <?php if ($currentServicesPage > 1): ?>
                            <!-- <a href="?services_page=1" class="pagination-btn first" title="Première page">
                                <i class="fas fa-angle-double-left"></i>
                            </a> -->
                            <a href="?services_page=<?php echo $currentServicesPage - 1; ?>" class="pagination-btn prev" title="Page précédente">
                                <i class="fas fa-chevron-left"></i>
                            </a>
                        <?php else: ?>
                            <!-- <span class="pagination-btn disabled">
                                <i class="fas fa-angle-double-left"></i>
                            </span> -->
                            <span class="pagination-btn disabled">
                                <i class="fas fa-chevron-left"></i>
                            </span>
                        <?php endif; ?>

                        <?php 
                        $start = max(1, $currentServicesPage - 2);
                        $end = min($totalServicesPages, $currentServicesPage + 2);
                        
                        if ($start > 1): ?>
                            <span class="pagination-dots">...</span>
                        <?php endif;
                        
                        for ($i = $start; $i <= $end; $i++): ?>
                            <a href="?services_page=<?php echo $i; ?>" class="pagination-btn <?php echo $i == $currentServicesPage ? 'active' : ''; ?>">
                                <?php echo $i; ?>
                            </a>
                        <?php endfor;
                        
                        if ($end < $totalServicesPages): ?>
                            <span class="pagination-dots">...</span>
                        <?php endif; ?>

                        <?php if ($currentServicesPage < $totalServicesPages): ?>
                            <a href="?services_page=<?php echo $currentServicesPage + 1; ?>" class="pagination-btn next" title="Page suivante">
                                <i class="fas fa-chevron-right"></i>
                            </a>
                            <!-- <a href="?services_page=<?php echo $totalServicesPages; ?>" class="pagination-btn last" title="Dernière page">
                                <i class="fas fa-angle-double-right"></i>
                            </a> -->
                        <?php else: ?>
                            <span class="pagination-btn disabled">
                                <i class="fas fa-chevron-right"></i>
                            </span>
                            <!-- <span class="pagination-btn disabled">
                                <i class="fas fa-angle-double-right"></i>
                            </span> -->
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Files d'attente Section -->
            <div id="files-section" class="tab-content" style="display: none;">
                <div class="services-table-container">
                    <div class="table-header">
                        <h3 class="table-title">Liste des files d'attente</h3>
                        <div>
                            <input type="text" class="search-box" id="files-search" placeholder="Rechercher une file...">
                            <select class="form-control" id="service-filter" style="width: auto; display: inline-block; margin: 0 10px;">
                                <option value="">Tous les services</option>
                                <?php foreach ($services as $service): ?>
                                <option value="<?php echo $service['id']; ?>"><?php echo htmlspecialchars($service['nom']); ?></option>
                                <?php endforeach; ?>
                            </select>
                            <button class="add-btn" style="margin-left: 300px; margin-top: 10px;"onclick="openModal('add_file')">
                                <i class="fas fa-plus"></i> Ajouter
                            </button>
                        </div>
                    </div>
                    
                    <table>
                        <thead>
                            <tr>
                                <th>Nom</th>
                                <th>Service</th>
                                <th>Agent</th>
                                <th>Capacité</th>
                                <th>Statut</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($files as $file): ?>
                            <tr data-service-id="<?php echo $file['service_id']; ?>">
                                <td>
                                    <div class="file-name"><?php echo htmlspecialchars($file['nom']); ?></div>
                                </td>
                                <td>
                                    <div class="file-service"><?php echo htmlspecialchars($file['service_nom']); ?></div>
                                </td>
                                <td>
                                    <div class="file-agent"><?php echo htmlspecialchars($file['agent_nom']); ?></div>
                                </td>
                                <td>
                                    <span class="file-capacity"><?php echo $file['capacite_max']; ?></span>
                                </td>
                                <td>
                                    <span class="file-status status-<?php echo str_replace(' ', '-', strtolower($file['statut'])); ?>">
                                        <?php echo htmlspecialchars($file['statut']); ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="table-actions">
                                        <button class="table-btn edit" onclick="openModal('edit_file', <?php echo $file['id']; ?>)">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <button class="table-btn delete" onclick="confirmDelete('file', <?php echo $file['id']; ?>)">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    
                    <!-- Pagination pour les files d'attente -->
                    <div class="pagination">
                        <?php if ($currentFilesPage > 1): ?>
                            <!-- <a href="?files_page=1" class="pagination-btn first" title="Première page">
                                <i class="fas fa-angle-double-left"></i>
                            </a> -->
                            <a href="?files_page=<?php echo $currentFilesPage - 1; ?>" class="pagination-btn prev" title="Page précédente">
                                <i class="fas fa-chevron-left"></i>
                            </a>
                        <?php else: ?>
                            <!-- <span class="pagination-btn disabled">
                                <i class="fas fa-angle-double-left"></i>
                            </span> -->
                            <span class="pagination-btn disabled">
                                <i class="fas fa-chevron-left"></i>
                            </span>
                        <?php endif; ?>

                        <?php 
                        $start = max(1, $currentFilesPage - 2);
                        $end = min($totalFilesPages, $currentFilesPage + 2);
                        
                        if ($start > 1): ?>
                            <span class="pagination-dots">...</span>
                        <?php endif;
                        
                        for ($i = $start; $i <= $end; $i++): ?>
                            <a href="?files_page=<?php echo $i; ?>" class="pagination-btn <?php echo $i == $currentFilesPage ? 'active' : ''; ?>">
                                <?php echo $i; ?>
                            </a>
                        <?php endfor;
                        
                        if ($end < $totalFilesPages): ?>
                            <span class="pagination-dots">...</span>
                        <?php endif; ?>

                        <?php if ($currentFilesPage < $totalFilesPages): ?>
                            <a href="?files_page=<?php echo $currentFilesPage + 1; ?>" class="pagination-btn next" title="Page suivante">
                                <i class="fas fa-chevron-right"></i>
                            </a>
                            <!-- <a href="?files_page=<?php echo $totalFilesPages; ?>" class="pagination-btn last" title="Dernière page">
                                <i class="fas fa-angle-double-right"></i>
                            </a> -->
                        <?php else: ?>
                            <span class="pagination-btn disabled">
                                <i class="fas fa-chevron-right"></i>
                            </span>
                            <!-- <span class="pagination-btn disabled">
                                <i class="fas fa-angle-double-right"></i>
                            </span> -->
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <!-- Modal -->
    <div id="modal" class="modal">
        <div class="modal-content">
            <span class="close-modal" onclick="closeModal()">&times;</span>
            <h3 class="modal-title" id="modal-title"></h3>
            <div id="modal-content">
                <!-- Content will be loaded dynamically -->
            </div>
            <div class="form-actions">
                <button class="form-btn cancel" onclick="closeModal()">Annuler</button>
                <button class="form-btn save" id="modal-submit">Enregistrer</button>
            </div>
        </div>
    </div>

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

        // Vérifier la préférence de thème au chargement
        if (localStorage.getItem('darkMode') === 'enabled') {
            document.body.classList.add('dark-mode');
            themeToggle.innerHTML = '<i class="fas fa-sun"></i>';
        }

        // Gestion des tabs
        const tabs = document.querySelectorAll('.tab');
        const tabContents = document.querySelectorAll('.tab-content');
        
        tabs.forEach(tab => {
            tab.addEventListener('click', function() {
                tabs.forEach(t => t.classList.remove('active'));
                this.classList.add('active');
                
                tabContents.forEach(content => content.style.display = 'none');
                document.getElementById(`${this.dataset.tab}-section`).style.display = 'block';
            });
        });

        // Fonction pour afficher une notification avec SweetAlert
        function showNotification(message, type = 'success') {
            const Toast = Swal.mixin({
                toast: true,
                position: 'top-end',
                showConfirmButton: false,
                timer: 3000,
                timerProgressBar: true,
                didOpen: (toast) => {
                    toast.addEventListener('mouseenter', Swal.stopTimer)
                    toast.addEventListener('mouseleave', Swal.resumeTimer)
                }
            });
            
            Toast.fire({
                icon: type,
                title: message
            });
        }

        // Fonction pour confirmer une suppression
        function confirmDelete(type, id) {
            const messages = {
                'agence': 'Êtes-vous sûr de vouloir supprimer cette agence ? Tous les services associés seront également supprimés.',
                'service': 'Êtes-vous sûr de vouloir supprimer ce service ? Toutes les files d\'attente associées seront également supprimées.',
                'file': 'Êtes-vous sûr de vouloir supprimer cette file d\'attente ?'
            };
            
            Swal.fire({
                title: 'Êtes-vous sûr ?',
                text: messages[type],
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#11998E',
                cancelButtonColor: '#d33',
                confirmButtonText: 'Oui, supprimer !',
                cancelButtonText: 'Annuler'
            }).then((result) => {
                if (result.isConfirmed) {
                    deleteItem(type, id);
                }
            });
        }

        // Fonction pour supprimer un élément
        function deleteItem(type, id) {
            let url = '';
            switch(type) {
                case 'agence': url = 'admin/delete_agence.php'; break;
                case 'service': url = 'admin/delete_service.php'; break;
                case 'file': url = 'admin/delete_file.php'; break;
            }
            
            $.post(url, { id: id }, function(response) {
                if (response.success) {
                    Swal.fire({
                        title: 'Supprimé !',
                        text: response.message || 'Suppression effectuée avec succès',
                        icon: 'success',
                        confirmButtonColor: '#11998E',
                        timer: 2000,
                        timerProgressBar: true
                    }).then(() => {
                        location.reload();
                    });
                } else {
                    Swal.fire({
                        title: 'Erreur !',
                        text: response.message || 'Erreur lors de la suppression',
                        icon: 'error',
                        confirmButtonColor: '#d33'
                    });
                }
            }, 'json').fail(function() {
                Swal.fire({
                    title: 'Erreur !',
                    text: 'Une erreur est survenue lors de la suppression',
                    icon: 'error',
                    confirmButtonColor: '#d33'
                });
            });
        }

        // Fonctions pour la gestion des modals
        function openModal(type, id = null) {
            let title = '';
            let url = '';
            
            switch(type) {
                case 'add_agence':
                    title = 'Ajouter une agence';
                    url = 'modals/add_agence.php';
                    break;
                case 'edit_agence':
                    title = 'Modifier une agence';
                    url = 'modals/edit_agence.php?id=' + id;
                    break;
                case 'add_service':
                    title = 'Ajouter un service';
                    url = 'modals/add_service.php';
                    break;
                case 'edit_service':
                    title = 'Modifier un service';
                    url = 'modals/edit_service.php?id=' + id;
                    break;
                case 'add_file':
                    title = 'Créer une file d\'attente';
                    url = 'modals/add_file.php';
                    break;
                case 'edit_file':
                    title = 'Modifier une file d\'attente';
                    url = 'modals/edit_file.php?id=' + id;
                    break;
            }
            
            $('#modal-title').text(title);
            
            $.get(url, function(data) {
                $('#modal-content').html(data);
                $('#modal-submit').off('click').on('click', function() {
                    submitForm(type, id);
                });
                $('#modal').css('display', 'block');
            }).fail(function() {
                showNotification('Erreur lors du chargement du formulaire', 'error');
            });
        }
        
        function closeModal(modalId = 'modal') {
            $('#' + modalId).css('display', 'none');
        }
        
        function submitForm(type, id = null) {
            const formData = new FormData($('#modal-form')[0]);
            let url = '';
            
            switch(type) {
                case 'add_agence':
                case 'edit_agence':
                    url = 'admin/save_agence.php';
                    break;
                case 'add_service':
                case 'edit_service':
                    url = 'admin/save_service.php';
                    break;
                case 'add_file':
                case 'edit_file':
                    url = 'admin/save_file.php';
                    break;
            }
            
            if (id) formData.append('id', id);
            
            $.ajax({
                url: url,
                type: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                success: function(response) {
                    if (response.success) {
                        showNotification(response.message || 'Opération réussie');
                        setTimeout(() => location.reload(), 1500);
                    } else {
                        showNotification(response.message || 'Erreur lors de l\'enregistrement', 'error');
                    }
                },
                error: function() {
                    showNotification('Une erreur est survenue lors de l\'enregistrement', 'error');
                }
            });
        }

        // Filtrage des services
        $('#agency-filter').on('change', function() {
            const agenceId = $(this).val();
            $('#services-section tbody tr').each(function() {
                const rowAgenceId = $(this).data('agence-id');
                $(this).toggle(!agenceId || rowAgenceId == agenceId);
            });
        });

        // Filtrage des files d'attente
        $('#service-filter').on('change', function() {
            const serviceId = $(this).val();
            $('#files-section tbody tr').each(function() {
                const rowServiceId = $(this).data('service-id');
                $(this).toggle(!serviceId || rowServiceId == serviceId);
            });
        });

        // Recherche dans les services
        $('#services-search').on('input', function() {
            const searchTerm = $(this).val().toLowerCase();
            $('#services-section tbody tr').each(function() {
                const serviceName = $(this).find('.service-name').text().toLowerCase();
                const serviceDesc = $(this).find('.service-desc').text().toLowerCase();
                $(this).toggle(serviceName.includes(searchTerm) || serviceDesc.includes(searchTerm));
            });
        });

        // Recherche dans les files d'attente
        $('#files-search').on('input', function() {
            const searchTerm = $(this).val().toLowerCase();
            $('#files-section tbody tr').each(function() {
                const fileName = $(this).find('.file-name').text().toLowerCase();
                const fileService = $(this).find('.file-service').text().toLowerCase();
                const fileAgent = $(this).find('.file-agent').text().toLowerCase();
                $(this).toggle(
                    fileName.includes(searchTerm) || 
                    fileService.includes(searchTerm) || 
                    fileAgent.includes(searchTerm)
                );
            });
        });

        // Fermer les modals en cliquant à l'extérieur
        $(document).mouseup(function(e) {
            if ($('#modal').is(':visible') && !$('#modal').is(e.target) && $('#modal').has(e.target).length === 0) {
                closeModal();
            }
        });
    </script>
</body>
</html>