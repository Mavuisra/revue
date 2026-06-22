document.addEventListener('DOMContentLoaded', function() {
    // Gestion des boutons de rappel
    const reminderButtons = document.querySelectorAll('.reminder-btn');
    
    reminderButtons.forEach(button => {
        button.addEventListener('click', function() {
            // Vérifier si l'utilisateur est connecté
            const isLoggedIn = document.body.hasAttribute('data-user-logged-in');
            
            if (!isLoggedIn) {
                // Rediriger vers la page de connexion
                window.location.href = '/membre/connexion?redirect=' + encodeURIComponent(window.location.pathname);
                return;
            }
            
            // Changer l'état du bouton
            this.innerHTML = '<i class="bi bi-bell-fill"></i> Rappel activé';
            this.classList.remove('btn-light', 'btn-primary');
            this.classList.add('btn-success', 'activated');
            this.disabled = true;
            
            // Récupérer les informations du live
            const liveCard = this.closest('.live-card');
            const liveTitle = liveCard.querySelector('.h5').textContent;
            const liveDate = liveCard.querySelector('.mb-0').textContent;
            
            // Envoyer la requête au serveur
            fetch('/api/set-reminder', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: JSON.stringify({
                    title: liveTitle,
                    date: liveDate
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Afficher une notification de succès
                    showNotification('Rappel activé avec succès !', 'success');
                } else {
                    // En cas d'erreur, réinitialiser le bouton
                    this.innerHTML = '<i class="bi bi-bell"></i> Activer le rappel';
                    this.classList.remove('btn-success', 'activated');
                    this.classList.add('btn-light');
                    this.disabled = false;
                    showNotification('Une erreur est survenue. Veuillez réessayer.', 'error');
                }
            })
            .catch(error => {
                console.error('Erreur:', error);
                // Réinitialiser le bouton en cas d'erreur
                this.innerHTML = '<i class="bi bi-bell"></i> Activer le rappel';
                this.classList.remove('btn-success', 'activated');
                this.classList.add('btn-light');
                this.disabled = false;
                showNotification('Une erreur est survenue. Veuillez réessayer.', 'error');
            });
        });
    });
    
    // Fonction pour afficher les notifications
    function showNotification(message, type = 'success') {
        const notification = document.createElement('div');
        notification.className = `ca-notification ${type}`;
        notification.innerHTML = `
            <div class="notification-content">
                <i class="bi ${type === 'success' ? 'bi-check-circle' : 'bi-exclamation-circle'}"></i>
                <span>${message}</span>
            </div>
        `;
        
        document.body.appendChild(notification);
        
        // Animation d'entrée
        setTimeout(() => {
            notification.classList.add('show');
        }, 100);
        
        // Supprimer la notification après 3 secondes
        setTimeout(() => {
            notification.classList.remove('show');
            setTimeout(() => {
                notification.remove();
            }, 300);
        }, 3000);
    }
    
    // Mise à jour dynamique du compteur "Dans X jours"
    function updateCountdown() {
        const badges = document.querySelectorAll('.badge:contains("Dans")');
        badges.forEach(badge => {
            const dateText = badge.closest('.live-card').querySelector('.mb-0').textContent;
            const liveDate = new Date(dateText.replace('(CAT)', '+0200'));
            const now = new Date();
            const diffTime = Math.abs(liveDate - now);
            const diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24));
            
            if (diffDays > 1) {
                badge.innerHTML = `<i class="bi bi-clock"></i> Dans ${diffDays} jours`;
            } else if (diffDays === 1) {
                badge.innerHTML = `<i class="bi bi-clock"></i> Demain`;
            } else {
                const diffHours = Math.ceil(diffTime / (1000 * 60 * 60));
                if (diffHours > 0) {
                    badge.innerHTML = `<i class="bi bi-clock"></i> Dans ${diffHours}h`;
                } else {
                    badge.innerHTML = `<i class="bi bi-broadcast"></i> En direct`;
                    badge.classList.remove('bg-light', 'text-primary');
                    badge.classList.add('bg-danger', 'text-white');
                }
            }
        });
    }
    
    // Mettre à jour le compteur toutes les minutes
    updateCountdown();
    setInterval(updateCountdown, 60000);
}); 