<?php 
$pageTitle = "FAQ";
include '../includes/header.php';
?>

<main>
    <!-- Section Hero -->
    <section class="hero py-5 position-relative overflow-hidden" style="background-color: #009c3d; min-height: 40vh;">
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
                            <i class="bi bi-question-circle me-2"></i>Aide & Support
                        </div>
                        <h1 class="display-4 mb-4 fw-bold" style="color: #bfe5bb;">Foire aux questions</h1>
                        <p class="lead mb-0" style="color: #bfe5bb;">Trouvez rapidement des réponses à vos questions</p>
                    </div>
                </div>
                <div class="col-lg-6" data-aos="fade-left">
                    <div class="hero-image text-center position-relative p-4">
                        <!-- Fond radial -->
                        <div class="position-absolute top-50 start-50 translate-middle" style="width: 85%; height: 85%; background: radial-gradient(circle, rgba(191, 229, 187, 0.1) 0%, rgba(255,255,255,0) 70%); z-index: -1;"></div>
                        
                        <!-- Image avec bordure en pointillés -->
                        <div class="position-relative img-container overflow-hidden" style="border-radius: 20px; box-shadow: 0 10px 30px rgba(0,0,0,0.1);">
                            <div class="position-absolute top-0 start-0 w-100 h-100" style="border: 2px dashed rgba(191, 229, 187, 0.3); border-radius: 20px; transform: translate(10px, 10px);"></div>
                            <img src="../assets/images/faq.png" alt="FAQ" class="img-fluid" style="max-width: 400px; border-radius: 18px; transform-style: preserve-3d;" id="hero-image">
                        </div>
                        
                        <!-- Badges flottants -->
                        <div class="position-absolute animate-float" style="top: 20%; right: 5%; background-color: white; padding: 10px; border-radius: 10px; box-shadow: 0 5px 15px rgba(0,0,0,0.1);">
                            <i class="bi bi-question-circle text-success"></i>
                        </div>
                        <div class="position-absolute animate-float delay-1" style="bottom: 20%; left: 5%; background-color: white; padding: 10px; border-radius: 10px; box-shadow: 0 5px 15px rgba(0,0,0,0.1);">
                            <i class="bi bi-chat-dots text-primary"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="py-5">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-8">
                    <!-- Catégories de FAQ -->
                    <div class="row g-4 mb-5">
                        <div class="col-md-4" data-aos="fade-up" data-aos-delay="100">
                            <div class="card border-0 shadow-sm text-center hover-card h-100">
                                <div class="card-body p-4">
                                    <div class="rounded-circle bg-primary bg-opacity-10 p-3 mx-auto mb-3" style="width: fit-content;">
                                        <i class="bi bi-info-circle text-primary fs-4"></i>
                                    </div>
                                    <h5 class="card-title">Général</h5>
                                    <p class="card-text text-muted">Informations générales sur la revue</p>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4" data-aos="fade-up" data-aos-delay="200">
                            <div class="card border-0 shadow-sm text-center hover-card h-100">
                                <div class="card-body p-4">
                                    <div class="rounded-circle bg-primary bg-opacity-10 p-3 mx-auto mb-3" style="width: fit-content;">
                                        <i class="bi bi-journal-text text-primary fs-4"></i>
                                    </div>
                                    <h5 class="card-title">Articles</h5>
                                    <p class="card-text text-muted">Soumission et publication</p>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4" data-aos="fade-up" data-aos-delay="300">
                            <div class="card border-0 shadow-sm text-center hover-card h-100">
                                <div class="card-body p-4">
                                    <div class="rounded-circle bg-primary bg-opacity-10 p-3 mx-auto mb-3" style="width: fit-content;">
                                        <i class="bi bi-wallet2 text-primary fs-4"></i>
                                    </div>
                                    <h5 class="card-title">Abonnement</h5>
                                    <p class="card-text text-muted">Tarifs et modalités</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Accordéon FAQ -->
                    <div class="card border-0 shadow-sm rounded-4" data-aos="fade-up">
                        <div class="card-body p-4">
                            <div class="accordion" id="faqAccordion">
                                <!-- Général -->
                                <div class="accordion-item border-0 mb-3">
                                    <h3 class="accordion-header">
                                        <button class="accordion-button rounded-3" type="button" data-bs-toggle="collapse" data-bs-target="#faq1">
                                            <i class="bi bi-info-circle text-primary me-3"></i>
                                            Qu'est-ce que la revue Congo-Afrique ?
                                        </button>
                                    </h3>
                                    <div id="faq1" class="accordion-collapse collapse show" data-bs-parent="#faqAccordion">
                                        <div class="accordion-body pt-0">
                                            <p class="mb-0">La revue Congo-Afrique est une publication mensuelle du Centre d'Études Pour l'Action Sociale (CEPAS). Elle constitue un forum de réflexion sur les enjeux socio-économiques, culturels et politiques de la République Démocratique du Congo et de l'Afrique.</p>
                                        </div>
                                    </div>
                                </div>

                                <!-- Abonnement -->
                                <div class="accordion-item border-0 mb-3">
                                    <h3 class="accordion-header">
                                        <button class="accordion-button collapsed rounded-3" type="button" data-bs-toggle="collapse" data-bs-target="#faq2">
                                            <i class="bi bi-wallet2 text-primary me-3"></i>
                                            Comment s'abonner à la revue ?
                                        </button>
                                    </h3>
                                    <div id="faq2" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
                                        <div class="accordion-body pt-0">
                                            <p class="mb-0">Vous pouvez vous abonner directement sur notre site en choisissant la formule qui vous convient (trimestrielle, semestrielle ou annuelle). Le paiement peut être effectué par carte de crédit, PayPal ou virement bancaire.</p>
                                        </div>
                                    </div>
                                </div>

                                <!-- Soumission d'articles -->
                                <div class="accordion-item border-0 mb-3">
                                    <h3 class="accordion-header">
                                        <button class="accordion-button collapsed rounded-3" type="button" data-bs-toggle="collapse" data-bs-target="#faq3">
                                            <i class="bi bi-journal-text text-primary me-3"></i>
                                            Comment soumettre un article ?
                                        </button>
                                    </h3>
                                    <div id="faq3" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
                                        <div class="accordion-body pt-0">
                                            <p class="mb-0">Les articles peuvent être soumis via notre plateforme en ligne. Ils sont ensuite évalués par notre comité de rédaction. Pour plus de détails, consultez notre guide de soumission d'articles.</p>
                                        </div>
                                    </div>
                                </div>

                                <!-- Accès aux archives -->
                                <div class="accordion-item border-0 mb-3">
                                    <h3 class="accordion-header">
                                        <button class="accordion-button collapsed rounded-3" type="button" data-bs-toggle="collapse" data-bs-target="#faq4">
                                            <i class="bi bi-archive text-primary me-3"></i>
                                            Comment accéder aux archives ?
                                        </button>
                                    </h3>
                                    <div id="faq4" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
                                        <div class="accordion-body pt-0">
                                            <p class="mb-0">Les archives sont accessibles via notre plateforme numérique. L'accès complet aux archives est inclus dans l'abonnement annuel, tandis que les abonnements trimestriels et semestriels donnent accès aux archives des mois correspondants.</p>
                                        </div>
                                    </div>
                                </div>

                                <!-- Contact -->
                                <div class="accordion-item border-0">
                                    <h3 class="accordion-header">
                                        <button class="accordion-button collapsed rounded-3" type="button" data-bs-toggle="collapse" data-bs-target="#faq5">
                                            <i class="bi bi-envelope text-primary me-3"></i>
                                            Comment contacter la rédaction ?
                                        </button>
                                    </h3>
                                    <div id="faq5" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
                                        <div class="accordion-body pt-0">
                                            <p class="mb-0">Vous pouvez contacter la rédaction via notre formulaire de contact en ligne ou par email à redaction@congo-afrique.com. Notre équipe s'engage à vous répondre dans les plus brefs délais.</p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Section de contact -->
                    <div class="text-center mt-5" data-aos="fade-up">
                        <p class="mb-4">Vous n'avez pas trouvé la réponse à votre question ?</p>
                        <a href="/contact" class="btn btn-primary rounded-pill px-4 py-2">
                            <i class="bi bi-envelope me-2"></i>Contactez-nous
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </section>
</main>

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

    /* Cards hover effect */
    .hover-card {
        transition: transform 0.3s ease, box-shadow 0.3s ease;
    }

    .hover-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 1rem 3rem rgba(0,0,0,.175)!important;
    }

    /* Accordion styles */
    .accordion-button {
        background-color: #fff;
        border: none;
        box-shadow: none;
        padding: 1.25rem;
        font-weight: 500;
    }

    .accordion-button:not(.collapsed) {
        color: #009c3d;
        background-color: #f8f9fa;
    }

    .accordion-button:focus {
        box-shadow: none;
        border-color: rgba(0,156,61,0.1);
    }

    .accordion-item {
        background-color: transparent;
    }

    .accordion-body {
        padding: 1rem 1.25rem 1.25rem 3.5rem;
    }
</style>

<script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
<script>
    // Initialisation de AOS
    AOS.init({
        duration: 800,
        offset: 100,
        once: true
    });
</script>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const heroImage = document.getElementById('hero-image');
        const container = heroImage.parentElement;
        
        container.addEventListener('mousemove', (e) => {
            const rect = container.getBoundingClientRect();
            const x = e.clientX - rect.left;
            const y = e.clientY - rect.top;
            
            const centerX = rect.width / 2;
            const centerY = rect.height / 2;
            
            const moveX = (x - centerX) / centerX * 15;
            const moveY = (y - centerY) / centerY * 15;
            
            heroImage.style.transform = `perspective(1000px) rotateY(${moveX}deg) rotateX(${-moveY}deg) scale3d(1.1, 1.1, 1.1)`;
        });
        
        container.addEventListener('mouseleave', () => {
            heroImage.style.transform = 'perspective(1000px) rotateY(0) rotateX(0) scale3d(1, 1, 1)';
        });
        
        // Initialize AOS
        AOS.init({
            duration: 1000,
            offset: 100,
            once: true
        });
    });
</script>

<?php include '../includes/footer.php'; ?> 