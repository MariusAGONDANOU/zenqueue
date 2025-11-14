<?php
session_start();
require_once '../database.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ../connexion.php');
    exit();
}

$stmt = $pdo->prepare("SELECT * FROM utilisateurs WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$client = $stmt->fetch();

if ($client['role'] !== 'client') {
    header('Location: ../index.php');
    exit();
}

$agences = $pdo->query("SELECT * FROM agences WHERE est_supprime = 0 ORDER BY nom ASC")->fetchAll();


?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>VODAHO - Accueil</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="style.css">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body>
    <button class="mobile-menu-btn" id="mobileMenuBtn">
        <i class="fas fa-bars"></i>
    </button>
    <?php include 'sidebar.php'; ?>
    <div class="app-container">
        <!-- Contenu principal -->
        <main class="main-content">
            <div class="content-container">
                <div class="content-header">
                    <div class="page-title">
                        <h1>Tableau de bord</h1>
                        <p>Gérez vos réservations en temps réel</p>
                    </div>
                    <div class="header-actions">
                        <button class="theme-toggle" id="themeToggle">
                            <i class="fas fa-moon"></i>
                        </button>
                    </div>
                </div>

                <!-- Carte de bienvenue -->
                <section class="welcome-card">
                    <div class="welcome-text">
                        <h2>Bienvenue <?php echo htmlspecialchars($client['nom']); ?></h2>
                        <p>Réservez votre créneau en ligne et évitez les files d'attente</p>
                    </div>
                    <div class="welcome-icon">
                        <i class="fas fa-clock"></i>
                    </div>
                </section>

                <!-- Sélection de branche -->
                <section class="branch-selection">
                    <div class="section-title">
                        <h2>Nos agences</h2>
                    </div>
                    <div class="branch-grid">
                        <?php foreach ($agences as $agence): 
                            $icon = 'fa-building';
                            $color_class = 'commerce';
                            
                            $agence_name = strtolower($agence['nom']);
                            
                            if (strpos($agence_name, 'btp') !== false || strpos($agence_name, 'construction') !== false) {
                                $icon = 'fa-hammer';
                                $color_class = 'btp';
                            } elseif (strpos($agence_name, 'commerce') !== false || strpos($agence_name, 'boutique') !== false) {
                                $icon = 'fa-shopping-cart';
                                $color_class = 'commerce';
                            } elseif (strpos($agence_name, 'assurance') !== false) {
                                $icon = 'fa-shield-alt';
                                $color_class = 'assurance';
                            } elseif (strpos($agence_name, 'stylisme') !== false || strpos($agence_name, 'mode') !== false) {
                                $icon = 'fa-tshirt';
                                $color_class = 'stylisme';
                            } elseif (strpos($agence_name, 'agro') !== false || strpos($agence_name, 'agricole') !== false) {
                                $icon = 'fa-tractor';
                                $color_class = 'agro';
                            }
                        ?>
                        <div class="branch-card" data-agency-type="<?php echo $color_class; ?>" >
                            <div class="branch-icon">
                                <i class="fas <?php echo $icon; ?>"></i>
                            </div>
                            <h3><?php echo htmlspecialchars($agence['nom']); ?></h3>
                            <div class="branch-services">
                                <div class="branch-service"><i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($agence['adresse']); ?></div>
                                <div class="branch-service"><i class="fas fa-clock"></i> <?php echo htmlspecialchars($agence['horaires']); ?></div>
                                <button onclick="openAgencyModal(<?php echo $agence['id']; ?>)"><i class="fas fa-info-circle mr-1"></i>Informations complètes</button>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </section>
            </div>

            <!-- Vos réservations -->
            <div class="content-container">
                <section class="reservations-container">
                    <div class="section-title">
                        <h2>Vos réservations</h2>
                    </div>
                    <div class="reservations-grid" id="reservationsList">
                        <!-- Les réservations seront chargées dynamiquement ici -->
                    </div>
                </section>
            </div>
        </main>
    </div>

    <!-- Modal Agence -->
    <div id="agency-modal" class="modal-overlay">
        <div class="reservation-modal">
            <div class="modal-header" style="background: var(--commerce-color)">
                <h3 id="agency-modal-title">Détails de l'agence</h3>
                <button class="close-modal" onclick="closeModal('agency-modal')">&times;</button>
            </div>
            <div class="modal-body" id="agency-modal-content">
                <!-- Le contenu sera chargé dynamiquement -->
            </div>
        </div>
    </div>

    <!-- Modal Services -->
    <div id="services-modal" class="modal-overlay">
        <div class="reservation-modal">
            <div class="modal-header" style="background: var(--commerce-color)">
                <h3 id="services-modal-title">Services disponibles</h3>
                <button class="close-modal" onclick="closeModal('services-modal')">&times;</button>
            </div>
            <div class="modal-body" id="services-modal-content">
                <!-- Le contenu sera chargé dynamiquement -->
            </div>
        </div>
    </div>

    <!-- Modal Service Details -->
    <div id="service-modal" class="modal-overlay">
        <div class="reservation-modal">
            <div class="modal-header" style="background: var(--commerce-color)">
                <h3 id="service-modal-title">Détails du service</h3>
                <button class="close-modal" onclick="closeModal('service-modal')">&times;</button>
            </div>
            <div class="modal-body" id="service-modal-content">
                <!-- Le contenu sera chargé dynamiquement -->
            </div>
        </div>
    </div>

    <!-- Modal Files d'attente -->
    <div id="queues-modal" class="modal-overlay">
        <div class="reservation-modal">
            <div class="modal-header" style="background: var(--commerce-color)">
                <h3 id="queues-modal-title">Files d'attente disponibles</h3>
                <button class="close-modal" onclick="closeModal('queues-modal')">&times;</button>
            </div>
            <div class="modal-body" id="queues-modal-content">
                <!-- Le contenu sera chargé dynamiquement -->
            </div>
        </div>
    </div>

    <!-- Modal Détails File d'attente -->
    <div id="queue-details-modal" class="modal-overlay">
        <div class="reservation-modal">
            <div class="modal-header" style="background: var(--commerce-color)">
                <h3 id="queue-details-modal-title">Détails de la file d'attente</h3>
                <button class="close-modal" onclick="closeModal('queue-details-modal')">&times;</button>
            </div>
            <div class="modal-body" id="queue-details-modal-content">
                <!-- Le contenu sera chargé dynamiquement -->
            </div>
        </div>
    </div>

    <!-- Modal Réservation Future (NOUVEAU) -->
    <div id="future-reservation-modal" class="modal-overlay">
        <div class="reservation-modal">
            <div class="modal-header" style="background: var(--commerce-color)">
                <h3>Réservation à date souhaitée</h3>
                <button class="close-modal" onclick="closeModal('future-reservation-modal')">&times;</button>
            </div>
            <div class="modal-body" id="future-reservation-modal-content">
                <!-- Le contenu sera chargé dynamiquement -->
            </div>
        </div>
    </div>

    <!-- Modal Noter le service -->
    <div id="rate-service-modal" class="modal-overlay">
        <div class="reservation-modal">
            <div class="modal-header" style="background: var(--commerce-color)">
                <h3>Noter le service</h3>
                <button class="close-modal" onclick="closeModal('rate-service-modal')">&times;</button>
            </div>
            <div class="modal-body" id="rate-service-modal-content">
                <!-- Le contenu sera chargé dynamiquement -->
            </div>
        </div>
    </div>

    <script>
        // Fonction pour charger les réservations du client
        function loadClientReservations() {
            $.get('client/get_reservations.php', function(data) {
                $('#reservationsList').html(data);
                
                // Ajout de la classe pour les temps critiques
                $('.temps-attente').each(function() {
                    const minutes = parseInt($(this).text());
                    if (minutes <= 5) {
                        $(this).addClass('critical-time');
                    }
                });
            });
        }

        // Fonction pour ouvrir le modal d'une agence
        function openAgencyModal(agencyId) {
            $('#agency-modal-title').text('Détails de l\'agence');
            
            $.get('client/get_agency.php', { id: agencyId }, function(data) {
                $('#agency-modal-content').html(data);
                $('#agency-modal').css('display', 'flex');
            });
        }

        // Fonction pour ouvrir le modal des services d'une agence
        function openServicesModal(agencyId, agencyName) {
            $('#services-modal-title').text('Services disponibles - ' + agencyName);
            
            $.get('client/get_services.php', { agency_id: agencyId }, function(data) {
                $('#services-modal-content').html(data);
                $('#services-modal').css('display', 'flex');
            });
        }

        // Fonction pour ouvrir le modal d'un service
        function openServiceModal(serviceId) {
            $('#service-modal-title').text('Détails du service');
            
            $.get('client/get_service.php', { id: serviceId }, function(data) {
                $('#service-modal-content').html(data);
                $('#service-modal').css('display', 'flex');
            });
        }

        // Fonction pour ouvrir le modal des files d'attente
        function openQueuesModal(serviceId) {
            $('#queues-modal-title').text('Files d\'attente disponibles');
            
            $.get('client/get_queues.php', { service_id: serviceId }, function(data) {
                $('#queues-modal-content').html(data);
                $('#queues-modal').css('display', 'flex');
            });
        }

        // Fonction pour ouvrir le modal des détails d'une file d'attente
        function openQueueDetailsModal(queueId) {
            $('#queue-details-modal-title').text('Détails de la file d\'attente');
            
            $.get('client/get_queue_details.php', { id: queueId }, function(data) {
                $('#queue-details-modal-content').html(data);
                $('#queue-details-modal').css('display', 'flex');
                $('#queues-modal').hide();
            });
        }

        // NOUVELLE FONCTION - Ouverture modal réservation future
        function openFutureReservationModal(queueId) {
            $.get('client/future_reservation_modal.php', { queue_id: queueId }, function(data) {
                $('#future-reservation-modal-content').html(data);
                $('#future-reservation-modal').css('display', 'flex');
            });
        }

         // Fonction pour soumettre une réservation future
function submitFutureReservation() {
    const form = $('#future-reservation-form');
    const queueId = $('#queue-id').val();
    const reservationDate = $('#reservation-date').val();
    
    if (!reservationDate) {
        Swal.fire({
            title: 'Champ manquant',
            text: 'Veuillez sélectionner une date',
            icon: 'warning',
            confirmButtonText: 'OK'
        });
        return;
    }
    
    Swal.fire({
        title: 'Confirmation',
        text: 'Êtes-vous sûr de vouloir effectuer cette réservation ?',
        icon: 'question',
        showCancelButton: true,
        confirmButtonText: 'Oui, effectuer',
        cancelButtonText: 'Annuler'
    }).then((result) => {
        if (result.isConfirmed) {
            $.post('client/make_reservation.php', { 
                queue_id: queueId,
                reservation_date: reservationDate
            }, function(response) {
                if (response.success) {
                    Swal.fire({
                        title: 'Succès',
                        text: 'Réservation effectuée avec succès',
                        icon: 'success',
                        timer: 3000,
                        timerProgressBar: true
                    });
                    loadClientReservations();
                    closeModal('future-reservation-modal');
                    sendTicketEmail(response.ticket_id);
                } else {
                    Swal.fire({
                        title: 'Erreur',
                        text: response.message,
                        icon: 'error'
                    });
                }
            }, 'json');
        }
    });
}


        // Fonction pour faire une réservation
function makeReservation(queueId, isFuture = false, reservationDate = null) {
    Swal.fire({
        title: 'Confirmation',
        text: 'Êtes-vous sûr de vouloir effectuer cette réservation ?',
        icon: 'question',
        showCancelButton: true,
        confirmButtonText: 'Oui, effectuer',
        cancelButtonText: 'Annuler'
    }).then((result) => {
        if (result.isConfirmed) {
            const postData = { queue_id: queueId };
            if (isFuture && reservationDate) {
                postData.reservation_date = reservationDate;
            }
            
            $.post('client/make_reservation.php', postData, function(response) {
                if (response.success) {
                    Swal.fire({
                        title: 'Succès',
                        text: 'Réservation effectuée avec succès',
                        icon: 'success',
                        timer: 3000,
                        timerProgressBar: true
                    });
                    loadClientReservations();
                    closeModal(isFuture ? 'future-reservation-modal' : 'queue-details-modal');
                    sendTicketEmail(response.ticket_id);
                } else {
                    Swal.fire({
                        title: 'Erreur',
                        text: response.message,
                        icon: 'error'
                    });
                }
            }, 'json');
        }
    });
}

        // Fonction pour fermer un modal
        function closeModal(modalId) {
            $('#' + modalId).hide();
        }

        // Fonction pour envoyer le ticket par email
        function sendTicketEmail(ticketId) {
            $.post('client/send_ticket_email.php', { ticket_id: ticketId });
        }

        // Fonction pour télécharger le ticket
        function downloadTicket(reservationId) {
            window.location.href = 'client/download_ticket.php?id=' + reservationId;
        }

       // Fonction pour annuler une réservation
function cancelReservation(reservationId) {
    Swal.fire({
        title: 'Confirmation',
        text: 'Voulez-vous vraiment annuler cette réservation ?',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'Oui, annuler',
        cancelButtonText: 'Non',
        confirmButtonColor: '#d33'
    }).then((result) => {
        if (result.isConfirmed) {
            $.post('client/cancel_reservation.php', { reservation_id: reservationId }, function(response) {
                if (response.success) {
                    Swal.fire({
                        title: 'Succès',
                        text: 'Réservation annulée avec succès',
                        icon: 'success',
                        timer: 3000,
                        timerProgressBar: true
                    });
                    loadClientReservations();
                } else {
                    Swal.fire({
                        title: 'Erreur',
                        text: response.message,
                        icon: 'error'
                    });
                }
            }, 'json');
        }
    });
}

        // Fonction pour vérifier les temps d'attente
        function checkWaitingTime() {
            $.get('client/check_timeup.php', function(response) {
                if (response.updated) {
                    loadClientReservations();
                }
            });
        }

        // Fonction pour ouvrir le modal de notation
function openRateModal(reservationId) {
    $.post('client/check_rating.php', { reservation_id: reservationId }, function(response) {
        if (response.success && !response.already_rated) {
            $.get('client/modal_rate_service.php', function(data) {
                $('#rate-service-modal-content').html(data);
                $('#reservation-id').val(reservationId);
                $('#rate-service-modal').css('display', 'flex');
            });
        } else if (response.already_rated) {
            Swal.fire({
                title: 'Déjà noté',
                text: 'Vous avez déjà noté ce service.',
                icon: 'info',
                confirmButtonText: 'OK'
            });
        }
    }, 'json');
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

        // Fermer les modals en cliquant à l'extérieur
        $(document).mouseup(function(e) {
            const modals = [
                'agency-modal', 'services-modal', 'service-modal', 
                'queues-modal', 'queue-details-modal', 'rate-service-modal',
                'future-reservation-modal' // Ajout du nouveau modal
            ];
            
            modals.forEach(function(modalId) {
                const modal = $('#' + modalId);
                if (!modal.is(e.target) && modal.has(e.target).length === 0) {
                    closeModal(modalId);
                }
            });
        });

        // Chargement initial et intervalles
        $(document).ready(function() {
            loadClientReservations();
            
            // Vérifier les temps d'attente toutes les 30 secondes
            setInterval(checkWaitingTime, 30000);
            
            // Actualiser les réservations toutes les minutes
            setInterval(loadClientReservations, 60000);
        });
        // Dans votre script existant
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