<?php
// Tracking des visites - Congo-Afrique
if (file_exists(__DIR__ . "/admin/includes/visit_tracker.php")) {
    try {
        require_once __DIR__ . "/admin/includes/visit_tracker.php";
        if (isset($pdo)) {
            $tracker = new VisitTracker($pdo);
            $tracker->trackVisit();
        }
    } catch (Exception $e) {
        // Silencieux - ne pas interrompre le chargement de la page
        error_log("Erreur tracking visites : " . $e->getMessage());
    }
}
$pageTitle = "Qui Sommes-Nous";
require_once '../config/links.php';
// OpenGraph specifique a cette page pour miniatures reseaux sociaux
$custom_meta_description = "Découvrez l'histoire, la mission et l'équipe de Congo-Afrique, revue scientifique de référence en RDC et en Afrique.";
$custom_og_image = '/assets/images/team/nzadi.jpeg';
include '../includes/header.php';
?>

<main>
    <section class="hero py-5 position-relative overflow-hidden mt-5">
        <div class="hero-bg-pattern position-absolute top-0 start-0 w-100 h-100 opacity-10" style="background-size: cover; z-index: 1;"></div>
        
        <div class="position-absolute rounded-circle bg-success opacity-10" style="width: 300px; height: 300px; top: -100px; right: -100px; z-index: 1;"></div>
        <div class="position-absolute rounded-circle bg-primary opacity-10" style="width: 200px; height: 200px; bottom: -50px; left: -50px; z-index: 1;"></div>
        
        <div class="container position-relative" style="z-index: 5;">
            <div class="row justify-content-center">
                <div class="col-lg-8 text-center">
                    <div class="hero-content p-4 p-md-5 bg-white bg-opacity-75 rounded-4 shadow-sm" data-aos="fade-up" data-aos-duration="800">
                        <span class="badge bg-ca-primary px-3 py-2 mb-3">Depuis 1961</span>
                        <h1 class="display-4 fw-bold mb-3">
                            <span class="text-dark">Qui Sommes-</span><span class="text-ca-primary">Nous</span>
                        </h1>
                        <p class="lead text-muted mb-4">Découvrez l'histoire et la mission de la revue Congo-Afrique, une référence intellectuelle en RDC depuis plus de 60 ans</p>
                        
                        <div class="d-flex justify-content-center mt-3 mb-2">
                            <div class="divider-custom">
                                <div class="divider-custom-line"></div>
                                <div class="divider-custom-icon"><i class="bi bi-journal-text text-ca-primary"></i></div>
                                <div class="divider-custom-line"></div>
                            </div>
                        </div>
                        
                        <div class="d-flex justify-content-center gap-2 mt-4">
                            <a href="#histoire" class="btn btn-ca-primary px-4 py-2 smooth-scroll">
                                Notre Histoire
                                <i class="bi bi-arrow-down-short ms-1"></i>
                            </a>
                            <a href="/contact" class="btn btn-outline-secondary px-4 py-2">
                                Nous Contacter
                                <i class="bi bi-envelope-fill ms-1"></i>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="py-5">
        <div class="container">
            <div class="row">
                <div class="col-lg-8">
                    <div class="card mb-4 border-0 shadow-sm rounded-4" data-aos="fade-up" data-aos-duration="800" id="histoire">
                        <div class="card-body p-4 p-md-5">
                            <h2 class="card-title h3 mb-4 text-ca-primary fw-bold">Notre Histoire</h2>
                            <p class="lead mb-4">Née en janvier 1961 sous le titre <span class="fst-italic">Documents pour l'Action</span> et éditée initialement par la « Bibliothèque de l'Etoile » des Pères jésuites, la revue est publiée depuis janvier 1965 par le Centre d'Études Pour l'Action Sociale (CEPAS). En janvier 1966, elle devient <span class="fw-bold text-ca-primary">Congo-Afrique</span>, avec les sous-titres Economie – Culture – Vie Sociale, et paraît depuis 10 fois par an sans interruption.</p>
                            <p>Congo-Afrique se définit comme une revue mensuelle d'information et de réflexion sur les grands problèmes du développement intégral et intégré de la RDC et de l'Afrique. Notre objectif est d'informer valablement et objectivement, réfléchir sereinement et honnêtement, pour former et éduquer, et participer avec d'autres à la recherche et à l'étude de ce qui est vrai, bon et juste. Nous sommes l'organe d'expression du CEPAS.</p>
                        </div>
                    </div>

                    <div class="card mb-4 border-0 shadow-sm rounded-4" data-aos="fade-up" data-aos-duration="800" data-aos-delay="200">
                        <div class="card-body p-4 p-md-5">
                            <h2 class="card-title h3 mb-4 text-ca-primary fw-bold">Notre Mission</h2>
                            <p>Notre mission est de :</p>
                            <ul class="list-unstyled mission-list">
                                <li class="mb-3 d-flex align-items-center" data-aos="fade-up" data-aos-delay="300">
                                    <div class="icon-circle bg-ca-primary text-white me-3">
                                        <i class="bi bi-lightbulb"></i>
                                    </div>
                                    <span>Promouvoir la recherche scientifique en Afrique</span>
                                </li>
                                <li class="mb-3 d-flex align-items-center" data-aos="fade-up" data-aos-delay="400">
                                    <div class="icon-circle bg-ca-primary text-white me-3">
                                        <i class="bi bi-people"></i>
                                    </div>
                                    <span>Faciliter le dialogue entre chercheurs et décideurs</span>
                                </li>
                                <li class="mb-3 d-flex align-items-center" data-aos="fade-up" data-aos-delay="500">
                                    <div class="icon-circle bg-ca-primary text-white me-3">
                                        <i class="bi bi-book"></i>
                                    </div>
                                    <span>Contribuer au développement des connaissances sur l'Afrique</span>
                                </li>
                                <li class="mb-3 d-flex align-items-center" data-aos="fade-up" data-aos-delay="600">
                                    <div class="icon-circle bg-ca-primary text-white me-3">
                                        <i class="bi bi-globe"></i>
                                    </div>
                                    <span>Encourager la diversité des perspectives et des approches</span>
                                </li>
                            </ul>
                        </div>
                    </div>

                    <div class="card mb-4 border-0 shadow-sm rounded-4" data-aos="fade-up" data-aos-duration="800" data-aos-delay="300">
                        <div class="card-body p-4 p-md-5">
                            <h2 class="card-title h3 mb-4 text-ca-primary fw-bold">Rédaction, Administration et Secrétariat</h2>
                            <div class="row">
                                <div class="col-md-6 mb-4" data-aos="fade-up" data-aos-delay="400">
                                    <div class="team-card">
                                        <div class="team-img-container">
                                            <img src="../assets/images/team/nzadi.jpeg" class="team-img" alt="Alain NZADI-A-NZADI">
                                            <div class="team-overlay">
                                                <div class="team-socials">
                                                    <a href="#" class="team-social-link"><i class="bi bi-linkedin"></i></a>
                                                    <a href="#" class="team-social-link"><i class="bi bi-envelope"></i></a>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="team-info p-3 text-center">
                                            <h5 class="fw-bold mb-1">Alain NZADI-A-NZADI, S.J.</h5>
                                            <p class="text-ca-primary mb-0">Rédacteur en Chef</p>
                                        </div>
                                    </div>
                                </div>

                                <div class="col-md-6 mb-4" data-aos="fade-up" data-aos-delay="500">
                                    <div class="team-card">
                                        <div class="team-img-container">
                                            <img src="../assets/images/team/germain.png" class="team-img" alt="Germain KAMBALE">
                                            <div class="team-overlay">
                                                <div class="team-socials">
                                                    <a href="#" class="team-social-link"><i class="bi bi-linkedin"></i></a>
                                                    <a href="#" class="team-social-link"><i class="bi bi-envelope"></i></a>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="team-info p-3 text-center">
                                            <h5 class="fw-bold mb-1">Germain KAMBALE MAKWERA, S.J.</h5>
                                            <p class="text-ca-primary mb-0">Rédacteur en Chef adjoint</p>
                                        </div>
                                    </div>
                                </div>

                                <div class="col-md-4 mb-4" data-aos="fade-up" data-aos-delay="600">
                                    <div class="team-card">
                                        <div class="team-img-container">
                                            <img src="../assets/images/team/venant.png" class="team-img" alt="Venant TEKILA">
                                            <div class="team-overlay">
                                                <div class="team-socials">
                                                    <a href="#" class="team-social-link"><i class="bi bi-linkedin"></i></a>
                                                    <a href="#" class="team-social-link"><i class="bi bi-envelope"></i></a>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="team-info p-3 text-center">
                                            <h5 class="fw-bold mb-1">Venant TEKILA KAPAMBA-ZAY</h5>
                                            <p class="text-ca-primary mb-0">Assistant à la Rédaction</p>
                                        </div>
                                    </div>
                                </div>

                                <div class="col-md-4 mb-4" data-aos="fade-up" data-aos-delay="700">
                                    <div class="team-card">
                                        <div class="team-img-container">
                                            <img src="../assets/images/team/gina.png" class="team-img" alt="Gina INDIANG">
                                            <div class="team-overlay">
                                                <div class="team-socials">
                                                    <a href="#" class="team-social-link"><i class="bi bi-linkedin"></i></a>
                                                    <a href="#" class="team-social-link"><i class="bi bi-envelope"></i></a>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="team-info p-3 text-center">
                                            <h5 class="fw-bold mb-1">Gina INDIANG BILONGO</h5>
                                            <p class="text-ca-primary mb-0">Secrétaire et Infographe</p>
                                        </div>
                                    </div>
                                </div>

                                <div class="col-md-4 mb-4" data-aos="fade-up" data-aos-delay="800">
                                    <div class="team-card">
                                        <div class="team-img-container">
                                            <img src="../assets/images/team/triciana.png" class="team-img" alt="Tricianna TSHISHIMBI">
                                            <div class="team-overlay">
                                                <div class="team-socials">
                                                    <a href="#" class="team-social-link"><i class="bi bi-linkedin"></i></a>
                                                    <a href="#" class="team-social-link"><i class="bi bi-envelope"></i></a>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="team-info p-3 text-center">
                                            <h5 class="fw-bold mb-1">Tricianna TSHISHIMBI NGALULA</h5>
                                            <p class="text-ca-primary mb-0">Marketing et Diffusion</p>
                                        </div>
                                    </div>
                                </div>

                                <div class="col-md-4 mb-4" data-aos="fade-up" data-aos-delay="900">
                                    <div class="team-card">
                                        <div class="team-img-container">
                                            <img src="../assets/images/team/josue.jpg" class="team-img" alt="Josué LUYEYE">
                                            <div class="team-overlay">
                                                <div class="team-socials">
                                                    <a href="#" class="team-social-link"><i class="bi bi-linkedin"></i></a>
                                                    <a href="#" class="team-social-link"><i class="bi bi-envelope"></i></a>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="team-info p-3 text-center">
                                            <h5 class="fw-bold mb-1">Josué LUYEYE LUMFUANKENDA</h5>
                                            <p class="text-ca-primary mb-0">IT Manager et Infographe</p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="card mb-4 border-0 shadow-sm rounded-4" data-aos="fade-up" data-aos-duration="800" data-aos-delay="400">
                        <div class="card-body p-4 p-md-5">
                            <h2 class="card-title h3 mb-4 text-ca-primary fw-bold">Conseil de Rédaction</h2>
                            <div class="row">
                                <div class="col-md-6">
                                    <ul class="list-unstyled council-list">
                                        <li class="mb-2"><i class="bi bi-person-circle text-ca-primary me-2"></i> Alphonse NTUMBA LUABA LUMU <img src="../assets/icons/honor-badge-membre.png" alt="Membre du Conseil de Rédaction" style="width:22px;height:22px;vertical-align:middle;margin-left:6px;"></li>
                                        <li class="mb-2"><i class="bi bi-person-circle text-ca-primary me-2"></i> André YOKA LYE MUDABA <img src="../assets/icons/honor-badge-membre.png" alt="Membre du Conseil de Rédaction" style="width:22px;height:22px;vertical-align:middle;margin-left:6px;"></li>
                                        <li class="mb-2"><i class="bi bi-person-circle text-ca-primary me-2"></i> Augustin MBANGALA MAPAPA <img src="../assets/icons/honor-badge-membre.png" alt="Membre du Conseil de Rédaction" style="width:22px;height:22px;vertical-align:middle;margin-left:6px;"></li>
                                        <li class="mb-2"><i class="bi bi-person-circle text-ca-primary me-2"></i> Bernard LUTUTALA MUMPASI <img src="../assets/icons/honor-badge-membre.png" alt="Membre du Conseil de Rédaction" style="width:22px;height:22px;vertical-align:middle;margin-left:6px;"></li>
                                        <li class="mb-2"><i class="bi bi-person-circle text-ca-primary me-2"></i> Bertin MAKOLO MUSWASWA <img src="../assets/icons/honor-badge-membre.png" alt="Membre du Conseil de Rédaction" style="width:22px;height:22px;vertical-align:middle;margin-left:6px;"></li>
                                        <li class="mb-2"><i class="bi bi-person-circle text-ca-primary me-2"></i> Crispin MPULULU, S.J. <img src="../assets/icons/honor-badge-membre.png" alt="Membre du Conseil de Rédaction" style="width:22px;height:22px;vertical-align:middle;margin-left:6px;"></li>
                                        <li class="mb-2"><i class="bi bi-person-circle text-ca-primary me-2"></i> Daniel MUKOKO SAMBA <img src="../assets/icons/honor-badge-membre.png" alt="Membre du Conseil de Rédaction" style="width:22px;height:22px;vertical-align:middle;margin-left:6px;"></li>
                                        <li class="mb-2"><i class="bi bi-person-circle text-ca-primary me-2"></i> Elie P. NGOMA-BINDA <img src="../assets/icons/honor-badge-membre.png" alt="Membre du Conseil de Rédaction" style="width:22px;height:22px;vertical-align:middle;margin-left:6px;"></li>
                                        <li class="mb-2"><i class="bi bi-person-circle text-ca-primary me-2"></i> Emmanuel BUEYA BU MAKAYA, S.J. <img src="../assets/icons/honor-badge-membre.png" alt="Membre du Conseil de Rédaction" style="width:22px;height:22px;vertical-align:middle;margin-left:6px;"></li>
                                        <li class="mb-2"><i class="bi bi-person-circle text-ca-primary me-2"></i> François KABUYA KALALA <img src="../assets/icons/honor-badge-membre.png" alt="Membre du Conseil de Rédaction" style="width:22px;height:22px;vertical-align:middle;margin-left:6px;"></li>
                                        <li class="mb-2"><i class="bi bi-person-circle text-ca-primary me-2"></i> Fredrick OGENGA <img src="../assets/icons/honor-badge-membre.png" alt="Membre du Conseil de Rédaction" style="width:22px;height:22px;vertical-align:middle;margin-left:6px;"></li>
                                        <li class="mb-2"><i class="bi bi-person-circle text-ca-primary me-2"></i> Ghislain TSHIKENDWA, S.J. <img src="../assets/icons/honor-badge-membre.png" alt="Membre du Conseil de Rédaction" style="width:22px;height:22px;vertical-align:middle;margin-left:6px;"></li>
                                    </ul>
                                </div>
                                <div class="col-md-6">
                                    <ul class="list-unstyled council-list">
                                        <li class="mb-2"><i class="bi bi-person-circle text-ca-primary me-2"></i> Jean-Claude MASHINI D.M. <img src="../assets/icons/honor-badge-membre.png" alt="Membre du Conseil de Rédaction" style="width:22px;height:22px;vertical-align:middle;margin-left:6px;"></li>
                                        <li class="mb-2"><i class="bi bi-person-circle text-ca-primary me-2"></i> Luka LUSALA LU NE NKUKA, S.J. <img src="../assets/icons/honor-badge-membre.png" alt="Membre du Conseil de Rédaction" style="width:22px;height:22px;vertical-align:middle;margin-left:6px;"></li>
                                        <li class="mb-2"><i class="bi bi-person-circle text-ca-primary me-2"></i> Marie-Madeleine KALALA <img src="../assets/icons/honor-badge-membre.png" alt="Membre du Conseil de Rédaction" style="width:22px;height:22px;vertical-align:middle;margin-left:6px;"></li>
                                        <li class="mb-2"><i class="bi bi-person-circle text-ca-primary me-2"></i> Noël OBOTELA RASHIDI <img src="../assets/icons/honor-badge-membre.png" alt="Membre du Conseil de Rédaction" style="width:22px;height:22px;vertical-align:middle;margin-left:6px;"></li>
                                        <li class="mb-2"><i class="bi bi-person-circle text-ca-primary me-2"></i> Paulin MANWELO, S.J. <img src="../assets/icons/honor-badge-membre.png" alt="Membre du Conseil de Rédaction" style="width:22px;height:22px;vertical-align:middle;margin-left:6px;"></li>
                                        <li class="mb-2"><i class="bi bi-person-circle text-ca-primary me-2"></i> Rigobert MINANI BIHUZO, S.J. <img src="../assets/icons/honor-badge-membre.png" alt="Membre du Conseil de Rédaction" style="width:22px;height:22px;vertical-align:middle;margin-left:6px;"></li>
                                        <li class="mb-2"><i class="bi bi-person-circle text-ca-primary me-2"></i> Rufin MFITZSCHE MIKA <img src="../assets/icons/honor-badge-membre.png" alt="Membre du Conseil de Rédaction" style="width:22px;height:22px;vertical-align:middle;margin-left:6px;"></li>
                                        <li class="mb-2"><i class="bi bi-person-circle text-ca-primary me-2"></i> Yves ALONI MUKOKO <img src="../assets/icons/honor-badge-membre.png" alt="Membre du Conseil de Rédaction" style="width:22px;height:22px;vertical-align:middle;margin-left:6px;"></li>
                                    </ul>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-lg-4">
                    <div class="card border-0 shadow-sm rounded-4 mb-4 sticky-lg-top impact-card" style="top: 100px;" data-aos="fade-left" data-aos-duration="800">
                        <div class="card-body p-4">
                            <h3 class="card-title h5 mb-4 text-ca-primary fw-bold">
                                <i class="bi bi-graph-up-arrow me-2"></i>Notre Impact
                            </h3>
                            
                            <div class="impact-stats">
                                <div class="impact-item" data-aos="zoom-in" data-aos-delay="200">
                                    <div class="impact-icon-container">
                                        <div class="impact-icon-bg"></div>
                                        <i class="bi bi-calendar-check impact-icon"></i>
                                    </div>
                                    <div class="impact-counter-container">
                                        <span class="impact-counter" data-target="60">61</span><span class="impact-suffix">+</span>
                                    </div>
                                    <div class="impact-label">Années d'existence</div>
                                </div>
                                
                                <div class="impact-item" data-aos="zoom-in" data-aos-delay="400">
                                    <div class="impact-icon-container">
                                        <div class="impact-icon-bg"></div>
                                        <i class="bi bi-journal-text impact-icon"></i>
                                    </div>
                                    <div class="impact-counter-container">
                                        <span class="impact-counter" data-target="500">5000</span><span class="impact-suffix">+</span>
                                    </div>
                                    <div class="impact-label">Articles publiés</div>
                                </div>
                                
                                <div class="impact-item" data-aos="zoom-in" data-aos-delay="600">
                                    <div class="impact-icon-container">
                                        <div class="impact-icon-bg"></div>
                                        <i class="bi bi-people impact-icon"></i>
                                    </div>
                                    <div class="impact-counter-container">
                                        <span class="impact-counter" data-target="100">1000</span><span class="impact-suffix">+</span>
                                    </div>
                                    <div class="impact-label">Auteurs</div>
                                </div>
                                
                                <div class="impact-item" data-aos="zoom-in" data-aos-delay="800">
                                    <div class="impact-icon-container">
                                        <div class="impact-icon-bg"></div>
                                        <i class="bi bi-eye impact-icon"></i>
                                    </div>
                                    <div class="impact-counter-container">
                                        <span class="impact-counter" data-target="50000">100000</span><span class="impact-suffix">+</span>
                                    </div>
                                    <div class="impact-label">Lecteurs</div>
                                </div>
                            </div>
                            
                            <div class="progress mt-4" style="height: 8px;" data-aos="fade-right" data-aos-delay="1000">
                                <div class="progress-bar bg-ca-primary progress-bar-striped progress-bar-animated" role="progressbar" style="width: 75%"></div>
                            </div>
                            <div class="text-center mt-2 small text-muted" data-aos="fade-up" data-aos-delay="1000">
                                Croissance continue depuis 1961
                            </div>
                        </div>
                    </div>

                    <!-- Séparateur pour plus d'espace entre les deux blocs -->
                    <div class="d-flex justify-content-center my-5">
                        <div class="divider-custom">
                            <div class="divider-custom-line"></div>
                            <div class="divider-custom-icon"><i class="bi bi-circle-fill text-ca-primary"></i></div>
                            <div class="divider-custom-line"></div>
                        </div>
                    </div>

                    <div class="card border-0 shadow-sm rounded-4 mb-5" data-aos="fade-left" data-aos-duration="800" data-aos-delay="200">
                        <div class="card-body p-4">
                            <h3 class="card-title h5 mb-4 text-ca-primary fw-bold">Nous Contacter</h3>
                            <ul class="list-unstyled contact-list">
                                <li class="mb-3 d-flex align-items-start">
                                    <div class="icon-circle bg-ca-primary text-white me-3 flex-shrink-0">
                                        <i class="bi bi-geo-alt"></i>
                                    </div>
                                    <span class="pt-1"><?php echo $site_links['contact_info']['address']; ?></span>
                                </li>
                                <li class="mb-3 d-flex align-items-start">
                                    <div class="icon-circle bg-ca-primary text-white me-3 flex-shrink-0">
                                        <i class="bi bi-envelope"></i>
                                    </div>
                                    <span class="pt-1"><?php echo $site_links['contact_info']['email']; ?></span>
                                </li>
                                <li class="mb-3 d-flex align-items-start">
                                    <div class="icon-circle bg-ca-primary text-white me-3 flex-shrink-0">
                                        <i class="bi bi-telephone"></i>
                                    </div>
                                    <div class="pt-1">
                                        <div>Secrétariat: <?php echo $site_links['contact_info']['phone']['secretariat']; ?></div>
                                        <div>Marketing: <?php echo $site_links['contact_info']['phone']['marketing']; ?></div>
                                    </div>
                                </li>
                            </ul>

                            <div class="mt-4">
                                <h4 class="h6 mb-3 text-ca-primary fw-bold">Suivez-nous</h4>
                                <div class="social-links d-flex gap-3 flex-wrap">
                                    <?php foreach ($site_links['social'] as $social): ?>
                                    <a href="<?php echo $social['url']; ?>" class="social-link bg-light" title="<?php echo $social['title']; ?>" target="_blank" rel="noopener">
                                        <i class="bi <?php echo $social['icon']; ?>"></i>
                                    </a>
                                    <?php endforeach; ?>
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
/* Couleurs Congo-Afrique */
.text-ca-primary {
    color: #009d3d !important;
}

