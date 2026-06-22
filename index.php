<?php
require_once 'includes/functions.php';
require_once __DIR__ . '/config/database.php';

// Tracking des visites - Congo-Afrique (après initialisation de $pdo)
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

// Système automatique de recommandations d'articles
// S'exécute automatiquement tous les lundis entre 9h et 10h
if (file_exists(__DIR__ . "/admin/auto_recommendations.php")) {
    try {
        // Vérifier si c'est le bon moment (tous les lundis 9h-10h)
        $currentDay = date('N'); // 1 = Lundi
        $currentHour = date('G'); // Heure 0-23
        $currentMinute = date('i'); // Minute 0-59

        // Exécuter seulement le lundi entre 9h et 10h, et seulement à la minute 0, 15, 30, 45
        // pour éviter les exécutions multiples
        if ($currentDay == 1 && $currentHour >= 9 && $currentHour < 10 && in_array($currentMinute, [0, 15, 30, 45])) {
            // Vérifier si déjà exécuté cette semaine (via fichier temporaire)
            $tempFile = sys_get_temp_dir() . '/congoafrique_auto_recommendations_' . date('Y_W'); // Année_Semaine

            if (!file_exists($tempFile)) {
                // Marquer comme exécuté cette semaine
                file_put_contents($tempFile, date('Y-m-d H:i:s'));

                // Exécuter le système automatique en arrière-plan
                $cmd = "php " . __DIR__ . "/admin/auto_recommendations.php > /dev/null 2>&1 &";
                if (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') {
                    // Windows
                    $cmd = "start /B php " . __DIR__ . "\\admin\\auto_recommendations.php > nul 2>&1";
                }

                exec($cmd);

                error_log("Système automatique de recommandations déclenché: " . date('Y-m-d H:i:s'));
            }
        }
    } catch (Exception $e) {
        // Silencieux - ne pas interrompre le chargement de la page
        error_log("Erreur système automatique recommandations : " . $e->getMessage());
    }
}

// Vérifier que $pdo est défini
if (!isset($pdo)) {
    die("Erreur : La connexion à la base de données n'a pas pu être établie.");
}

$pageTitle = "Accueil";
include 'includes/header.php';
include 'includes/auth.php';

// Configuration de la locale française
setlocale(LC_TIME, 'fr_FR.UTF8', 'fr.UTF8', 'fr_FR.UTF-8', 'fr.UTF-8');

// Récupérer les derniers articles publiés
$sql = "SELECT id, title, author_name, abstract, category, citation_publication_date, 
        (SELECT COUNT(*) FROM article_submissions WHERE author_name = a.author_name AND status = 'published') as publication_count
        FROM article_submissions a
        WHERE status = 'published' 
        ORDER BY citation_publication_date DESC 
        LIMIT 6";
$stmt = $pdo->prepare($sql);
$stmt->execute();
$latest_articles = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fonctions pour les initiales et couleurs des auteurs (reprises de la page auteurs.php)
function getInitials($name) {
    $words = explode(' ', $name);
    $initials = '';
    foreach ($words as $word) {
        if (!empty($word[0])) {
            $initials .= strtoupper($word[0]);
        }
    }
    // Limiter à 2 caractères maximum pour uniformité
    return substr($initials, 0, 2);
}

function getColorFromName($name) {
    $colors = [
        '#009d3d', // Vert Congo-Afrique
        '#3498db', // Bleu
        '#9b59b6', // Violet
        '#e74c3c', // Rouge
        '#f39c12', // Orange
        '#1abc9c', // Turquoise
        '#2ecc71', // Vert
        '#34495e', // Bleu foncé
        '#16a085', // Vert foncé
        '#d35400'  // Orange foncé
    ];
    
    // Générer un index basé sur la somme des caractères ASCII du nom
    $sum = 0;
    for ($i = 0; $i < strlen($name); $i++) {
        $sum += ord($name[$i]);
    }
    
    return $colors[$sum % count($colors)];
}

