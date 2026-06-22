<?php 
$pageTitle = "Politique de confidentialité";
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
                            <i class="bi bi-shield-lock me-2"></i>Protection des données
                        </div>
                        <h1 class="display-4 mb-4 fw-bold" style="color: #bfe5bb;">Politique de confidentialité</h1>
                        <p class="lead mb-0" style="color: #bfe5bb;">Dernière mise à jour : <?php echo date('d/m/Y'); ?></p>
                    </div>
                </div>
                <div class="col-lg-6" data-aos="fade-left">
                    <div class="hero-image text-center position-relative p-4">
                        <!-- Fond radial -->
                        <div class="position-absolute top-50 start-50 translate-middle" style="width: 85%; height: 85%; background: radial-gradient(circle, rgba(191, 229, 187, 0.1) 0%, rgba(255,255,255,0) 70%); z-index: -1;"></div>
                        
                        <!-- Image avec bordure en pointillés -->
                        <div class="position-relative img-container overflow-hidden" style="border-radius: 20px; box-shadow: 0 10px 30px rgba(0,0,0,0.1);">
                            <div class="position-absolute top-0 start-0 w-100 h-100" style="border: 2px dashed rgba(191, 229, 187, 0.3); border-radius: 20px; transform: translate(10px, 10px);"></div>
                            <img src="../assets/images/politique-confidentialite.png" alt="Politique de confidentialité" class="img-fluid" style="max-width: 400px; border-radius: 18px; transform-style: preserve-3d;" id="hero-image">
                        </div>
                        
                        <!-- Badges flottants -->
                        <div class="position-absolute animate-float" style="top: 20%; right: 5%; background-color: white; padding: 10px; border-radius: 10px; box-shadow: 0 5px 15px rgba(0,0,0,0.1);">
                            <i class="bi bi-shield-lock text-success"></i>
                        </div>
                        <div class="position-absolute animate-float delay-1" style="bottom: 20%; left: 5%; background-color: white; padding: 10px; border-radius: 10px; box-shadow: 0 5px 15px rgba(0,0,0,0.1);">
                            <i class="bi bi-person-badge text-primary"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Contenu -->
    <section class="py-5">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-10">
                    <div class="card shadow border-0 rounded-4" data-aos="fade-up">
                        <div class="card-body p-4 p-lg-5">
                            <!-- Introduction -->
                            <div class="privacy-section mb-5" data-aos="fade-up">
                                <div class="d-flex align-items-center mb-4">
                                    <div class="rounded-circle bg-primary bg-opacity-10 p-3 me-3">
                                        <i class="bi bi-info-circle text-primary fs-4"></i>
                                    </div>
                                    <h2 class="h3 mb-0">1. Introduction</h2>
                                </div>
                                <div class="ps-4">
                                    <p>La revue Congo-Afrique s'engage à protéger votre vie privée. Cette politique de confidentialité explique comment nous collectons, utilisons et protégeons vos données personnelles lorsque vous utilisez notre site web.</p>
                                </div>
                            </div>

                            <!-- Collecte des données -->
                            <div class="privacy-section mb-5" data-aos="fade-up">
                                <div class="d-flex align-items-center mb-4">
                                    <div class="rounded-circle bg-primary bg-opacity-10 p-3 me-3">
                                        <i class="bi bi-database text-primary fs-4"></i>
                                    </div>
                                    <h2 class="h3 mb-0">2. Collecte des données</h2>
                                </div>
                                <div class="ps-4">
                                    <p class="mb-4">Nous collectons les informations suivantes :</p>
                                    <div class="row g-4">
                                        <div class="col-md-6" data-aos="fade-up" data-aos-delay="100">
                                            <div class="card h-100 border-0 shadow-sm hover-card">
                                                <div class="card-body">
                                                    <div class="text-primary mb-3">
                                                        <i class="bi bi-person-lines-fill fs-4"></i>
                                                    </div>
                                                    <h5 class="card-title">Informations de contact</h5>
                                                    <p class="card-text text-muted">Nom, prénom, email, téléphone</p>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-6" data-aos="fade-up" data-aos-delay="200">
                                            <div class="card h-100 border-0 shadow-sm hover-card">
                                                <div class="card-body">
                                                    <div class="text-primary mb-3">
                                                        <i class="bi bi-credit-card fs-4"></i>
                                                    </div>
                                                    <h5 class="card-title">Informations de paiement</h5>
                                                    <p class="card-text text-muted">Pour les abonnements</p>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-6" data-aos="fade-up" data-aos-delay="300">
                                            <div class="card h-100 border-0 shadow-sm hover-card">
                                                <div class="card-body">
                                                    <div class="text-primary mb-3">
                                                        <i class="bi bi-globe fs-4"></i>
                                                    </div>
                                                    <h5 class="card-title">Données de navigation</h5>
                                                    <p class="card-text text-muted">Cookies, adresse IP</p>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-6" data-aos="fade-up" data-aos-delay="400">
                                            <div class="card h-100 border-0 shadow-sm hover-card">
                                                <div class="card-body">
                                                    <div class="text-primary mb-3">
                                                        <i class="bi bi-file-text fs-4"></i>
                                                    </div>
                                                    <h5 class="card-title">Articles soumis</h5>
                                                    <p class="card-text text-muted">Informations sur les articles soumis</p>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Utilisation des données -->
                            <div class="privacy-section mb-5" data-aos="fade-up">
                                <div class="d-flex align-items-center mb-4">
                                    <div class="rounded-circle bg-primary bg-opacity-10 p-3 me-3">
                                        <i class="bi bi-gear text-primary fs-4"></i>
                                    </div>
                                    <h2 class="h3 mb-0">3. Utilisation des données</h2>
                                </div>
                                <div class="ps-4">
                                    <p class="mb-4">Vos données sont utilisées pour :</p>
                                    <div class="row g-4">
                                        <div class="col-md-6" data-aos="fade-up" data-aos-delay="100">
                                            <div class="card h-100 border-0 shadow-sm hover-card">
                                                <div class="card-body">
                                                    <div class="text-primary mb-3">
                                                        <i class="bi bi-wallet2 fs-4"></i>
                                                    </div>
                                                    <h5 class="card-title">Gestion des abonnements</h5>
                                                    <p class="card-text text-muted">Gérer votre abonnement et les paiements</p>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-6" data-aos="fade-up" data-aos-delay="200">
                                            <div class="card h-100 border-0 shadow-sm hover-card">
                                                <div class="card-body">
                                                    <div class="text-primary mb-3">
                                                        <i class="bi bi-file-earmark-text fs-4"></i>
                                                    </div>
                                                    <h5 class="card-title">Traitement des articles</h5>
                                                    <p class="card-text text-muted">Traiter vos soumissions d'articles</p>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-6" data-aos="fade-up" data-aos-delay="300">
                                            <div class="card h-100 border-0 shadow-sm hover-card">
                                                <div class="card-body">
                                                    <div class="text-primary mb-3">
                                                        <i class="bi bi-bell fs-4"></i>
                                                    </div>
                                                    <h5 class="card-title">Notifications</h5>
                                                    <p class="card-text text-muted">Vous envoyer des notifications importantes</p>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-6" data-aos="fade-up" data-aos-delay="400">
                                            <div class="card h-100 border-0 shadow-sm hover-card">
                                                <div class="card-body">
                                                    <div class="text-primary mb-3">
                                                        <i class="bi bi-graph-up fs-4"></i>
                                                    </div>
                                                    <h5 class="card-title">Amélioration du service</h5>
                                                    <p class="card-text text-muted">Améliorer notre service et votre expérience</p>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Protection des données -->
                            <div class="privacy-section mb-5" data-aos="fade-up">
                                <div class="d-flex align-items-center mb-4">
                                    <div class="rounded-circle bg-primary bg-opacity-10 p-3 me-3">
                                        <i class="bi bi-shield-check text-primary fs-4"></i>
                                    </div>
                                    <h2 class="h3 mb-0">4. Protection des données</h2>
                                </div>
                                <div class="ps-4">
                                    <p>Nous mettons en œuvre des mesures de sécurité appropriées pour protéger vos données personnelles contre tout accès non autorisé, modification, divulgation ou destruction.</p>
                                </div>
                            </div>

                            <!-- Cookies -->
                            <div class="privacy-section mb-5" data-aos="fade-up">
                                <div class="d-flex align-items-center mb-4">
                                    <div class="rounded-circle bg-primary bg-opacity-10 p-3 me-3">
                                        <i class="bi bi-cookie text-primary fs-4"></i>
                                    </div>
                                    <h2 class="h3 mb-0">5. Cookies</h2>
                                </div>
                                <div class="ps-4">
                                    <p>Notre site utilise des cookies pour améliorer votre expérience de navigation. Vous pouvez désactiver les cookies dans les paramètres de votre navigateur.</p>
                                </div>
                            </div>

                            <!-- Vos droits -->
                            <div class="privacy-section mb-5" data-aos="fade-up">
                                <div class="d-flex align-items-center mb-4">
                                    <div class="rounded-circle bg-primary bg-opacity-10 p-3 me-3">
                                        <i class="bi bi-person-check text-primary fs-4"></i>
                                    </div>
                                    <h2 class="h3 mb-0">6. Vos droits</h2>
                                </div>
                                <div class="ps-4">
                                    <p class="mb-4">Vous avez le droit de :</p>
                                    <div class="row g-4">
                                        <div class="col-md-6" data-aos="fade-up" data-aos-delay="100">
                                            <div class="card h-100 border-0 shadow-sm hover-card">
                                                <div class="card-body">
                                                    <div class="text-primary mb-3">
                                                        <i class="bi bi-eye fs-4"></i>
                                                    </div>
                                                    <h5 class="card-title">Accès aux données</h5>
                                                    <p class="card-text text-muted">Accéder à vos données personnelles</p>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-6" data-aos="fade-up" data-aos-delay="200">
                                            <div class="card h-100 border-0 shadow-sm hover-card">
                                                <div class="card-body">
                                                    <div class="text-primary mb-3">
                                                        <i class="bi bi-pencil fs-4"></i>
                                                    </div>
                                                    <h5 class="card-title">Correction</h5>
                                                    <p class="card-text text-muted">Corriger vos données inexactes</p>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-6" data-aos="fade-up" data-aos-delay="300">
                                            <div class="card h-100 border-0 shadow-sm hover-card">
                                                <div class="card-body">
                                                    <div class="text-primary mb-3">
                                                        <i class="bi bi-trash fs-4"></i>
                                                    </div>
                                                    <h5 class="card-title">Suppression</h5>
                                                    <p class="card-text text-muted">Demander la suppression de vos données</p>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-6" data-aos="fade-up" data-aos-delay="400">
                                            <div class="card h-100 border-0 shadow-sm hover-card">
                                                <div class="card-body">
                                                    <div class="text-primary mb-3">
                                                        <i class="bi bi-shield-x fs-4"></i>
                                                    </div>
                                                    <h5 class="card-title">Opposition</h5>
                                                    <p class="card-text text-muted">Vous opposer au traitement de vos données</p>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Contact -->
                            <div class="privacy-section mb-5" data-aos="fade-up">
                                <div class="d-flex align-items-center mb-4">
                                    <div class="rounded-circle bg-primary bg-opacity-10 p-3 me-3">
                                        <i class="bi bi-envelope text-primary fs-4"></i>
                                    </div>
                                    <h2 class="h3 mb-0">7. Contact</h2>
                                </div>
                                <div class="ps-4">
                                    <p class="mb-4">Pour toute question concernant notre politique de confidentialité, veuillez nous contacter à :</p>
                                    <div class="row g-4">
                                        <div class="col-md-6" data-aos="fade-up" data-aos-delay="100">
                                            <div class="card border-0 shadow-sm hover-card">
                                                <div class="card-body">
                                                    <h5 class="card-title"><i class="bi bi-envelope-fill text-primary me-2"></i>Email</h5>
                                                    <p class="card-text"><?php echo $site_links['contact_info']['email']; ?></p>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-6" data-aos="fade-up" data-aos-delay="200">
                                            <div class="card border-0 shadow-sm hover-card">
                                                <div class="card-body">
                                                    <h5 class="card-title"><i class="bi bi-telephone-fill text-primary me-2"></i>Téléphone</h5>
                                                    <p class="card-text mb-1">Secrétariat : <?php echo $site_links['contact_info']['phone']['secretariat']; ?></p>
                                                    <p class="card-text">Marketing : <?php echo $site_links['contact_info']['phone']['marketing']; ?></p>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Modifications -->
                            <div class="privacy-section mb-0" data-aos="fade-up">
                                <div class="d-flex align-items-center mb-4">
                                    <div class="rounded-circle bg-primary bg-opacity-10 p-3 me-3">
                                        <i class="bi bi-pencil-square text-primary fs-4"></i>
                                    </div>
                                    <h2 class="h3 mb-0">8. Modifications</h2>
                                </div>
                                <div class="ps-4">
                                    <p>Nous nous réservons le droit de modifier cette politique de confidentialité à tout moment. Les modifications entrent en vigueur dès leur publication sur notre site.</p>
                                </div>
                            </div>
                        </div>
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

    /* Section transitions */
    .privacy-section {
        transition: opacity 0.3s ease;
    }

    .privacy-section:hover {
        opacity: 1;
    }
</style>

<script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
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