.bg-ca-primary {
    background-color: #009d3d !important;
}

/* Divider custom */
.divider-custom {
    width: 100%;
    max-width: 150px;
    display: flex;
    justify-content: center;
    align-items: center;
}

.divider-custom-line {
    width: 100%;
    max-width: 45px;
    height: 2px;
    background-color: #009d3d;
    border-radius: 2px;
}

.divider-custom-icon {
    font-size: 1.5rem;
    margin: 0 12px;
}

/* Card styles */
.card {
    transition: transform 0.3s ease, box-shadow 0.3s ease;
}

.card:hover {
    transform: translateY(-5px);
    box-shadow: 0 15px 30px rgba(0,0,0,0.1) !important;
}

/* Team cards styles */
.team-card {
    border-radius: 8px;
    overflow: hidden;
    box-shadow: 0 5px 15px rgba(0,0,0,0.1);
    transition: all 0.3s ease;
    height: 100%;
}

.team-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 15px 30px rgba(0,0,0,0.15);
}

.team-img-container {
    position: relative;
    overflow: hidden;
}

.team-img {
    width: 100%;
    aspect-ratio: 1;
    object-fit: cover;
    transition: all 0.5s ease;
}

.team-card:hover .team-img {
    transform: scale(1.1);
}

.team-overlay {
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(0, 157, 61, 0.7);
    display: flex;
    align-items: center;
    justify-content: center;
    opacity: 0;
    transition: all 0.3s ease;
}

