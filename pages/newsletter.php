<?php 
$pageTitle = "Newsletter";
include '../includes/header.php';
require_once __DIR__ . '/../includes/newsletter_email_helpers.php';
$newsletterSubscribeUrl = newsletter_subscribe_url();
?>

<main>
    <section class="hero position-relative overflow-hidden" style="background-color: #009c3d; margin-top: -1px;">
        <!-- Patron d'arrière-plan -->
        <div class="position-absolute top-0 start-0 w-100 h-100" style="background-image: url('../assets/images/pattern-dot.png'); opacity: 0.1;"></div>
        
        <!-- Cercles décoratifs -->
        <div class="position-absolute top-0 start-0 translate-middle-y" data-aos="fade-right">
            <div class="rounded-circle animate-pulse" style="width: 300px; height: 300px; background: linear-gradient(45deg, rgba(191, 229, 187, 0.1), rgba(191, 229, 187, 0.05)); filter: blur(4px);"></div>
        </div>
        <div class="position-absolute bottom-0 end-0 translate-middle-y" data-aos="fade-left">
            <div class="rounded-circle animate-float" style="width: 250px; height: 250px; background: linear-gradient(45deg, rgba(191, 229, 187, 0.1), rgba(191, 229, 187, 0.05)); filter: blur(3px);"></div>
        </div>

        <div class="container position-relative py-5">
            <div class="row align-items-center">
                <div class="col-lg-6" data-aos="fade-right">
                    <div class="hero-content p-4">
                        <div class="mb-3 d-inline-block px-3 py-1 rounded-pill" style="background-color: rgba(191, 229, 187, 0.1); color: #bfe5bb;">
                            <i class="bi bi-envelope me-2"></i>Newsletter
                        </div>
                        <h1 class="display-4 mb-4 fw-bold" style="color: #bfe5bb;">Restez informé des dernières actualités</h1>
                        <p class="lead mb-4" style="color: #bfe5bb;">Recevez nos dernières publications et actualités directement dans votre boîte mail</p>
                        <input type="email" id="hero-newsletter-email" class="form-control border-0 rounded-pill mb-2" placeholder="Votre adresse email" style="max-width: 400px;">
                        <button type="button" id="hero-newsletter-btn" class="btn btn-primary btn-sm rounded-pill px-3">S'inscrire</button>
                        <div id="hero-newsletter-message" class="mt-2" style="max-width: 400px;"></div>
                    </div>
                </div>
                <div class="col-lg-6" data-aos="fade-left">
                    <div class="hero-image text-center position-relative p-4">
                        <!-- Fond radial -->
                        <div class="position-absolute top-50 start-50 translate-middle" style="width: 85%; height: 85%; background: radial-gradient(circle, rgba(191, 229, 187, 0.1) 0%, rgba(255,255,255,0) 70%); z-index: -1;"></div>
                        
                        <!-- Image avec bordure en pointillés -->
                        <div class="position-relative img-container overflow-hidden" style="border-radius: 20px; box-shadow: 0 10px 30px rgba(0,0,0,0.1);">
                            <div class="position-absolute top-0 start-0 w-100 h-100" style="border: 2px dashed rgba(191, 229, 187, 0.3); border-radius: 20px; transform: translate(10px, 10px);"></div>
                            <img src="../assets/images/newsletter.png" alt="Newsletter" class="img-fluid" style="max-width: 400px; border-radius: 18px; transform-style: preserve-3d;" id="hero-image">
                        </div>
                        
                        <!-- Badges flottants -->
                        <div class="position-absolute animate-float" style="top: 20%; right: 5%; background-color: white; padding: 10px; border-radius: 10px; box-shadow: 0 5px 15px rgba(0,0,0,0.1);">
                            <i class="bi bi-envelope-fill text-success"></i>
                        </div>
                        <div class="position-absolute animate-float delay-1" style="bottom: 20%; left: 5%; background-color: white; padding: 10px; border-radius: 10px; box-shadow: 0 5px 15px rgba(0,0,0,0.1);">
                            <i class="bi bi-bell-fill text-primary"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <style>
    /* Animations */
    @keyframes float {
        0% { transform: translateY(0px); }
        50% { transform: translateY(-10px); }
        100% { transform: translateY(0px); }
    }

    @keyframes pulse {
        0% { transform: scale(1); opacity: 0.8; }
        50% { transform: scale(1.05); opacity: 0.6; }
        100% { transform: scale(1); opacity: 0.8; }
    }

    .animate-float {
        animation: float 3s ease-in-out infinite;
    }

    .animate-pulse {
        animation: pulse 2s ease-in-out infinite;
    }

    .delay-1 {
        animation-delay: 1s;
    }

    /* Image hover effect */
    .img-container {
        transition: transform 0.3s ease-in-out;
    }

    .img-container:hover {
        transform: translateY(-5px);
    }

    #hero-newsletter-message .alert {
        background: rgba(255, 255, 255, 0.96);
        color: #1c1e21;
        border: none;
        border-radius: 8px;
        padding: 10px 14px;
        font-size: 14px;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.12);
    }

    #hero-newsletter-message .alert-success {
        border-left: 4px solid #009c3d;
    }

    #hero-newsletter-message .alert-danger {
        border-left: 4px solid #dc3545;
    }

    #newsletter-page-message .alert {
        border-radius: 8px;
    }
    </style>

    <section class="py-5">
        <div class="container">
            <div class="row">
                <div class="col-lg-8">
                    <!-- Formulaire d'inscription -->
                    <div class="card mb-4">
                        <div class="card-body">
                            <h2 class="card-title mb-4">Inscrivez-vous à notre newsletter</h2>
                            <div id="newsletter-page-message" class="mb-3"></div>
                            <form id="newsletter-page-form" action="<?php echo htmlspecialchars($newsletterSubscribeUrl); ?>" method="post">
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label for="newsletter-name" class="form-label">Nom complet</label>
                                        <input type="text" class="form-control" id="newsletter-name" name="name" placeholder="Votre nom (facultatif)">
                                    </div>
                                    <div class="col-md-6">
                                        <label for="newsletter-email" class="form-label">Email</label>
                                        <input type="email" class="form-control" id="newsletter-email" name="email" placeholder="votre.email@exemple.com" required>
                                    </div>
                                    <div class="col-12">
                                        <label class="form-label">Préférences</label>
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" id="newArticles" checked>
                                            <label class="form-check-label" for="newArticles">
                                                Nouveaux articles
                                            </label>
                                        </div>
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" id="events" checked>
                                            <label class="form-check-label" for="events">
                                                Événements et conférences
                                            </label>
                                        </div>
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" id="news">
                                            <label class="form-check-label" for="news">
                                                Actualités de la revue
                                            </label>
                                        </div>
                                    </div>
                                    <div class="col-12">
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" id="privacy" required>
                                            <label class="form-check-label" for="privacy">
                                                J'accepte la politique de confidentialité
                                            </label>
                                        </div>
                                    </div>
                                    <div class="col-12">
                                        <button type="submit" class="btn btn-primary">S'inscrire</button>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>

                    <!-- Avantages de l'inscription -->
                    <div class="card">
                        <div class="card-body">
                            <h2 class="card-title mb-4">Pourquoi s'inscrire ?</h2>
                            <div class="row g-4">
                                <div class="col-md-6">
                                    <div class="d-flex align-items-start">
                                        <i class="bi bi-bell-fill text-primary me-3 fs-4"></i>
                                        <div>
                                            <h3 class="h5 mb-2">Notifications en temps réel</h3>
                                            <p class="text-muted mb-0">Recevez des alertes dès la publication de nouveaux articles</p>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="d-flex align-items-start">
                                        <i class="bi bi-calendar-event-fill text-primary me-3 fs-4"></i>
                                        <div>
                                            <h3 class="h5 mb-2">Événements exclusifs</h3>
                                            <p class="text-muted mb-0">Accédez en priorité aux conférences et webinaires</p>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="d-flex align-items-start">
                                        <i class="bi bi-bookmark-fill text-primary me-3 fs-4"></i>
                                        <div>
                                            <h3 class="h5 mb-2">Contenu personnalisé</h3>
                                            <p class="text-muted mb-0">Recevez des articles adaptés à vos centres d'intérêt</p>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="d-flex align-items-start">
                                        <i class="bi bi-gift-fill text-primary me-3 fs-4"></i>
                                        <div>
                                            <h3 class="h5 mb-2">Offres spéciales</h3>
                                            <p class="text-muted mb-0">Bénéficiez d'avantages exclusifs pour les abonnés</p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-lg-4">
                    <!-- Statistiques -->
                    <div class="card mb-4">
                        <div class="card-body">
                            <h3 class="card-title h5 mb-4">Notre communauté</h3>
                            <div class="text-center">
                                <div class="display-4 mb-2">10k+</div>
                                <p class="text-muted mb-0">Abonnés actifs</p>
                            </div>
                            <hr>
                            <div class="text-center">
                                <div class="display-4 mb-2">98%</div>
                                <p class="text-muted mb-0">Taux de satisfaction</p>
                            </div>
                        </div>
                    </div>

                    <!-- Témoignages -->
                    <div class="card">
                        <div class="card-body">
                            <h3 class="card-title h5 mb-4">Ce qu'ils en disent</h3>
                            <div class="testimonial mb-4">
                                <p class="mb-3">"La newsletter m'a permis de rester à jour avec les dernières recherches dans mon domaine. Je ne manque plus aucun article important !"</p>
                                <div class="d-flex align-items-center">
                                    <img src="https://via.placeholder.com/50" alt="Témoignage" class="rounded-circle me-3">
                                    <div>
                                        <h4 class="h6 mb-0">Dr. Marie Nzeza</h4>
                                        <small class="text-muted">Chercheuse en économie</small>
                                    </div>
                                </div>
                            </div>
                            <div class="testimonial">
                                <p class="mb-3">"Un excellent moyen de découvrir de nouvelles perspectives et de rester connecté avec la communauté académique."</p>
                                <div class="d-flex align-items-center">
                                    <img src="https://via.placeholder.com/50" alt="Témoignage" class="rounded-circle me-3">
                                    <div>
                                        <h4 class="h6 mb-0">Prof. Jean Mukendi</h4>
                                        <small class="text-muted">Professeur de sociologie</small>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