// Récupérer les auteurs distincts avec leur photo et nombre d'articles publiés (requête améliorée)
$auteurs_sql = "SELECT 
    a.author_name,
    (SELECT author_photo FROM article_submissions 
     WHERE author_name = a.author_name 
     AND author_photo IS NOT NULL AND author_photo != ''
     ORDER BY citation_publication_date DESC LIMIT 1) as author_photo,
    COUNT(*) as nb_articles
FROM article_submissions a
WHERE a.status = 'published' 
GROUP BY a.author_name
ORDER BY nb_articles DESC
LIMIT 10";
$auteurs_stmt = $pdo->prepare($auteurs_sql);
$auteurs_stmt->execute();
$auteurs = $auteurs_stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!-- Contenu spécifique de la page -->
<main class="p-0 m-0">
    <!-- Section Hero -->
    <section class="hero py-5 bg-primary text-white min-vh-100 d-flex align-items-center">
        <!-- Supprimez ou modifiez cette div si elle existe -->
        <!-- <div class="position-absolute top-0 start-0 w-100 h-100 z-1"> -->
        <!--    <div class="hero-bg"></div> -->
        <!-- </div> -->
        
        <div class="container position-relative">
            <div class="row align-items-center">
                <div class="col-lg-6">
                    <div class="hero-content">
                        <h1 class="display-3 fw-bold mb-4 lh-sm text-white" data-aos="fade-right" data-aos-duration="1000">La revue de référence sur le développement de l'Afrique</h1>
                        <p class="lead mb-5 fs-4" data-aos="fade-right" data-aos-delay="200">Découvrez plus de 60 ans d'analyses approfondies sur l'économie, la politique, la vie sociale et la culture en RDC et en Afrique.</p>
                        <div class="hero-cta-buttons mb-5 d-flex flex-column flex-sm-row align-items-stretch align-items-sm-center gap-3 gap-sm-4" data-aos="fade-right" data-aos-delay="400">
                            <a href="/membre/abonnement" class="btn btn-ca-primary btn-lg px-5 py-3 fw-semibold d-inline-flex align-items-center justify-content-center">
                                <i class="bi bi-arrow-right-short fs-4 me-2 align-middle"></i>
                                S'abonner maintenant
                            </a>
                            <a href="/archives" class="btn btn-ca-secondary btn-lg px-5 py-3 fw-semibold d-inline-flex align-items-center justify-content-center">
                                <i class="bi bi-journal-text fs-5 me-2 align-middle"></i>
                                Explorer les archives
                            </a>
                        </div>
                        
                        <div class="d-flex flex-column flex-md-row gap-3 gap-md-5" data-aos="fade-right" data-aos-delay="600">
                            <div class="d-flex align-items-center">
                                <i class="bi bi-journal-text text-light fs-2 me-3"></i>
                                <div>
                                    <h4 class="h5 mb-1 text-white">10 numéros</h4>
                                    <p class="small text-light-50 mb-0">par an</p>
                                </div>
                            </div>
                            <div class="d-flex align-items-center">
                                <i class="bi bi-people text-light fs-2 me-3"></i>
                                <div>
                                    <h4 class="h5 mb-1 text-white">Des milliers</h4>
                                    <p class="small text-light-50 mb-0">de lecteurs</p>
                                </div>
                            </div>
                            <div class="d-flex align-items-center">
                                <i class="bi bi-book text-light fs-2 me-3"></i>
                                <div>
                                    <h4 class="h5 mb-1 text-white">+600 éditions</h4>
                                    <p class="small text-light-50 mb-0">publiées</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-lg-6">
                    <div class="hero-image" data-aos="fade-left" data-aos-duration="1000">
                        <div class="image-container">
                            <div id="heroCarousel" class="carousel slide" data-bs-ride="carousel">
                                <div class="carousel-indicators">
                                    <button type="button" data-bs-target="#heroCarousel" data-bs-slide-to="0" class="active"></button>
                                    <button type="button" data-bs-target="#heroCarousel" data-bs-slide-to="1"></button>
                                    <button type="button" data-bs-target="#heroCarousel" data-bs-slide-to="2"></button>
                                </div>
                                <div class="carousel-inner rounded-4 shadow-lg">
                                    <div class="carousel-item active">
                                        <img src="assets/images/magazine-preview.jpg" class="d-block w-100" alt="Congo-Afrique Magazine 1">
                                    </div>
                                    <div class="carousel-item">
                                        <img src="assets/images/magazine-preview-2.jpg" class="d-block w-100" alt="Congo-Afrique Magazine 2">
                                    </div>
                                    <div class="carousel-item">
                                        <img src="assets/images/magazine-preview-3.jpg" class="d-block w-100" alt="Congo-Afrique Magazine 3">
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="text-center mt-4">
                <p class="mb-0 text-muted">
                    Professeur Luc Mubiala Mutoy, lecteur fidèle et auteur de référence de la revue Congo-Afrique.
                </p>
            </div>
        </div>
    </section>

    <!-- Section Publicité pour les Auteurs -->
    <section class="author-cta py-5 bg-light">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-lg-6">
                    <div class="author-content pe-lg-4" data-aos="fade-right" data-aos-duration="800">
                        <h2 class="display-5 fw-bold mb-4 text-ca-primary">Publiez avec Congo-Afrique</h2>
                        <p class="lead mb-4 text-muted">Rejoignez notre communauté d'auteurs et partagez vos recherches avec un public international. Nous valorisons l'excellence académique et la rigueur scientifique.</p>
                        <ul class="list-unstyled mb-4">
                            <li class="mb-2"><i class="bi bi-check-circle-fill text-ca-primary me-2"></i> Processus éditorial transparent et rigoureux</li>
                            <li class="mb-2"><i class="bi bi-check-circle-fill text-ca-primary me-2"></i> Diffusion internationale de vos travaux</li>
                        </ul>
                        <div class="d-flex flex-column flex-md-row gap-3" data-aos="fade-up" data-aos-delay="200">
                            <a href="/soumettre-article" class="btn btn-ca-primary btn-lg px-4 py-3">
                                <i class="bi bi-pencil-square me-2"></i>
                                Soumettre un article
                            </a>
                            <a href="/protocole-redaction" class="btn btn-ca-secondary btn-lg px-4 py-3">
                                <i class="bi bi-book me-2"></i>
                                Guide de rédaction
                            </a>
                        </div>
                    </div>
                </div>
                <div class="col-lg-6">
                    <div class="position-relative" data-aos="fade-left" data-aos-duration="800">
                        <img src="assets/images/Publiez avec Congo-Afrique.png" alt="Publiez avec Congo-Afrique" class="img-fluid rounded-4 shadow-lg">
                        <div class="author-quote position-absolute bottom-0 end-0 bg-white p-4 rounded-4 shadow m-4 mb-0 me-0" style="max-width: 300px;">
                            <p class="fst-italic mb-2">"Publiez dans une revue reconnue pour sa contribution au développement intellectuel africain depuis plus de 60 ans."</p>
                            <p class="text-end mb-0"><strong>Comité éditorial</strong></p>
                        </div>
                    </div>
                </div>
            </div>
            
        </div>
    </section>

    <!-- Section Bref historique -->
    <section class="historical-section">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-md-10">
                    <h2 class="text-center" data-aos="fade-up">Bref historique</h2>
                    <p class="text-center" data-aos="fade-up" data-aos-delay="200">
                        Fondée en janvier 1961 sous le nom de « Documents pour l'Action », la revue Congo-Afrique est, depuis janvier 1965, l'organe d'expression du Centre d'Études pour l'Action Sociale. Congo-Afrique est une revue scientifique qui paraît dix fois l'an et dont les articles s'intéressent aux questions économiques, politiques, juridiques, sociales et culturelles de la RD Congo et de l'Afrique.
                    </p>
                </div>
            </div>
        </div>
    </section>

    <!-- Section Derniers articles -->
    <section class="latest-articles">
        <div class="container">
            <h2 class="section-title" data-aos="fade-up">Derniers articles publiés</h2>
            <div class="row">
                <?php foreach ($latest_articles as $article): ?>
                    <div class="col-md-4" data-aos="fade-up" data-aos-delay="100">
                        <a href="/article/<?php echo $article['id']; ?>" class="article-card">
                            <div class="article-content">
                                <div class="article-category">
                                    <?php echo htmlspecialchars($article['category']); ?>
                                    <?php 
                                    $categoryLower = strtolower($article['category']);
                                    $isFreeCategory = in_array($categoryLower, ['actualité', 'actualite', 'bnb']);
                                    if ($isFreeCategory): ?>
                                        <span class="badge bg-success ms-2 small">
                                            <i class="bi bi-unlock-fill"></i> GRATUIT
                                        </span>
                                    <?php endif; ?>
                                </div>
                                <h3 class="article-title"><?php echo htmlspecialchars($article['title']); ?></h3>
                                <p class="article-excerpt"><?php echo displayAbstract($article['abstract'], 150, true); ?></p>
                                <div class="article-meta">
                                    <span class="article-date"><i class="bi bi-calendar"></i> <?php echo date('M Y', strtotime($article['citation_publication_date'])); ?></span>
                                    <span class="article-author"><i class="bi bi-person"></i> <?php echo htmlspecialchars($article['author_name']); ?><?php if ($article['publication_count'] >= 2): ?><img src="assets/icons/honor-badge.png" alt="Auteur certifié" class="ms-2 honor-badge" title="Auteur certifié Congo-Afrique" style="width:20px;height:20px;"><?php endif; ?></span>
                                </div>
                                <span class="read-more">Lire la suite <i class="bi bi-arrow-right"></i></span>
                            </div>
                        </a>
                    </div>
                <?php endforeach; ?>
            </div>
            <div class="text-center">
                <a href="/archives" class="see-all-btn">
                    <i class="bi bi-journal-text"></i>
                    Voir tous les articles
                </a>
            </div>
        </div>
    </section>

    <!-- Section Témoignages -->
    <section class="testimonials py-5">
        <div class="container">
            <div class="text-center mb-5">
                <h2 class="section-title">Ce qu'en disent nos lecteurs</h2>
                <p class="lead text-muted">Découvrez les expériences de notre communauté d'experts</p>
            </div>

            <div class="testimonials-carousel row g-4 flex-nowrap overflow-auto pb-2">
                <!-- Vidéo YouTube -->
                <div class="col-md-4" data-aos="fade-up" data-aos-delay="50">
                    <div class="testimonial-card" style="padding: 0; margin: 0; overflow: hidden;">
                        <div class="testimonial-content" style="padding: 0; margin: 0;">
                            <div style="position: relative; width: 100%; aspect-ratio: 16 / 9; overflow: hidden;">
                                <iframe
                                    src="https://www.youtube.com/embed/iEnQI9AN-Qc?rel=0&modestbranding=1"
                                    title="Ce qu'en disent nos lecteurs - vidéo"
                                    frameborder="0"
                                    allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share"
                                    allowfullscreen
                                    style="position: absolute; inset: 0; width: 100%; height: 100%; border: 0;">
                                </iframe>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Vidéo Facebook (Reel) -->
                <div class="col-md-4" data-aos="fade-up" data-aos-delay="120">
                    <div class="testimonial-card" style="padding: 0; margin: 0; overflow: hidden;">
                        <div class="testimonial-content" style="padding: 0; margin: 0;">
                            <div style="position: relative; width: 100%; aspect-ratio: 16 / 9; overflow: hidden;">
                                <iframe
                                    src="https://www.facebook.com/plugins/video.php?href=https%3A%2F%2Fweb.facebook.com%2Freel%2F31475403032106709&show_text=false&width=560"
                                    title="Ce qu'en disent nos lecteurs - vidéo Facebook"
                                    frameborder="0"
                                    allow="autoplay; clipboard-write; encrypted-media; picture-in-picture; web-share"
                                    allowfullscreen
                                    style="position: absolute; inset: 0; width: 100%; height: 100%; border: 0;">
                                </iframe>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Section Services Rapides -->
    <section class="quick-links py-5">
        <div class="container">
            <h2 class="text-center mb-5" data-aos="fade-up">Services Rapides</h2>
            <div class="row g-4">
                <div class="col-md-3" data-aos="fade-up" data-aos-delay="100">
                    <a href="/soumettre-article" class="quick-link-card">
                        <div class="card h-100">
                            <div class="card-body text-center">
                                <i class="bi bi-file-earmark-text display-4 mb-2"></i>
                                <h4>Soumettre un article</h4>
                            </div>
                        </div>
                    </a>
                </div>
                
                <div class="col-md-3" data-aos="fade-up" data-aos-delay="200">
                    <a href="/archives" class="quick-link-card">
                        <div class="card h-100">
                            <div class="card-body text-center">
                                <i class="bi bi-journal-text display-4 mb-2"></i>
                                <h4>Archives</h4>
                            </div>
                        </div>
                    </a>
                </div>
                
                <div class="col-md-3" data-aos="fade-up" data-aos-delay="300">
                    <a href="/protocole-redaction" class="quick-link-card">
                        <div class="card h-100">
                            <div class="card-body text-center">
                                <i class="bi bi-book display-4 mb-2"></i>
                                <h4>Protocole de rédaction</h4>
                            </div>
                        </div>
                    </a>
                </div>
                
                <div class="col-md-3" data-aos="fade-up" data-aos-delay="400">
                    <a href="/membre/tableau-de-bord" class="quick-link-card">
                        <div class="card h-100">
                            <div class="card-body text-center">
                                <i class="bi bi-person-circle display-4 mb-2"></i>
                                <h4>Espace membre</h4>
                                <?php
                                if (isset($_SESSION['user_id'])) {
                                    try {
                                        $stmt = $pdo->prepare("SELECT COUNT(*) as unread_count FROM messages WHERE receiver_id = ? AND is_read = FALSE");
                                        $stmt->execute([$_SESSION['user_id']]);
                                        $unread_count = $stmt->fetch(PDO::FETCH_ASSOC)['unread_count'];
                                        if ($unread_count > 0) {
                                            echo '<span class="badge bg-danger position-absolute top-0 end-0 m-2">' . $unread_count . '</span>';
                                        }
                                    } catch (PDOException $e) {
                                        error_log("Erreur lors de la récupération des messages non lus : " . $e->getMessage());
                                    }
                                }
                                ?>
                            </div>
                        </div>
                    </a>
                </div>

                <div class="col-md-3" data-aos="fade-up" data-aos-delay="500">
                    <a href="/contact" class="quick-link-card">
                        <div class="card h-100">
                            <div class="card-body text-center">
                                <i class="bi bi-envelope display-4 mb-2"></i>
                                <h4>Contact</h4>
                            </div>
                        </div>
                    </a>
                </div>

                <div class="col-md-3" data-aos="fade-up" data-aos-delay="600">
                    <a href="/blog" class="quick-link-card">
                        <div class="card h-100">
                            <div class="card-body text-center">
                                <i class="bi bi-newspaper display-4 mb-2"></i>
                                <h4>Blog</h4>
                                <?php
                                try {
                                    $stmt = $pdo->query("SELECT COUNT(*) as count FROM blog_posts WHERE status = 'published'");
                                    $blog_count = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
                                    if ($blog_count > 0) {
                                        echo '<small class="text-muted d-block">' . $blog_count . ' articles</small>';
                                    }
                                } catch (PDOException $e) {
                                    error_log("Erreur lors du comptage des articles du blog : " . $e->getMessage());
                                }
                                ?>
                            </div>
                        </div>
                    </a>
                </div>

                <div class="col-md-3" data-aos="fade-up" data-aos-delay="700">
                    <a href="/evenements" class="quick-link-card">
                        <div class="card h-100">
                            <div class="card-body text-center">
                                <i class="bi bi-calendar-event display-4 mb-2"></i>
                                <h4>Événements</h4>
                                <?php
                                try {
                                    $stmt = $pdo->query("SELECT COUNT(*) as count FROM events WHERE date >= CURDATE()");
                                    $event_count = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
                                    if ($event_count > 0) {
                                        echo '<small class="text-muted d-block">' . $event_count . ' événements à venir</small>';
                                    }
                                } catch (PDOException $e) {
                                    error_log("Erreur lors du comptage des événements : " . $e->getMessage());
                                }
                                ?>
                            </div>
                        </div>
                    </a>
                </div>

                <div class="col-md-3" data-aos="fade-up" data-aos-delay="800">
                    <a href="/forum" class="quick-link-card">
                        <div class="card h-100">
                            <div class="card-body text-center">
                                <i class="bi bi-chat-dots display-4 mb-2"></i>
                                <h4>Forum scientifique</h4>
                                <?php
                                try {
                                    $stmt = $pdo->query("SELECT COUNT(*) as count FROM forum_topics WHERE status = 'open'");
                                    $topic_count = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
                                    if ($topic_count > 0) {
                                        echo '<small class="text-muted d-block">' . $topic_count . ' sujets actifs</small>';
                                    }
                                } catch (PDOException $e) {
                                    error_log("Erreur lors du comptage des sujets du forum : " . $e->getMessage());
                                }
                                ?>
                            </div>
                        </div>
                    </a>
                </div>
            </div>
        </div>
    </section>

    <section class="auteurs-carousel py-5 bg-gradient">
        <div class="container">
            <h2 class="h4 mb-4 fw-bold text-center text-ca-primary">Nos Auteurs</h2>
            <div class="auteurs-slider d-flex align-items-center overflow-auto gap-4 pb-3" style="scroll-snap-type: x mandatory;">
                <?php foreach ($auteurs as $auteur): ?>
                    <div class="auteur-card text-center px-4 py-3 bg-white rounded-4 shadow-sm" style="min-width:180px;scroll-snap-align:start;">
                        <div class="position-relative mb-3">
                            <?php if (!empty($auteur['author_photo'])): ?>
                                <img src="<?php echo htmlspecialchars($auteur['author_photo']); ?>" 
                                     alt="Photo de <?php echo htmlspecialchars($auteur['author_name']); ?>" 
                                     class="rounded-circle border border-2 border-ca-primary" 
                                     style="width:80px;height:80px;object-fit:cover;">
                            <?php else: ?>
                                <div class="rounded-circle border border-2 border-ca-primary d-flex align-items-center justify-content-center" 
                                     style="width:80px;height:80px;background-color:<?php echo getColorFromName($auteur['author_name']); ?>;color:white;font-weight:bold;font-size:1.5rem;margin:0 auto;">
                                    <?php echo getInitials($auteur['author_name']); ?>
                                </div>
                            <?php endif; ?>
                            <?php if ($auteur['nb_articles'] >= 2): ?>
                                <div class="position-absolute top-0 end-0 translate-middle-x" 
                                     style="margin-top: -10px; margin-right: -10px; z-index: 1;">
                                    <img src="assets/icons/honor-badge.png" 
                                         alt="Auteur certifié" 
                                         title="Auteur certifié Congo-Afrique" 
                                         style="width:22px;height:22px;">
                                </div>
                            <?php endif; ?>
                        </div>
                        <div class="fw-semibold mb-1"><?php echo htmlspecialchars($auteur['author_name']); ?></div>
                        <div class="text-ca-primary small">
                            <i class="bi bi-journal-text me-1"></i>
                            <?php echo $auteur['nb_articles']; ?> publication<?php echo $auteur['nb_articles'] > 1 ? 's' : ''; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            <div class="text-center mt-4">
                <a href="/auteurs" class="btn btn-ca-primary btn-lg px-5 py-3 fw-semibold">
                    <i class="bi bi-people-fill me-2"></i>
                    Voir tous les auteurs
                </a>
            </div>
        </div>
    </section>
