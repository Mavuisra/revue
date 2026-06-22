<?php 
$pageTitle = "Conditions Générales d'Utilisation";
include '../includes/header.php';
?>

<main>
    <!-- Section Hero -->
    <section class="hero position-relative overflow-hidden" style="background-color: #009c3d; min-height: 40vh; margin-top: -1px;">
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
                            <i class="bi bi-file-text me-2"></i>Conditions d'utilisation
                        </div>
                        <h1 class="display-4 mb-4 fw-bold" style="color: #bfe5bb;">Conditions Générales d'Utilisation</h1>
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
                            <img src="../assets/images/cgu.png" alt="CGU" class="img-fluid" style="max-width: 400px; border-radius: 18px; transform-style: preserve-3d;" id="hero-image">
                        </div>
                        
                        <!-- Badges flottants -->
                        <div class="position-absolute animate-float" style="top: 20%; right: 5%; background-color: white; padding: 10px; border-radius: 10px; box-shadow: 0 5px 15px rgba(0,0,0,0.1);">
                            <i class="bi bi-file-text text-success"></i>
                        </div>
                        <div class="position-absolute animate-float delay-1" style="bottom: 20%; left: 5%; background-color: white; padding: 10px; border-radius: 10px; box-shadow: 0 5px 15px rgba(0,0,0,0.1);">
                            <i class="bi bi-check-circle text-primary"></i>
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
                            <div class="cgu-section mb-5" data-aos="fade-up">
                                <div class="d-flex align-items-center mb-4">
                                    <div class="rounded-circle bg-primary bg-opacity-10 p-3 me-3">
                                        <i class="bi bi-info-circle text-primary fs-4"></i>
                                    </div>
                                    <h2 class="h3 mb-0">1. Introduction</h2>
                                </div>
                                <p>Les présentes conditions générales d'utilisation (CGU) régissent l'utilisation du site web de la revue Congo-Afrique. En accédant à ce site, vous acceptez d'être lié par ces conditions.</p>
                            </div>

                            <div class="cgu-section mb-5" data-aos="fade-up">
                                <div class="d-flex align-items-center mb-4">
                                    <div class="rounded-circle bg-primary bg-opacity-10 p-3 me-3">
                                        <i class="bi bi-door-open text-primary fs-4"></i>
                                    </div>
                                    <h2 class="h3 mb-0">2. Accès au site</h2>
                                </div>
                                <p>L'accès au site est gratuit, mais certaines fonctionnalités peuvent nécessiter un abonnement. Nous nous réservons le droit de modifier, suspendre ou interrompre l'accès au site à tout moment.</p>
                            </div>

                            <div class="cgu-section mb-5" data-aos="fade-up">
                                <div class="d-flex align-items-center mb-4">
                                    <div class="rounded-circle bg-primary bg-opacity-10 p-3 me-3">
                                        <i class="bi bi-person-badge text-primary fs-4"></i>
                                    </div>
                                    <h2 class="h3 mb-0">3. Inscription et compte utilisateur</h2>
                                </div>
                                <p>Pour utiliser certaines fonctionnalités du site, vous devez créer un compte. Vous vous engagez à :</p>
                                <div class="row g-4 mt-2">
                                    <div class="col-md-4" data-aos="fade-up" data-aos-delay="100">
                                        <div class="card h-100 border-0 shadow-sm">
                                            <div class="card-body">
                                                <div class="text-primary mb-3">
                                                    <i class="bi bi-check-circle-fill fs-4"></i>
                                                </div>
                                                <h5 class="card-title">Informations exactes</h5>
                                                <p class="card-text text-muted">Fournir des informations exactes et à jour</p>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-4" data-aos="fade-up" data-aos-delay="200">
                                        <div class="card h-100 border-0 shadow-sm">
                                            <div class="card-body">
                                                <div class="text-primary mb-3">
                                                    <i class="bi bi-shield-lock-fill fs-4"></i>
                                                </div>
                                                <h5 class="card-title">Confidentialité</h5>
                                                <p class="card-text text-muted">Protéger la confidentialité de votre compte</p>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-4" data-aos="fade-up" data-aos-delay="300">
                                        <div class="card h-100 border-0 shadow-sm">
                                            <div class="card-body">
                                                <div class="text-primary mb-3">
                                                    <i class="bi bi-bell-fill fs-4"></i>
                                                </div>
                                                <h5 class="card-title">Notification</h5>
                                                <p class="card-text text-muted">Notifier toute utilisation non autorisée</p>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="cgu-section mb-5" data-aos="fade-up">
                                <div class="d-flex align-items-center mb-4">
                                    <div class="rounded-circle bg-primary bg-opacity-10 p-3 me-3">
                                        <i class="bi bi-file-earmark-text text-primary fs-4"></i>
                                    </div>
                                    <h2 class="h3 mb-0">4. Propriété intellectuelle</h2>
                                </div>
                                <p>Tout le contenu du site est protégé par les droits d'auteur et autres lois sur la propriété intellectuelle. Vous ne pouvez pas :</p>
                                <div class="row g-4 mt-2">
                                    <div class="col-md-4" data-aos="fade-up" data-aos-delay="100">
                                        <div class="card h-100 border-0 shadow-sm">
                                            <div class="card-body">
                                                <div class="text-danger mb-3">
                                                    <i class="bi bi-x-circle-fill fs-4"></i>
                                                </div>
                                                <h5 class="card-title">Copier ou reproduire le contenu sans autorisation</h5>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-4" data-aos="fade-up" data-aos-delay="200">
                                        <div class="card h-100 border-0 shadow-sm">
                                            <div class="card-body">
                                                <div class="text-danger mb-3">
                                                    <i class="bi bi-x-circle-fill fs-4"></i>
                                                </div>
                                                <h5 class="card-title">Modifier ou créer des œuvres dérivées</h5>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-4" data-aos="fade-up" data-aos-delay="300">
                                        <div class="card h-100 border-0 shadow-sm">
                                            <div class="card-body">
                                                <div class="text-danger mb-3">
                                                    <i class="bi bi-x-circle-fill fs-4"></i>
                                                </div>
                                                <h5 class="card-title">Distribuer ou publier le contenu sans autorisation</h5>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="cgu-section mb-5" data-aos="fade-up">
                                <div class="d-flex align-items-center mb-4">
                                    <div class="rounded-circle bg-primary bg-opacity-10 p-3 me-3">
                                        <i class="bi bi-file-earmark-text text-primary fs-4"></i>
                                    </div>
                                    <h2 class="h3 mb-0">5. Soumission d'articles</h2>
                                </div>
                                <p>En soumettant un article, vous vous engagez à :</p>
                                <div class="row g-4 mt-2">
                                    <div class="col-md-4" data-aos="fade-up" data-aos-delay="100">
                                        <div class="card h-100 border-0 shadow-sm">
                                            <div class="card-body">
                                                <div class="text-primary mb-3">
                                                    <i class="bi bi-check-circle-fill fs-4"></i>
                                                </div>
                                                <h5 class="card-title">Respecter les normes éthiques de publication</h5>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-4" data-aos="fade-up" data-aos-delay="200">
                                        <div class="card h-100 border-0 shadow-sm">
                                            <div class="card-body">
                                                <div class="text-primary mb-3">
                                                    <i class="bi bi-check-circle-fill fs-4"></i>
                                                </div>
                                                <h5 class="card-title">Ne pas soumettre de contenu plagié</h5>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-4" data-aos="fade-up" data-aos-delay="300">
                                        <div class="card h-100 border-0 shadow-sm">
                                            <div class="card-body">
                                                <div class="text-primary mb-3">
                                                    <i class="bi bi-check-circle-fill fs-4"></i>
                                                </div>
                                                <h5 class="card-title">Accepter le processus d'évaluation par les pairs</h5>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="cgu-section mb-5" data-aos="fade-up">
                                <div class="d-flex align-items-center mb-4">
                                    <div class="rounded-circle bg-primary bg-opacity-10 p-3 me-3">
                                        <i class="bi bi-cash-coin text-primary fs-4"></i>
                                    </div>
                                    <h2 class="h3 mb-0">6. Abonnements et paiements</h2>
                                </div>
                                <p>Les abonnements sont soumis aux conditions suivantes :</p>
                                <div class="row g-4 mt-2">
                                    <div class="col-md-4" data-aos="fade-up" data-aos-delay="100">
                                        <div class="card h-100 border-0 shadow-sm">
                                            <div class="card-body">
                                                <div class="text-primary mb-3">
                                                    <i class="bi bi-check-circle-fill fs-4"></i>
                                                </div>
                                                <h5 class="card-title">Paiement sécurisé via notre plateforme</h5>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-4" data-aos="fade-up" data-aos-delay="200">
                                        <div class="card h-100 border-0 shadow-sm">
                                            <div class="card-body">
                                                <div class="text-primary mb-3">
                                                    <i class="bi bi-check-circle-fill fs-4"></i>
                                                </div>
                                                <h5 class="card-title">Renouvellement automatique sauf annulation</h5>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-4" data-aos="fade-up" data-aos-delay="300">
                                        <div class="card h-100 border-0 shadow-sm">
                                            <div class="card-body">
                                                <div class="text-primary mb-3">
                                                    <i class="bi bi-check-circle-fill fs-4"></i>
                                                </div>
                                                <h5 class="card-title">Accès immédiat après paiement confirmé</h5>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="cgu-section mb-5" data-aos="fade-up">
                                <div class="d-flex align-items-center mb-4">
                                    <div class="rounded-circle bg-primary bg-opacity-10 p-3 me-3">
                                        <i class="bi bi-exclamation-circle text-primary fs-4"></i>
                                    </div>
                                    <h2 class="h3 mb-0">7. Limitation de responsabilité</h2>
                                </div>
                                <p>La revue Congo-Afrique ne peut être tenue responsable des dommages directs ou indirects résultant de l'utilisation du site ou de l'impossibilité d'y accéder.</p>
                            </div>

                            <div class="cgu-section mb-5" data-aos="fade-up">
                                <div class="d-flex align-items-center mb-4">
                                    <div class="rounded-circle bg-primary bg-opacity-10 p-3 me-3">
                                        <i class="bi bi-pencil-square text-primary fs-4"></i>
                                    </div>
                                    <h2 class="h3 mb-0">8. Modifications des CGU</h2>
                                </div>
                                <p>Nous nous réservons le droit de modifier ces CGU à tout moment. Les modifications entrent en vigueur dès leur publication sur le site.</p>
                            </div>

                            <div class="cgu-section mb-5" data-aos="fade-up">
                                <div class="d-flex align-items-center mb-4">
                                    <div class="rounded-circle bg-primary bg-opacity-10 p-3 me-3">
                                        <i class="bi bi-envelope text-primary fs-4"></i>
                                    </div>
                                    <h2 class="h3 mb-0">9. Contact</h2>
                                </div>
                                <p>Pour toute question concernant ces CGU, veuillez nous contacter à :</p>
                                <div class="row g-4 mt-2">
                                    <div class="col-md-6" data-aos="fade-up" data-aos-delay="100">
                                        <div class="card border-0 shadow-sm">
                                            <div class="card-body">
                                                <h5 class="card-title"><i class="bi bi-envelope-fill text-primary me-2"></i>Email</h5>
                                                <p class="card-text"><?php echo $site_links['contact_info']['email']; ?></p>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-6" data-aos="fade-up" data-aos-delay="200">
                                        <div class="card border-0 shadow-sm">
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
    .card {
        transition: transform 0.3s ease, box-shadow 0.3s ease;
    }

    .card:hover {
        transform: translateY(-5px);
        box-shadow: 0 1rem 3rem rgba(0,0,0,.175)!important;
    }

    /* Section transitions */
    .cgu-section {
        transition: opacity 0.3s ease;
    }

    .cgu-section:hover {
        opacity: 1;
    }
</style>

<script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
<script>
    // Initialisation de AOS
    AOS.init({
        duration: 1000,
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
</body>
</html> 