.team-card:hover .team-overlay {
    opacity: 1;
}

.team-socials {
    display: flex;
    gap: 10px;
}

.team-social-link {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    background: white;
    display: flex;
    align-items: center;
    justify-content: center;
    color: #009d3d;
    font-size: 1.25rem;
    transition: all 0.3s ease;
    transform: translateY(20px);
    opacity: 0;
}

.team-card:hover .team-social-link {
    transform: translateY(0);
    opacity: 1;
}

.team-card:hover .team-social-link:nth-child(2) {
    transition-delay: 0.1s;
}

.team-social-link:hover {
    background: #009d3d;
    color: white;
}

/* Mission list styles */
.mission-list li {
    transition: all 0.3s ease;
}

.mission-list li:hover {
    transform: translateX(5px);
}

.icon-circle {
    width: 40px;
    height: 40px;
    min-width: 40px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: all 0.3s ease;
}

.icon-circle i {
    font-size: 1rem;
    line-height: 1;
}

.mission-list li:hover .icon-circle {
    transform: scale(1.2);
}

/* Council list styles */
.council-list li {
    transition: all 0.3s ease;
    padding: 5px 0;
}

.council-list li:hover {
    transform: translateX(5px);
    color: #009d3d;
}

/* Statistiques */
.stat-circle {
    width: 80px;
    height: 80px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: all 0.3s ease;
    border: 2px solid #009d3d;
}