</main>

<!-- Bouton de recherche flottant (mobile uniquement) -->
<button class="ca-search-fab d-md-none" aria-label="Rechercher dans les archives" id="searchFabBtn">
    <i class="bi bi-search"></i>
</button>

<!-- Initialisation d'AOS -->
<script>
    AOS.init({
        duration: 800,
        once: true,
        offset: 100
    });
</script>

<script>
    // Script pour le défilement automatique des auteurs
    document.addEventListener('DOMContentLoaded', function() {
        const slider = document.querySelector('.auteurs-slider');
        const cards = document.querySelectorAll('.auteur-card');
        let currentIndex = 0;
        let isScrolling = false;
        let scrollInterval;

        // Fonction pour faire défiler
        function scrollToNext() {
            if (isScrolling) return;
            
            currentIndex = (currentIndex + 1) % cards.length;
            const card = cards[currentIndex];
            const cardWidth = card.offsetWidth;
            const gap = 16; // 1rem = 16px
            
            slider.scrollTo({
                left: currentIndex * (cardWidth + gap),
                behavior: 'smooth'
            });
        }

        // Démarrer le défilement automatique
        function startAutoScroll() {
            scrollInterval = setInterval(scrollToNext, 3000); // Défile toutes les 3 secondes
        }

        // Arrêter le défilement automatique
        function stopAutoScroll() {
            clearInterval(scrollInterval);
        }

        // Gérer le défilement manuel
        slider.addEventListener('mouseenter', stopAutoScroll);
        slider.addEventListener('mouseleave', startAutoScroll);
        slider.addEventListener('touchstart', stopAutoScroll);
        slider.addEventListener('touchend', startAutoScroll);

        // Démarrer le défilement automatique au chargement
        startAutoScroll();

        // Mettre à jour l'index lors du défilement manuel
        slider.addEventListener('scroll', function() {
            const scrollLeft = slider.scrollLeft;
            const cardWidth = cards[0].offsetWidth;
            const gap = 16;
            currentIndex = Math.round(scrollLeft / (cardWidth + gap));
        });
    });
