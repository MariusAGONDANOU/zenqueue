<div class="future-reservation-container">
    <h3 class="reservation-title">Réservation à date souhaitée</h3>
    <form id="future-reservation-form" class="reservation-form">
        <input type="hidden" id="queue-id" name="queue_id" value="<?php echo htmlspecialchars($_GET['queue_id'] ?? 0); ?>">
        
        <div class="form-group">
            <label for="reservation-date" class="form-label">Date souhaitée</label>
            <input type="date" id="reservation-date" name="reservation_date" 
                   min="<?php echo date('Y-m-d', strtotime('+1 day')); ?>" 
                   class="form-input">
        </div>
        
        <div class="form-actions">
            <button type="button" onclick="submitFutureReservation()" class="submit-button">
                Valider la réservation
            </button>
        </div>
    </form>
</div>

<style>
/* Conteneur principal */
.future-reservation-container {
    font-family: 'Poppins', sans-serif;
    background: white;
    border-radius: var(--border-radius);
    padding: 20px;
    box-shadow: var(--card-shadow);
    max-width: 500px;
    margin: 0 auto;
}

.dark-mode .future-reservation-container {
    background: var(--dark);
}

/* Titre */
.reservation-title {
    font-size: 1.3rem;
    font-weight: 600;
    color: var(--text);
    margin-bottom: 20px;
    padding-bottom: 10px;
    border-bottom: 1px solid rgba(0,0,0,0.1);
}

.dark-mode .reservation-title {
    border-bottom-color: rgba(255,255,255,0.1);
}

/* Formulaire */
.reservation-form {
    display: flex;
    flex-direction: column;
    gap: 15px;
}

/* Groupe de formulaire */
.form-group {
    display: flex;
    flex-direction: column;
    gap: 8px;
}

/* Label */
.form-label {
    font-size: 0.9rem;
    font-weight: 500;
    color: var(--text);
}

/* Input */
.form-input {
    padding: 10px 12px;
    border: 1px solid rgba(0,0,0,0.1);
    border-radius: var(--border-radius);
    font-size: 0.95rem;
    transition: all 0.3s ease;
    background: var(--light-bg);
}

.dark-mode .form-input {
    background: var(--dark-light);
    border-color: rgba(255,255,255,0.1);
    color: white;
}

.form-input:focus {
    outline: none;
    border-color: var(--primary);
    box-shadow: 0 0 0 3px rgba(106, 17, 203, 0.1);
}

/* Actions du formulaire */
.form-actions {
    display: flex;
    justify-content: flex-end;
    margin-top: 10px;
}

/* Bouton de soumission */
.submit-button {
    padding: 10px 20px;
    background: linear-gradient(135deg, var(--primary), var(--secondary));
    color: white;
    border: none;
    border-radius: var(--border-radius);
    font-weight: 500;
    font-size: 0.95rem;
    cursor: pointer;
    transition: all 0.3s ease;
    box-shadow: 0 4px 15px rgba(106, 17, 203, 0.2);
}

.submit-button:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 20px rgba(106, 17, 203, 0.3);
    opacity: 0.9;
}

/* Responsive */
@media (max-width: 480px) {
    .future-reservation-container {
        padding: 15px;
    }
    
    .reservation-title {
        font-size: 1.1rem;
    }
    
    .form-actions {
        justify-content: center;
    }
    
    .submit-button {
        width: 100%;
        padding: 12px;
    }
}
</style>

<!-- <script>
function submitFutureReservation() {
    // Implémentez cette fonction selon vos besoins
    const form = document.getElementById('future-reservation-form');
    const formData = new FormData(form);
    
    // Exemple d'envoi avec fetch
    fetch('process_reservation.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if(data.success) {
            alert('Réservation effectuée avec succès');
            closeModal();
        } else {
            alert(data.message || 'Erreur lors de la réservation');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('Une erreur est survenue');
    });
}
</script> -->