.stat-item:hover .stat-circle {
    transform: scale(1.1);
    background-color: #f0f9f2;
}

.stat-item {
    transition: all 0.3s ease;
}

.stat-item:hover {
    transform: translateY(-5px);
}

/* Contact list */
.contact-list li {
    transition: all 0.3s ease;
    margin-bottom: 1rem;
}

.contact-list li:hover {
    transform: translateX(5px);
}

.contact-list li:hover .icon-circle {
    transform: scale(1.1);
    box-shadow: 0 0 10px rgba(0, 157, 61, 0.3);
}

/* Social links */
.social-link {
    width: 40px;
    height: 40px;
    min-width: 40px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    color: #009d3d;
    font-size: 1.25rem;
    transition: all 0.3s ease;
    background-color: #f8f9fa;
    border: 1px solid rgba(0, 157, 61, 0.2);
    text-decoration: none;
}

.social-link i {
    line-height: 1;
    font-size: 1.1rem;
}

.social-link:hover {
    background: #009d3d;
    color: white;
    transform: translateY(-5px);
    box-shadow: 0 5px 15px rgba(0, 157, 61, 0.2);
}

/* Styles pour le bloc d'impact */
.impact-card {
    overflow: hidden;
    position: relative;
}

.impact-card::before {
    content: '';
    position: absolute;
    width: 150px;
    height: 150px;
    background: radial-gradient(rgba(0, 157, 61, 0.1), transparent 70%);
    border-radius: 50%;
    top: -50px;
    right: -50px;
    z-index: 0;
}