</script>

<!-- Scripts -->
<script src="<?php echo $base_path; ?>js/interviews.js" defer></script>

<?php include 'includes/footer.php'; ?>

<!-- Scripts JavaScript -->
<script src="js/header.js"></script>
<script src="js/footer.js"></script>

<!-- Ajout des styles personnalisés -->
<style>
/* Styles des boutons Congo-Afrique */
.btn-ca-primary {
    background-color: #009d3d;
    border-color: #009d3d;
    color: white;
    transition: all 0.3s ease;
}

.btn-ca-primary:hover {
    background-color: #007a2f;
    border-color: #007a2f;
    color: white;
    transform: translateY(-2px);
    box-shadow: 0 4px 8px rgba(0, 157, 61, 0.2);
}

.btn-ca-secondary {
    background-color: transparent;
    border: 2px solid #009d3d;
    color: #009d3d;
    transition: all 0.3s ease;
}

.btn-ca-secondary:hover {
    background-color: #009d3d;
    border-color: #009d3d;
    color: white;
    transform: translateY(-2px);
    box-shadow: 0 4px 8px rgba(0, 157, 61, 0.2);
}

/* Style du h1 sans effet néon */
.hero-content h1 {
    text-shadow: none;
    color: white;
    font-weight: 700;
    letter-spacing: -0.02em;
}

