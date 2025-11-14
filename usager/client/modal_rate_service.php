<div class="rating-container">
    <h3 class="rating-title">Noter le service</h3>
    
    <form id="rate-service-form">
        <input type="hidden" id="reservation-id" name="reservation_id" value="">

        <div class="form-group">
            <label class="form-label">Note (1-5 étoiles)</label>
            <div class="star-wrapper">
                <?php for ($i = 1; $i <= 5; $i++): ?>
                    <svg class="star-icon" data-rating="<?php echo $i; ?>" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor">
                        <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z" />
                    </svg>
                <?php endfor; ?>
                <input type="hidden" id="note" name="note" value="0">
            </div>
        </div>

        <div class="form-group">
            <label for="commentaire" class="form-label">Commentaire</label>
            <textarea id="commentaire" name="commentaire" rows="4" class="form-textarea"></textarea>
        </div>

        <div class="form-actions">
            <button type="button" onclick="closeModal('rate-service-modal')" class="btn cancel-btn">
                Annuler
            </button>
            <button type="submit" class="btn submit-btn">
                Envoyer
            </button>
        </div>
    </form>
</div>

<!-- JS -->
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script>
$(document).ready(function() {
    let selectedRating = 0;
    const form = $('#rate-service-form');

    // Survol des étoiles
    $('.star-icon').hover(
        function() {
            const rating = $(this).data('rating');
            highlightStars(rating);
        }, 
        function() {
            if (selectedRating === 0) {
                $('.star-icon').removeClass('hovered');
            } else {
                highlightStars(selectedRating);
            }
        }
    );

    // Clic sur une étoile
    $('.star-icon').click(function() {
        selectedRating = $(this).data('rating');
        $('#note').val(selectedRating);
        highlightStars(selectedRating);
    });

    // Fonction pour mettre en évidence les étoiles
    function highlightStars(rating) {
        $('.star-icon').each(function() {
            const current = $(this).data('rating');
            $(this).toggleClass('hovered active', current <= rating);
        });
    }

    // Soumission du formulaire
    form.submit(function(e) {
        e.preventDefault();
        const note = $('#note').val();

        if (note == 0) {
            Swal.fire({
                title: 'Note requise',
                text: 'Veuillez sélectionner une note avant de soumettre',
                icon: 'warning',
                confirmButtonText: 'OK',
                confirmButtonColor: '#2563eb'
            });
            return;
        }

        Swal.fire({
            title: 'Confirmer votre évaluation',
            html: `Vous avez donné une note de <strong>${note}/5</strong>.<br>Êtes-vous sûr de vouloir soumettre cette évaluation ?`,
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'Oui, soumettre',
            cancelButtonText: 'Modifier',
            confirmButtonColor: '#2563eb',
            cancelButtonColor: '#64748b',
            reverseButtons: true
        }).then((result) => {
            if (result.isConfirmed) {
                const formData = form.serialize();
                
                Swal.fire({
                    title: 'Envoi en cours...',
                    html: 'Merci de patienter pendant que nous enregistrons votre évaluation.',
                    allowOutsideClick: false,
                    didOpen: () => {
                        Swal.showLoading();
                    }
                });

                $.post('client/rate_service.php', formData)
                    .done(function(response) {
                        if (response.success) {
                            Swal.fire({
                                title: 'Merci !',
                                text: 'Votre évaluation a été enregistrée avec succès.',
                                icon: 'success',
                                timer: 3000,
                                timerProgressBar: true,
                                showConfirmButton: false
                            }).then(() => {
                                closeModal('rate-service-modal');
                                if (typeof loadClientReservations === 'function') {
                                    loadClientReservations();
                                }
                            });
                        } else {
                            Swal.fire({
                                title: 'Erreur',
                                text: response.message || 'Une erreur est survenue lors de l\'enregistrement.',
                                icon: 'error',
                                confirmButtonText: 'OK'
                            });
                        }
                    })
                    .fail(function() {
                        Swal.fire({
                            title: 'Erreur',
                            text: 'Une erreur réseau est survenue. Veuillez réessayer.',
                            icon: 'error',
                            confirmButtonText: 'OK'
                        });
                    });
            }
        });
    });
});
</script>
<style>
    .rating-container {
    padding: 24px;
    background-color: #fff;
    max-width: 600px;
    margin: auto;
    border-radius: 8px;
    box-shadow: 0 2px 6px rgba(0, 0, 0, 0.1);
}

.rating-title {
    font-size: 20px;
    font-weight: bold;
    color: #333;
    margin-bottom: 16px;
}

.form-group {
    margin-bottom: 20px;
}

.form-label {
    display: block;
    color: #555;
    margin-bottom: 8px;
    font-weight: 500;
}

.star-wrapper {
    display: flex;
    align-items: center;
    gap: 8px;
}

.star-icon {
    width: 32px;
    height: 32px;
    cursor: pointer;
    color: #ccc;
    transition: color 0.2s ease-in-out;
}

.star-icon.hovered,
.star-icon.active {
    color: #facc15; /* Jaune étoile */
}

.form-textarea {
    width: 100%;
    padding: 8px 12px;
    border: 1px solid #ccc;
    border-radius: 4px;
    resize: vertical;
    font-size: 14px;
    font-family: inherit;
    box-sizing: border-box;
}

.form-actions {
    display: flex;
    justify-content: flex-end;
    gap: 10px;
}

.btn {
    padding: 8px 16px;
    border: none;
    border-radius: 4px;
    font-weight: bold;
    cursor: pointer;
}

.cancel-btn {
    background-color: #666;
    color: #fff;
}

.cancel-btn:hover {
    background-color: #555;
}

.submit-btn {
    background-color: #2563eb;
    color: #fff;
}

.submit-btn:hover {
    background-color: #1d4ed8;
}

</style>