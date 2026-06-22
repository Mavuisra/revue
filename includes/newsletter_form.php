<?php
if (!defined('BASE_URL')) {
    require_once __DIR__ . '/../config/links.php';
}
require_once __DIR__ . '/newsletter_email_helpers.php';
$newsletterSubscribeUrl = newsletter_subscribe_url();
?>
<div class="newsletter-form">
    <h3>Abonnez-vous à notre newsletter</h3>
    <p>Restez informé des dernières publications et actualités de Congo-Afrique.</p>
    <form id="newsletter-form" action="<?php echo htmlspecialchars($newsletterSubscribeUrl); ?>" method="post">
        <div class="form-group">
            <input type="text" name="name" id="newsletter-name" class="form-control" placeholder="Votre nom (facultatif)">
        </div>
        <div class="form-group">
            <input type="email" name="email" id="newsletter-email" class="form-control" placeholder="Votre adresse email" required>
        </div>
        <div class="form-group">
            <button type="submit" class="btn btn-primary">S'abonner</button>
        </div>
        <div id="newsletter-message"></div>
    </form>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('newsletter-form');
    const messageDiv = document.getElementById('newsletter-message');
    const subscribeUrl = <?php echo json_encode($newsletterSubscribeUrl); ?>;

    if (!form) {
        return;
    }

    form.addEventListener('submit', function(e) {
        e.preventDefault();

        const emailInput = document.getElementById('newsletter-email');
        const nameInput = document.getElementById('newsletter-name');
        const emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

        if (!emailPattern.test(emailInput.value)) {
            const err = document.createElement('div');
            err.className = 'alert alert-danger';
            err.textContent = 'Veuillez entrer une adresse email valide.';
            messageDiv.innerHTML = '';
            messageDiv.appendChild(err);
            return;
        }

        const loading = document.createElement('div');
        loading.className = 'alert alert-success';
        loading.textContent = 'Inscription en cours...';
        messageDiv.innerHTML = '';
        messageDiv.appendChild(loading);

        const formData = new FormData();
        formData.append('email', emailInput.value);
        formData.append('name', nameInput.value);

        fetch(subscribeUrl, {
            method: 'POST',
            body: formData,
            credentials: 'same-origin'
        })
        .then(function(response) {
            return response.text().then(function(text) {
                try {
                    return JSON.parse(text);
                } catch (error) {
                    console.error('Réponse newsletter non JSON:', text);
                    throw new Error('invalid_json');
                }
            });
        })
        .then(function(data) {
            const alert = document.createElement('div');
            alert.className = 'alert ' + (data.success ? 'alert-success' : 'alert-danger');
            alert.textContent = data.message || 'Réponse inattendue du serveur.';
            messageDiv.innerHTML = '';
            messageDiv.appendChild(alert);
            if (data.success) {
                form.reset();
            }
        })
        .catch(function(error) {
            console.error('Erreur:', error);
            messageDiv.innerHTML = '<div class="alert alert-danger">Une erreur est survenue. Veuillez réessayer.</div>';
        });
    });
});
</script>