/* Ajustement des icônes dans les boutons */
.btn i {
    transition: transform 0.3s ease;
}

.btn:hover i {
    transform: translateX(4px);
}

/* Alignement des deux CTA hero */
.hero-cta-buttons .btn {
    min-height: 58px;
    white-space: nowrap;
}

@media (min-width: 576px) {
    .hero-cta-buttons .btn {
        min-width: 280px;
    }
}

/* Styles pour la section auteurs */
.text-ca-primary {
    color: #009d3d;
}

.author-content {
    padding-right: 3rem;
}

.author-stats {
    border: 1px solid rgba(0, 157, 61, 0.1);
    background: linear-gradient(145deg, #ffffff, #f8f9fa);
}

.author-stats .display-4 {
    font-size: 2.5rem;
    background: linear-gradient(45deg, #009d3d, #007a2f);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    text-shadow: none;
}

.author-stats .text-muted {
    font-size: 0.9rem;
    color: #6c757d;
}

@media (max-width: 991.98px) {
    .author-content {
        padding-right: 0;
        margin-bottom: 2rem;
    }
}

.honor-badge {
    width: 22px;
    height: 22px;
    vertical-align: middle;
    margin-left: 6px;
    object-fit: cover;
}

.auteurs-slider::-webkit-scrollbar { display: none; }
.auteurs-slider { -ms-overflow-style: none; scrollbar-width: none; }
.auteur-card { transition: box-shadow .2s; }
.auteur-card:hover { box-shadow: 0 4px 16px rgba(0,0,0,0.10); }

/* Styles améliorés pour la section auteurs */
.bg-gradient {
    background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
}

.auteurs-slider {
    scroll-behavior: smooth;
    -webkit-overflow-scrolling: touch;
    scroll-snap-type: x mandatory;
    scrollbar-width: thin;
    scrollbar-color: #009d3d #f1f1f1;
    padding: 1rem 0;
}

.auteurs-slider::-webkit-scrollbar { 
    height: 6px;
    background: #f1f1f1;
    border-radius: 3px;
}

.auteurs-slider::-webkit-scrollbar-thumb {
    background: #009d3d;
    border-radius: 3px;
}

.auteur-card { 
    scroll-snap-align: start;
    transition: all 0.3s ease;
    border: 1px solid rgba(0,157,61,0.1);
    flex: 0 0 auto;
}

.auteur-card:hover { 
    transform: translateY(-5px);
    box-shadow: 0 8px 20px rgba(0,157,61,0.15);
    border-color: rgba(0,157,61,0.2);
}

.border-ca-primary {
    border-color: #009d3d !important;
}

.text-ca-primary {
    color: #009d3d !important;
}

/* Styles pour le bouton de recherche flottant (mobile) */
.ca-search-fab {
    position: fixed;
    bottom: 80px;
    right: 20px;
    width: 56px;
    height: 56px;
    border-radius: 50%;
    background-color: rgb(0, 157, 61);
    color: white;
    border: none;
    box-shadow: rgba(0, 157, 61, 0.3) 0px 4px 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.25rem;
    z-index: 1000;
    cursor: pointer;
    transition: transform 0.3s, box-shadow 0.3s;
    transform: scale(1);
}

.ca-search-fab:hover {
    transform: scale(1.1);
    box-shadow: rgba(0, 157, 61, 0.5) 0px 6px 16px;
}

.ca-search-fab:active {
    transform: scale(0.95);
}

.ca-search-fab i {
    font-size: 1.25rem;
}

/* Masquer sur desktop */
@media (min-width: 768px) {
    .ca-search-fab {
        display: none !important;
    }
}

/* Scroll horizontal pour "Ce qu'en disent nos lecteurs" */
.testimonials-carousel {
    overflow-x: auto;
    flex-wrap: nowrap !important;
    -webkit-overflow-scrolling: touch;
    scroll-snap-type: x mandatory;
}

.testimonials-carousel::-webkit-scrollbar {
    height: 8px;
}

.testimonials-carousel::-webkit-scrollbar-thumb {
    background: #009d3d;
    border-radius: 4px;
}

.testimonials-carousel .col-md-4 {
    flex: 0 0 auto;
    width: 360px; /* largeur fixe pour un scroll propre */
    scroll-snap-align: start;
}

@media (max-width: 767.98px) {
    .testimonials-carousel .col-md-4 {
        width: 86vw;
    }
}
</style>

<script>
// Script pour le bouton de recherche flottant
document.addEventListener('DOMContentLoaded', function() {
    const searchFabBtn = document.getElementById('searchFabBtn');
    
    if (searchFabBtn) {
        searchFabBtn.addEventListener('click', function() {
            // Rediriger vers la page de recherche
            window.location.href = '/recherche';
        });
    }
});
</script>

<?php
if (empty($user_logged_in)) {
    include __DIR__ . '/includes/google_connect_prompt.php';
}
?>
</body>
</html> 