.impact-card::after {
    content: '';
    position: absolute;
    width: 100px;
    height: 100px;
    background: radial-gradient(rgba(0, 157, 61, 0.1), transparent 70%);
    border-radius: 50%;
    bottom: -30px;
    left: -30px;
    z-index: 0;
}

.impact-stats {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 1.5rem;
    margin-bottom: 1rem;
}

.impact-item {
    display: flex;
    flex-direction: column;
    align-items: center;
    position: relative;
    transition: all 0.3s ease;
}

.impact-item:hover {
    transform: translateY(-5px);
}

.impact-icon-container {
    position: relative;
    width: 60px;
    height: 60px;
    display: flex;
    align-items: center;
    justify-content: center;
    margin-bottom: 0.5rem;
}

.impact-icon-bg {
    position: absolute;
    width: 100%;
    height: 100%;
    background-color: rgba(0, 157, 61, 0.1);
    border-radius: 50%;
    transform: scale(0.8);
    transition: all 0.3s ease;
}

.impact-item:hover .impact-icon-bg {
    transform: scale(1);
    background-color: rgba(0, 157, 61, 0.2);
}

.impact-icon {
    font-size: 1.5rem;
    color: #009d3d;
    z-index: 1;
    transition: all 0.3s ease;
}

.impact-item:hover .impact-icon {
    transform: scale(1.2);
}