</main>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const subscribeUrl = <?php echo json_encode($newsletterSubscribeUrl); ?>;
    const emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

    function showMessage(container, message, isSuccess) {
        if (!container) {
            return;
        }
        const alertClass = isSuccess ? 'alert-success' : 'alert-danger';
        const div = document.createElement('div');
        div.className = 'alert ' + alertClass + ' mb-0';
        div.textContent = message;
        container.innerHTML = '';
        container.appendChild(div);
        container.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }

    function parseNewsletterResponse(response) {
        return response.text().then(function(text) {
            try {
                return JSON.parse(text);
            } catch (error) {
                console.error('Réponse newsletter non JSON:', text);
                throw new Error('invalid_json');
            }
        });
    }

    function subscribeNewsletter(email, name, messageContainer, formToReset) {
        if (!emailPattern.test(email)) {
            showMessage(messageContainer, 'Veuillez entrer une adresse email valide.', false);
            return;
        }

        showMessage(messageContainer, 'Inscription en cours...', true);

        const formData = new FormData();
        formData.append('email', email);
        formData.append('name', name || '');

        fetch(subscribeUrl, {
            method: 'POST',
            body: formData,
            credentials: 'same-origin'
        })
        .then(parseNewsletterResponse)
        .then(function(data) {
            showMessage(messageContainer, data.message || 'Réponse inattendue du serveur.', !!data.success);
            if (data.success && formToReset) {
                formToReset.reset();
            }
        })
        .catch(function(error) {
            console.error('Erreur newsletter:', error);
            showMessage(messageContainer, 'Une erreur est survenue. Veuillez réessayer.', false);
        });
    }

    const pageForm = document.getElementById('newsletter-page-form');
    const pageMessage = document.getElementById('newsletter-page-message');
    if (pageForm) {
        pageForm.addEventListener('submit', function(e) {
            e.preventDefault();
            const privacy = document.getElementById('privacy');
            if (privacy && !privacy.checked) {
                showMessage(pageMessage, 'Veuillez accepter la politique de confidentialité.', false);
                return;
            }
            subscribeNewsletter(
                document.getElementById('newsletter-email').value,
                document.getElementById('newsletter-name').value,
                pageMessage,
                pageForm
            );
        });
    }

    const heroBtn = document.getElementById('hero-newsletter-btn');
    const heroEmail = document.getElementById('hero-newsletter-email');
    const heroMessage = document.getElementById('hero-newsletter-message');
    if (heroBtn && heroEmail) {
        heroBtn.addEventListener('click', function() {
            subscribeNewsletter(heroEmail.value, '', heroMessage, null);
        });
    }

    const heroImage = document.getElementById('hero-image');
    const container = heroImage ? heroImage.parentElement : null;

    if (container && heroImage) {
        container.addEventListener('mousemove', function(e) {
            const rect = container.getBoundingClientRect();
            const x = e.clientX - rect.left;
            const y = e.clientY - rect.top;
            const centerX = rect.width / 2;
            const centerY = rect.height / 2;
            const moveX = (x - centerX) / centerX * 15;
            const moveY = (y - centerY) / centerY * 15;
            heroImage.style.transform = 'perspective(1000px) rotateY(' + moveX + 'deg) rotateX(' + (-moveY) + 'deg) scale3d(1.1, 1.1, 1.1)';
        });

        container.addEventListener('mouseleave', function() {
            heroImage.style.transform = 'perspective(1000px) rotateY(0) rotateX(0) scale3d(1, 1, 1)';
        });
    }

    if (typeof AOS !== 'undefined') {
        AOS.init({
            duration: 1000,
            offset: 100,
            once: true
        });
    }
});
</script>

<?php include '../includes/footer.php'; ?> 