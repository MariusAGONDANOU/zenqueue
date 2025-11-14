<?php
session_start();
require_once '../database.php';

// Vérification de l'authentification et du rôle
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header('Location: ../connexion.php');
    exit();
}

// Pagination
$usersPerPage = 7;
$currentPage = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($currentPage - 1) * $usersPerPage;

// Récupération du nombre total d'utilisateurs
$totalUsers = $pdo->query("SELECT COUNT(*) FROM utilisateurs WHERE est_supprime = 0")->fetchColumn();
$totalPages = ceil($totalUsers / $usersPerPage);

// Récupération des utilisateurs avec pagination
$users = $pdo->query("SELECT * FROM utilisateurs WHERE est_supprime = 0 ORDER BY date_creation DESC LIMIT $usersPerPage OFFSET $offset")->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>VODAHO - Gestion des Utilisateurs</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css">
    <link rel="stylesheet" href="style.css">
    <!-- SweetAlert CSS -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <!-- SweetAlert JS -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body>
   <?php include 'sidebar_admin.php'; ?>
    <div class="app-container">
        <!-- Main Content -->
        <main class="main-content">
            <div class="content-header">
                <div class="page-title">
                    <h1>Gestion des Utilisateurs</h1>
                    <p>Liste et administration des utilisateurs du système</p>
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

            <!-- Search and Filter Bar -->
            <div class="search-filter-bar">
                <input type="text" class="search-box" placeholder="Rechercher un utilisateur..." id="search-user">
                
                <div class="filter-group">
                    <select class="filter-select" id="role-filter">
                        <option value="">Tous les rôles</option>
                        <option value="admin">Administrateur</option>
                        <option value="agent">Agent</option>
                        <option value="client">Client</option>
                    </select>
                </div>
                
                <button class="add-agent-btn" onclick="openModal('add_user')">
                    <i class="fas fa-plus"></i> Ajouter un utilisateur
                </button>
            </div>

            <!-- Users Table -->
            <div class="agents-table-container">
                <table id="users-table">
                    <thead>
                        <tr>
                            <th>Nom</th>
                            <th>Email</th>
                            <th>Téléphone</th>
                            <th>Rôle</th>
                            <th>Date création</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($users as $user): ?>
                        <tr data-role="<?php echo htmlspecialchars($user['role']); ?>">
                            <td><?php echo htmlspecialchars($user['nom']); ?></td>
                            <td><?php echo htmlspecialchars($user['email']); ?></td>
                            <td><?php echo htmlspecialchars($user['telephone']); ?></td>
                            <td>
                                <span class="badge <?php 
                                    echo $user['role'] === 'admin' ? 'badge-purple' : 
                                         ($user['role'] === 'agent' ? 'badge-blue' : 'badge-green'); 
                                ?>" data-role="<?php echo htmlspecialchars($user['role']); ?>">
                                    <?php echo htmlspecialchars($user['role']); ?>
                                </span>
                            </td>
                            <td><?php echo date('d/m/Y H:i', strtotime($user['date_creation'])); ?></td>
                            <td>
                                <div class="table-actions">
                                    <button class="action-btn edit" title="Modifier" onclick="openModal('edit_user', <?php echo $user['id']; ?>)">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <button class="action-btn delete" title="Supprimer" onclick="confirmDelete(<?php echo $user['id']; ?>)">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <div class="pagination">
                <?php if ($currentPage > 1): ?>
                    <!-- <a href="?page=1" class="pagination-btn first" title="Première page">
                        <i class="fas fa-angle-double-left"></i>
                    </a> -->
                    <a href="?page=<?php echo $currentPage - 1; ?>" class="pagination-btn prev" title="Page précédente">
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
                // Afficher jusqu'à 5 pages autour de la page courante
                $start = max(1, $currentPage - 2);
                $end = min($totalPages, $currentPage + 2);
                
                // Afficher "..." si nécessaire avant
                if ($start > 1): ?>
                    <span class="pagination-dots">...</span>
                <?php endif;
                
                for ($i = $start; $i <= $end; $i++): ?>
                    <a href="?page=<?php echo $i; ?>" class="pagination-btn <?php echo $i == $currentPage ? 'active' : ''; ?>">
                        <?php echo $i; ?>
                    </a>
                <?php endfor;
                
                // Afficher "..." si nécessaire après
                if ($end < $totalPages): ?>
                    <span class="pagination-dots">...</span>
                <?php endif; ?>

                <?php if ($currentPage < $totalPages): ?>
                    <a href="?page=<?php echo $currentPage + 1; ?>" class="pagination-btn next" title="Page suivante">
                        <i class="fas fa-chevron-right"></i>
                    </a>
                    <!-- <a href="?page=<?php echo $totalPages; ?>" class="pagination-btn last" title="Dernière page">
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
        </main>
    </div>

    <!-- User Modal -->
    <div id="user-modal" class="modal">
        <div class="modal-content">
            <span class="close-modal" onclick="closeModal('user-modal')">&times;</span>
            <h3 class="modal-title" id="modal-title"></h3>
            <div id="modal-content">
                <!-- Content will be loaded dynamically -->
            </div>
            <div class="form-actions">
                <button class="form-btn cancel" onclick="closeModal('user-modal')">Annuler</button>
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

        // Afficher une notification avec SweetAlert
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

        // Fonctions pour la gestion des utilisateurs
        function openModal(type, id = null) {
            let title = '';
            let url = '';
            
            switch(type) {
                case 'add_user':
                    title = 'Ajouter un utilisateur';
                    url = 'modals/add_user.php';
                    break;
                case 'edit_user':
                    title = 'Modifier un utilisateur';
                    url = 'modals/edit_user.php?id=' + id;
                    break;
            }
            
            $('#modal-title').text(title);
            
            // Charger le contenu de la modal
            $.get(url, function(data) {
                $('#modal-content').html(data);
                
                // Configurer le bouton d'enregistrement
                $('#modal-submit').off('click').on('click', function() {
                    submitForm(type, id);
                });
                
                // Afficher la modal
                $('#user-modal').css('display', 'block');
            }).fail(function() {
                showNotification('Erreur lors du chargement du formulaire', 'error');
            });
        }
        
        function closeModal(modalId) {
            $('#' + modalId).css('display', 'none');
        }
        
        function submitForm(type, id = null) {
            const formData = new FormData($('#modal-form')[0]);
            let url = 'admin/save_user.php';
            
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
        
        // Confirmation avant suppression avec SweetAlert
        function confirmDelete(id) {
            Swal.fire({
                title: 'Êtes-vous sûr ?',
                text: "Cette action est irréversible !",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#11998E',
                cancelButtonColor: '#d33',
                confirmButtonText: 'Oui, supprimer !',
                cancelButtonText: 'Annuler',
                backdrop: `
                    rgba(0,0,0,0.7)
                    url("https://i.gifer.com/origin/b4/b4d657e7ef262b88eb5f7ac021edda87.gif")
                    center top
                    no-repeat
                `
            }).then((result) => {
                if (result.isConfirmed) {
                    deleteUser(id);
                }
            });
        }

        function deleteUser(id) {
            $.post('admin/delete_user.php', { id: id }, function(response) {
                if (response.success) {
                    Swal.fire({
                        title: 'Supprimé !',
                        text: response.message || 'Utilisateur supprimé avec succès',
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

        // Filtrage des utilisateurs
        $('#search-user, #role-filter').on('input change', function() {
            const searchTerm = $('#search-user').val().toLowerCase();
            const roleFilter = $('#role-filter').val();
            
            $('tbody tr').each(function() {
                const name = $(this).find('td:first').text().toLowerCase();
                const email = $(this).find('td:nth-child(2)').text().toLowerCase();
                const role = $(this).find('td:nth-child(4) span').attr('data-role');
                
                const matchesSearch = searchTerm === '' || 
                                     name.includes(searchTerm) || 
                                     email.includes(searchTerm);
                
                const matchesRole = roleFilter === '' || 
                                  role === roleFilter;
                
                $(this).toggle(matchesSearch && matchesRole);
            });
        });

        // Fermer la modal en cliquant à l'extérieur
        $(document).mouseup(function(e) {
            $('.modal').each(function() {
                if (!$(this).is(e.target) && $(this).has(e.target).length === 0) {
                    $(this).css('display', 'none');
                }
            });
        });
    </script>
</body>
</html>