.impact-counter-container {
    display: flex;
    align-items: baseline;
    margin-bottom: 0.25rem;
}

.impact-counter {
    font-size: 2rem;
    font-weight: 700;
    color: #009d3d;
    transition: all 0.3s ease;
}

.impact-suffix {
    font-size: 1.5rem;
    font-weight: 700;
    color: #009d3d;
    margin-left: 2px;
}

.impact-item:hover .impact-counter,
.impact-item:hover .impact-suffix {
    text-shadow: 0 0 10px rgba(0, 157, 61, 0.3);
}

.impact-label {
    font-size: 0.875rem;
    color: #6c757d;
    text-align: center;
    transition: all 0.3s ease;
}

.impact-item:hover .impact-label {
    color: #343a40;
}

/* Styles pour la section héro */
.hero {
    min-height: 60vh;
    display: flex;
    align-items: center;
    position: relative;
}

.hero-content {
    backdrop-filter: blur(5px);
    transition: transform 0.3s ease, box-shadow 0.3s ease;
    position: relative;
    z-index: 10;
}

.hero-content:hover {
    transform: translateY(-5px);
    box-shadow: 0 15px 30px rgba(0,0,0,0.1) !important;
}

/* Style pour le défilement fluide */
.smooth-scroll {
    position: relative;
    z-index: 15;
}

