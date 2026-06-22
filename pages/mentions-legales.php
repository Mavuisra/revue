<?php
require_once '../config/links.php';
require_once '../includes/functions.php';
require_once '../includes/header.php';
?>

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
                        <i class="bi bi-file-text me-2"></i>Informations légales
                    </div>
                    <h1 class="display-4 mb-4 fw-bold" style="color: #bfe5bb;">Mentions Légales</h1>
                    <p class="lead mb-0" style="color: #bfe5bb;">Informations légales concernant la revue Congo-Afrique</p>
                </div>
            </div>
            <div class="col-lg-6" data-aos="fade-left">
                <div class="hero-image text-center position-relative p-4">
                    <!-- Fond radial -->
                    <div class="position-absolute top-50 start-50 translate-middle" style="width: 85%; height: 85%; background: radial-gradient(circle, rgba(191, 229, 187, 0.1) 0%, rgba(255,255,255,0) 70%); z-index: -1;"></div>
                    
                    <!-- Image avec bordure en pointillés -->
                    <div class="position-relative img-container overflow-hidden" style="border-radius: 20px; box-shadow: 0 10px 30px rgba(0,0,0,0.1);">
                        <div class="position-absolute top-0 start-0 w-100 h-100" style="border: 2px dashed rgba(191, 229, 187, 0.3); border-radius: 20px; transform: translate(10px, 10px);"></div>
                        <img src="../assets/images/mentions-legales.png" alt="Mentions Légales" class="img-fluid" style="max-width: 400px; border-radius: 18px; transform-style: preserve-3d;" id="hero-image">
                    </div>
                    
                    <!-- Badges flottants -->
                    <div class="position-absolute animate-float" style="top: 20%; right: 5%; background-color: white; padding: 10px; border-radius: 10px; box-shadow: 0 5px 15px rgba(0,0,0,0.1);">
                        <i class="bi bi-building text-success"></i>
                    </div>
                    <div class="position-absolute animate-float delay-1" style="bottom: 20%; left: 5%; background-color: white; padding: 10px; border-radius: 10px; box-shadow: 0 5px 15px rgba(0,0,0,0.1);">
                        <i class="bi bi-file-earmark-text text-primary"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<div class="container py-5">
    <div class="row">
        <div class="col-lg-8 mx-auto">
            <div class="row g-4">
                <!-- Informations légales -->
                <div class="col-12" data-aos="fade-up">
                    <div class="card border-0 shadow-sm rounded-4 hover-card">
                        <div class="card-body p-4">
                            <div class="d-flex align-items-center mb-4">
                                <div class="rounded-circle bg-primary bg-opacity-10 p-3 me-3">
                                    <i class="bi bi-building text-primary fs-4"></i>
                                </div>
                                <h2 class="h4 mb-0">1. Informations légales</h2>
                            </div>
                            <div class="ps-4">
                                <p class="mb-0">
                                    Le site <?php echo SITE_NAME; ?> est édité par :<br>
                                    <strong class="text-primary">Centre d'Etudes Pour l'Action Sociale</strong><br>
                                    <span class="text-muted">
                                        <?php echo $site_links['contact_info']['address']; ?><br>
                                        Email : <?php echo $site_links['contact_info']['email']; ?><br>
                                        Téléphone : <?php echo $site_links['contact_info']['phone']['secretariat']; ?>
                                    </span>
                                </p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Hébergement -->
                <div class="col-12" data-aos="fade-up" data-aos-delay="100">
                    <div class="card border-0 shadow-sm rounded-4 hover-card">
                        <div class="card-body p-4">
                            <div class="d-flex align-items-center mb-4">
                                <div class="rounded-circle bg-primary bg-opacity-10 p-3 me-3">
                                    <i class="bi bi-hdd-rack text-primary fs-4"></i>
                                </div>
                                <h2 class="h4 mb-0">2. Hébergement</h2>
                            </div>
                            <div class="ps-4">
                                <p class="mb-0">
                                    Le site est hébergé par :<br>
                                    <strong class="text-primary">LWS (Ligne Web Services)</strong><br>
                                    <span class="text-muted">
                                        4, rue Galvani<br>
                                        75838 Paris Cedex 17<br>
                                        France<br>
                                        Tél : +33 1 77 62 30 03
                                    </span>
                                </p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Propriété intellectuelle -->
                <div class="col-12" data-aos="fade-up" data-aos-delay="200">
                    <div class="card border-0 shadow-sm rounded-4 hover-card">
                        <div class="card-body p-4">
                            <div class="d-flex align-items-center mb-4">
                                <div class="rounded-circle bg-primary bg-opacity-10 p-3 me-3">
                                    <i class="bi bi-shield-check text-primary fs-4"></i>
                                </div>
                                <h2 class="h4 mb-0">3. Propriété intellectuelle</h2>
                            </div>
                            <div class="ps-4">
                                <p class="mb-0">
                                    L'ensemble du contenu de ce site (textes, images, vidéos, etc.) est protégé par le droit d'auteur. 
                                    Toute reproduction, représentation, modification, publication, transmission, dénaturation, 
                                    totale ou partielle du site ou de son contenu, par quelque procédé que ce soit, et sur quelque 
                                    support que ce soit est interdite sans l'autorisation écrite préalable.
                                </p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Protection des données -->
                <div class="col-12" data-aos="fade-up" data-aos-delay="300">
                    <div class="card border-0 shadow-sm rounded-4 hover-card">
                        <div class="card-body p-4">
                            <div class="d-flex align-items-center mb-4">
                                <div class="rounded-circle bg-primary bg-opacity-10 p-3 me-3">
                                    <i class="bi bi-lock text-primary fs-4"></i>
                                </div>
                                <h2 class="h4 mb-0">4. Protection des données personnelles</h2>
                            </div>
                            <div class="ps-4">
                                <p class="mb-0">
                                    Conformément à la loi "Informatique et Libertés" du 6 janvier 1978 modifiée et au Règlement 
                                    Général sur la Protection des Données (RGPD), vous disposez d'un droit d'accès, de rectification 
                                    et de suppression des données vous concernant. Pour exercer ces droits, vous pouvez nous 
                                    contacter à l'adresse email : <?php echo $site_links['contact_info']['email']; ?>
                                </p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Cookies -->
                <div class="col-12" data-aos="fade-up" data-aos-delay="400">
                    <div class="card border-0 shadow-sm rounded-4 hover-card">
                        <div class="card-body p-4">
                            <div class="d-flex align-items-center mb-4">
                                <div class="rounded-circle bg-primary bg-opacity-10 p-3 me-3">
                                    <i class="bi bi-cookie text-primary fs-4"></i>
                                </div>
                                <h2 class="h4 mb-0">5. Cookies</h2>
                            </div>
                            <div class="ps-4">
                                <p class="mb-0">
                                    Notre site utilise des cookies pour améliorer votre expérience de navigation. En continuant 
                                    à utiliser notre site, vous acceptez l'utilisation de cookies conformément à notre politique 
                                    de confidentialité.
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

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

    /* Text styles */
    .text-muted {
        color: #6c757d !important;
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

<?php require_once '../includes/footer.php'; ?> 