html {
    scroll-behavior: smooth;
}

/* Animation pour les boutons de la section héro */
.hero .btn {
    transition: all 0.3s ease;
    position: relative;
    overflow: hidden;
}

.hero .btn::after {
    content: '';
    position: absolute;
    width: 0;
    height: 100%;
    top: 0;
    left: 0;
    background-color: rgba(255, 255, 255, 0.1);
    transition: width 0.3s ease;
}

.hero .btn:hover::after {
    width: 100%;
}

.hero .btn:hover {
    transform: translateY(-3px);
    box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
}

.hero .btn i {
    transition: transform 0.3s ease;
}

.hero .btn:hover i {
    transform: translateY(2px);
}

/* Style pour les badges du conseil de rédaction */
img[src="../assets/icons/honor-badge-membre.png"] {
    width: 18px !important;
    height: 18px !important;
    vertical-align: middle;
    margin-left: 5px;
}
</style>

<script>
    // Initialisation AOS
    AOS.init({
        once: true,
        duration: 800,
        easing: 'ease-in-out'
    });
    
    // Fonction pour animer les compteurs
    const animateCounters = () => {
        const counters = document.querySelectorAll('.impact-counter');
        const speed = 200;
        
        counters.forEach(counter => {
            const target = +counter.getAttribute('data-target');
            const initialValue = parseInt(counter.textContent) || 0;
            const isLargeNumber = target > 1000;
            
            // Ne rien faire si la valeur initiale est déjà supérieure à la cible
            if (initialValue >= target) {
                return;
            }
            
            // Calculer le bon incrément
            const increment = isLargeNumber ? Math.ceil((target - initialValue) / speed) * 5 : Math.ceil((target - initialValue) / speed);
            
            let count = initialValue;
            const updateCount = () => {
                if (count < target) {
                    count += increment;
                    if (count > target) count = target;
                    
                    if (isLargeNumber && count >= 1000) {
                        counter.innerText = (count / 1000).toFixed(1) + 'k';
                        if (count === target) counter.innerText = (count / 1000) + 'k';
                    } else {
                        counter.innerText = count;
                    }
                    
                    setTimeout(updateCount, 30);
                }
            };
            
            updateCount();
        });
    };
    
    // Observer pour déclencher l'animation quand le bloc est visible
    const impactCard = document.querySelector('.impact-card');
    
    if (impactCard) {
        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    animateCounters();
                    observer.unobserve(entry.target);
                }
            });
        }, { threshold: 0.5 });
        
        observer.observe(impactCard);
    }
    
    // Défilement fluide pour les ancres
    document.querySelectorAll('.smooth-scroll').forEach(anchor => {
        anchor.addEventListener('click', function(e) {
            e.preventDefault();
            
            const targetId = this.getAttribute('href');
            const targetElement = document.querySelector(targetId);
            
            if (targetElement) {
                window.scrollTo({
                    top: targetElement.offsetTop - 100,
                    behavior: 'smooth'
                });
            }
        });
    });
    
    // Correction des problèmes de clics
    document.addEventListener('DOMContentLoaded', function() {
        // Corriger les éléments décoratifs
        var decorElements = document.querySelectorAll('.hero-bg-pattern, .position-absolute.rounded-circle');
        decorElements.forEach(function(el) {
            el.style.pointerEvents = 'none';
        });
        
        // Augmenter le z-index des boutons
        var buttons = document.querySelectorAll('.hero .btn');
        buttons.forEach(function(btn) {
            btn.style.zIndex = '50';
            btn.style.position = 'relative';
        });
    });
</script>

<?php include '../includes/footer.php'; ?> 