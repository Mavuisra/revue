<?php
// Démarrer la session et faire les vérifications au tout début
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Vérifier si l'utilisateur est connecté
if (!isset($_SESSION['user_id'])) {
    header('Location: /membre/connexion');
    exit();
}

// Inclure les fichiers nécessaires
require_once '../config/database.php';
require_once '../includes/functions.php';

// Définir le chemin de base
$base_path = '../';

// Initialiser les variables
$user = null;
$article_count = 0;
$comment_count = 0;
$recent_articles = [];
$notifications = [];
$error = null;

// Récupérer les informations de l'utilisateur
try {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$user) {
        throw new Exception("Utilisateur non trouvé");
    }

    // Récupérer les statistiques
    try {
        $stmt = $pdo->prepare("SELECT COUNT(*) as article_count FROM articles WHERE user_id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $article_count = $stmt->fetch(PDO::FETCH_ASSOC)['article_count'];

        $stmt = $pdo->prepare("SELECT COUNT(*) as comment_count FROM comments WHERE user_id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $comment_count = $stmt->fetch(PDO::FETCH_ASSOC)['comment_count'];

        // Récupérer les articles récents
        $stmt = $pdo->prepare("SELECT * FROM articles WHERE user_id = ? ORDER BY created_at DESC LIMIT 5");
        $stmt->execute([$_SESSION['user_id']]);
        $recent_articles = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Récupérer les notifications non lues
        $stmt = $pdo->prepare("
            SELECT * FROM article_submissions 
            WHERE user_id = ? AND notification_status = 'unread' 
            ORDER BY submitted_at DESC
        ");
        $stmt->execute([$_SESSION['user_id']]);
        $notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);

    } catch (PDOException $e) {
        error_log("Erreur lors de la récupération des statistiques : " . $e->getMessage());
        // Les variables restent à leurs valeurs par défaut en cas d'erreur
    }

} catch (Exception $e) {
    error_log("Erreur lors de la récupération des données du profil : " . $e->getMessage());
    $error = "Une erreur est survenue lors du chargement du profil.";
    // Rediriger vers la page de connexion si l'utilisateur n'existe pas
    if ($e->getMessage() === "Utilisateur non trouvé") {
        session_unset();
        session_destroy();
        header('Location: /membre/connexion');
        exit();
    }
}

// Définir le titre de la page
$pageTitle = "Mon Profil";

// Inclure le header APRÈS tout traitement PHP qui pourrait nécessiter des redirections
require_once '../includes/header.php';

// Afficher l'erreur si elle existe
if ($error): ?>
    <div class="alert alert-danger">
        <?php echo htmlspecialchars($error); ?>
    </div>
<?php endif; ?>

<?php 
// Vérifier si l'utilisateur a un numéro de téléphone
if (empty($user['phone'])): ?>
<div class="container mt-3">
    <div class="alert border-0 shadow-sm rounded-4 position-relative overflow-hidden" style="background: linear-gradient(120deg, #ffe8cc, #fff9e6); border-left: 5px solid #ff9800 !important;">
        <div class="position-absolute top-0 start-0 w-100 h-100" style="background: url('<?php echo $base_path; ?>assets/images/pattern-dot.png'); opacity: 0.05; z-index: 0;"></div>
        <div class="d-flex position-relative" style="z-index: 1;">
            <div class="flex-shrink-0 d-flex align-items-center justify-content-center me-3" style="width: 50px; height: 50px; background-color: #ff9800; border-radius: 50%;">
                <i class="bi bi-telephone-x-fill text-white fs-4"></i>
            </div>
            <div class="flex-grow-1">
                <h4 class="alert-heading fs-5 fw-bold mb-1">Numéro de téléphone manquant</h4>
                <p class="mb-2">Pour pouvoir effectuer des paiements sur notre plateforme, vous devez ajouter un numéro de téléphone à votre profil.</p>
                <hr class="opacity-25 my-2">
                <p class="mb-0 small fst-italic">Le numéro de téléphone est utilisé par notre système de paiement FlexPay pour valider vos transactions.</p>
                <div class="mt-3 d-flex">
                    <a href="/membre/modifier-profil" class="btn btn-warning btn-sm px-4 py-2 rounded-pill d-inline-flex align-items-center">
                        <i class="bi bi-pencil-square me-2"></i> Compléter mon profil
                        <i class="bi bi-arrow-right ms-2"></i>
                    </a>
                    <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<main class="profile-page">
    <section class="hero-section py-5 position-relative overflow-hidden">
        <!-- Motif d'arrière-plan -->
        <div class="hero-bg-pattern position-absolute top-0 start-0 w-100 h-100 opacity-15"></div>

        <!-- Cercles décoratifs -->
        <div class="position-absolute top-0 start-0 translate-middle-y opacity-25 d-none d-lg-block">
            <div class="rounded-circle bg-primary animate-pulse" style="width: 150px; height: 150px;"></div>
        </div>
        <div class="position-absolute top-100 end-0 translate-middle opacity-15 d-none d-lg-block">
            <div class="rounded-circle bg-success animate-float" style="width: 180px; height: 180px;"></div>
        </div>

        <div class="container py-5">
            <div class="row align-items-center g-5">
                <!-- Photo de profil -->
                <div class="col-lg-4 text-center" data-aos="fade-right">
                    <div class="profile-image-hero position-relative d-inline-block">
                        <!-- Arrière-plan avec effet de flou -->
                        <div class="position-absolute top-0 start-0 w-100 h-100 rounded-circle bg-primary bg-opacity-10" 
                            style="filter: blur(20px); transform: scale(0.9); z-index: -1;"></div>
                        
                        <!-- Cercle décoratif -->
                        <div class="position-absolute top-0 start-0 w-100 h-100 rounded-circle border border-2 border-primary border-opacity-25" 
                            style="transform: scale(1.1); z-index: -1;"></div>
                        
                        <!-- Photo de profil -->
                        <div class="profile-image-container rounded-circle border border-3 border-white shadow-lg overflow-hidden" 
                            style="width: 220px; height: 220px;">
                            <?php if (!empty($user['profile_image'])): ?>
                                <img src="<?php echo htmlspecialchars('../uploads/profiles/' . $user['profile_image']); ?>" 
                                    alt="Photo de profil" class="img-fluid w-100 h-100 object-fit-cover">
                            <?php else: ?>
                                <div class="bg-light w-100 h-100 d-flex align-items-center justify-content-center">
                                    <i class="bi bi-person-circle text-primary" style="font-size: 6rem;"></i>
                                </div>
                            <?php endif; ?>
                        </div>
                        
                        <!-- Badge de rôle -->
                        <div class="position-absolute bottom-0 end-0 translate-middle">
                            <span class="badge bg-<?php echo $user['role'] === 'admin' ? 'danger' : 'success'; ?> rounded-pill py-2 px-3 shadow-sm">
                                <i class="bi bi-<?php echo $user['role'] === 'admin' ? 'shield-check' : 'person-check'; ?> me-1"></i>
                                <?php echo $user['role'] === 'admin' ? 'Administrateur' : 'Membre'; ?>
                            </span>
                        </div>
                    </div>
                </div>
                
                <!-- Informations du profil -->
                <div class="col-lg-8" data-aos="fade-left">
                    <div class="hero-content p-4 p-lg-5 bg-white bg-opacity-75 rounded-4 shadow-sm backdrop-blur">
                        <span class="badge bg-primary px-3 py-2 mb-3" data-aos="fade-up" data-aos-delay="100">
                            <i class="bi bi-person-badge me-1"></i> Profil Personnel
                        </span>
                        <h1 class="display-5 fw-bold mb-3">
                            <span class="text-dark"><?php echo htmlspecialchars($user['full_name'] ?? $user['username']); ?></span>
                        </h1>
                        <p class="text-muted mb-1" data-aos="fade-up" data-aos-delay="200">
                            <i class="bi bi-at me-1"></i> <?php echo htmlspecialchars($user['username']); ?>
                        </p>
                        <p class="text-muted mb-3" data-aos="fade-up" data-aos-delay="250">
                            <i class="bi bi-envelope me-1"></i> <?php echo htmlspecialchars($user['email']); ?>
                        </p>
                        
                        <!-- Séparateur décoratif -->
                        <div class="d-flex align-items-center py-3" data-aos="fade-up" data-aos-delay="300">
                            <div class="border-top flex-grow-1 border-2 border-primary"></div>
                            <div class="mx-3">
                                <i class="bi bi-person-circle text-primary fs-4"></i>
                            </div>
                            <div class="border-top flex-grow-1 border-2 border-dark"></div>
                        </div>
                        
                        <!-- Statistiques rapides -->
                        <div class="row g-3 mt-2" data-aos="fade-up" data-aos-delay="350">
                            <div class="col-sm-4 text-center">
                                <div class="stat-circle bg-primary bg-opacity-10 rounded-circle d-flex align-items-center justify-content-center mx-auto mb-2" 
                                    style="width: 60px; height: 60px;">
                                    <i class="bi bi-file-earmark-text text-primary fs-4"></i>
                                </div>
                                <h4 class="h2 mb-0 fw-bold counter-value"><?php echo $article_count; ?></h4>
                                <p class="text-muted small mb-0">Articles</p>
                            </div>
                            <div class="col-sm-4 text-center">
                                <div class="stat-circle bg-success bg-opacity-10 rounded-circle d-flex align-items-center justify-content-center mx-auto mb-2" 
                                    style="width: 60px; height: 60px;">
                                    <i class="bi bi-chat-dots text-success fs-4"></i>
                                </div>
                                <h4 class="h2 mb-0 fw-bold counter-value"><?php echo $comment_count; ?></h4>
                                <p class="text-muted small mb-0">Commentaires</p>
                            </div>
                            <div class="col-sm-4 text-center">
                                <div class="stat-circle bg-info bg-opacity-10 rounded-circle d-flex align-items-center justify-content-center mx-auto mb-2" 
                                    style="width: 60px; height: 60px;">
                                    <i class="bi bi-calendar-check text-info fs-4"></i>
                                </div>
                                <h4 class="h2 mb-0 fw-bold counter-value">
                                    <?php
                                    // Calculer le nombre de jours depuis l'inscription
                                    $days_member = round((time() - strtotime($user['created_at'])) / (60 * 60 * 24));
                                    echo $days_member;
                                    ?>
                                </h4>
                                <p class="text-muted small mb-0">Jours membre</p>
                            </div>
                        </div>
                        
                        <!-- Actions rapides -->
                        <div class="d-flex gap-2 flex-wrap mt-4 justify-content-center justify-content-sm-start" data-aos="fade-up" data-aos-delay="400">
                            <a href="/membre/modifier-profil" class="btn btn-primary rounded-pill px-4">
                                <i class="bi bi-pencil-square me-1"></i> Modifier
                            </a>
                            <a href="/membre/photo-profil" class="btn btn-outline-primary rounded-pill px-4">
                                <i class="bi bi-camera me-1"></i> Changer photo
                            </a>
                            <a href="/membre/changer-mot-de-passe" class="btn btn-outline-secondary rounded-pill px-4">
                                <i class="bi bi-key me-1"></i> Mot de passe
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="py-5">
        <div class="container">
            <div class="row g-4">
                <div class="col-lg-4">
                    <!-- Notifications -->
                    <?php
                    if (!empty($notifications)): ?>
                        <div class="card shadow-sm border-0 rounded-4 mb-4" data-aos="fade-up">
                            <div class="card-header bg-white py-3 border-0">
                                <h3 class="h5 mb-0 d-flex align-items-center">
                                    <i class="bi bi-bell text-primary me-2"></i>
                                    Notifications
                                    <span class="badge bg-danger rounded-pill ms-2"><?php echo count($notifications); ?></span>
                                </h3>
                            </div>
                            <div class="card-body p-0">
                                <div class="notifications-list">
                                    <?php foreach ($notifications as $index => $notification): ?>
                                        <div class="notification-item p-4 <?php echo $index < count($notifications) - 1 ? 'border-bottom' : ''; ?>" data-aos="fade-up" data-aos-delay="<?php echo 100 + ($index * 50); ?>">
                                            <div class="d-flex align-items-start">
                                                <div class="notification-icon bg-primary bg-opacity-10 rounded-circle p-2 me-3 flex-shrink-0">
                                                    <i class="bi bi-file-earmark-text text-primary fs-4"></i>
                                                </div>
                                                <div>
                                                    <h6 class="fw-medium mb-1">Article soumis</h6>
                                                    <p class="small text-muted mb-1">
                                                        Votre article "<?php echo htmlspecialchars($notification['title']); ?>" 
                                                        a été soumis
                                                    </p>
                                                    <div class="d-flex align-items-center">
                                                        <i class="bi bi-calendar-date text-primary me-1 small"></i>
                                                        <small class="text-muted"><?php echo date('d/m/Y', strtotime($notification['submitted_at'])); ?></small>
                                                    </div>
                                                </div>
                                                <span class="badge bg-primary ms-2 px-2 py-1 rounded-pill animate-pulse-badge">Nouveau</span>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                                <div class="text-center py-3">
                                    <a href="/membre/marquer-tout-lu" class="btn btn-sm btn-outline-primary rounded-pill px-3">
                                        <i class="bi bi-check-all me-1"></i> Marquer tout comme lu
                                    </a>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>

                    <!-- Bio et Informations -->
                    <div class="card shadow-sm border-0 rounded-4 mb-4" data-aos="fade-up">
                        <div class="card-header bg-white py-3 border-0">
                            <h3 class="h5 mb-0 d-flex align-items-center">
                                <i class="bi bi-info-circle text-primary me-2"></i>
                                Informations
                            </h3>
                        </div>
                        <div class="card-body">
                            <?php if (!empty($user['bio'])): ?>
                                <div class="mb-4" data-aos="fade-up" data-aos-delay="100">
                                    <h4 class="h6 fw-medium mb-3">
                                        <i class="bi bi-person-lines-fill text-primary me-2"></i>
                                        À propos
                                    </h4>
                                    <div class="p-3 bg-light rounded-3">
                                        <p class="mb-0"><?php echo nl2br(htmlspecialchars($user['bio'])); ?></p>
                                    </div>
                                </div>
                            <?php endif; ?>
                            
                            <div class="info-list" data-aos="fade-up" data-aos-delay="150">
                                <?php if (!empty($user['phone'])): ?>
                                    <div class="info-item d-flex align-items-center mb-3">
                                        <div class="info-icon bg-primary bg-opacity-10 rounded-circle p-2 me-3">
                                            <i class="bi bi-telephone text-primary"></i>
                                        </div>
                                        <div>
                                            <div class="text-muted small">Téléphone</div>
                                            <div class="fw-medium"><?php echo htmlspecialchars($user['phone']); ?></div>
                                        </div>
                                    </div>
                                <?php endif; ?>
                                
                                <?php if (!empty($user['address'])): ?>
                                    <div class="info-item d-flex align-items-center mb-3">
                                        <div class="info-icon bg-primary bg-opacity-10 rounded-circle p-2 me-3">
                                            <i class="bi bi-geo-alt text-primary"></i>
                                        </div>
                                        <div>
                                            <div class="text-muted small">Adresse</div>
                                            <div class="fw-medium"><?php echo htmlspecialchars($user['address']); ?></div>
                                        </div>
                            </div>
                                <?php endif; ?>
                                
                                <div class="info-item d-flex align-items-center mb-3">
                                    <div class="info-icon bg-primary bg-opacity-10 rounded-circle p-2 me-3">
                                        <i class="bi bi-calendar3 text-primary"></i>
                            </div>
                                    <div>
                                        <div class="text-muted small">Membre depuis</div>
                                        <div class="fw-medium"><?php echo date('d/m/Y', strtotime($user['created_at'])); ?></div>
                        </div>
                    </div>
                            </div>
                        </div>
                    </div>

                    <!-- Actions rapides -->
                    <div class="card shadow-sm border-0 rounded-4" data-aos="fade-up">
                        <div class="card-header bg-white py-3 border-0">
                            <h3 class="h5 mb-0 d-flex align-items-center">
                                <i class="bi bi-lightning-charge text-primary me-2"></i>
                                Actions rapides
                            </h3>
                        </div>
                        <div class="card-body">
                            <div class="row g-3">
                                <div class="col-6" data-aos="fade-up" data-aos-delay="100">
                                    <a href="/membre/tableau-de-bord" class="card action-card text-center h-100 border-0 rounded-4 shadow-sm">
                                        <div class="card-body p-3">
                                            <div class="action-icon bg-primary bg-opacity-10 rounded-circle mx-auto mb-3 d-flex align-items-center justify-content-center" style="width: 50px; height: 50px;">
                                                <i class="bi bi-speedometer2 text-primary"></i>
                                            </div>
                                            <h6 class="card-title mb-0 small fw-medium">Tableau de bord</h6>
                                        </div>
                                    </a>
                                </div>
                                <div class="col-6" data-aos="fade-up" data-aos-delay="150">
                                    <a href="/membre/mes-articles" class="card action-card text-center h-100 border-0 rounded-4 shadow-sm">
                                        <div class="card-body p-3">
                                            <div class="action-icon bg-success bg-opacity-10 rounded-circle mx-auto mb-3 d-flex align-items-center justify-content-center" style="width: 50px; height: 50px;">
                                                <i class="bi bi-file-earmark-text text-success"></i>
                                            </div>
                                            <h6 class="card-title mb-0 small fw-medium">Mes articles</h6>
                                        </div>
                                    </a>
                                </div>
                                <div class="col-6" data-aos="fade-up" data-aos-delay="200">
                                    <a href="/membre/messages" class="card action-card text-center h-100 border-0 rounded-4 shadow-sm">
                                        <div class="card-body p-3">
                                            <div class="action-icon bg-info bg-opacity-10 rounded-circle mx-auto mb-3 d-flex align-items-center justify-content-center" style="width: 50px; height: 50px;">
                                                <i class="bi bi-envelope text-info"></i>
                                            </div>
                                            <h6 class="card-title mb-0 small fw-medium">Messages</h6>
                                        </div>
                                    </a>
                                </div>
                                <div class="col-6" data-aos="fade-up" data-aos-delay="250">
                                    <a href="/soumettre-article" class="card action-card text-center h-100 border-0 rounded-4 shadow-sm">
                                        <div class="card-body p-3">
                                            <div class="action-icon bg-warning bg-opacity-10 rounded-circle mx-auto mb-3 d-flex align-items-center justify-content-center" style="width: 50px; height: 50px;">
                                                <i class="bi bi-plus-circle text-warning"></i>
                                            </div>
                                            <h6 class="card-title mb-0 small fw-medium">Soumettre</h6>
                                        </div>
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-lg-8">
                    <!-- Articles récents -->
                    <div class="card shadow-sm border-0 rounded-4 mb-4" data-aos="fade-up">
                        <div class="card-header bg-white py-3 border-0 d-flex justify-content-between align-items-center">
                            <h3 class="h5 mb-0 d-flex align-items-center">
                                <i class="bi bi-file-earmark-text text-primary me-2"></i>
                                Articles récents
                            </h3>
                            <a href="/membre/mes-articles" class="btn btn-sm btn-primary rounded-pill px-3">
                                <i class="bi bi-arrow-right me-1"></i> Tous mes articles
                            </a>
                        </div>
                        <div class="card-body p-0">
                            <?php if (!empty($recent_articles)): ?>
                                <div class="articles-list">
                                    <?php foreach ($recent_articles as $index => $article): ?>
                                        <div class="article-item p-4 <?php echo $index < count($recent_articles) - 1 ? 'border-bottom' : ''; ?>" data-aos="fade-up" data-aos-delay="<?php echo 100 + ($index * 50); ?>">
                                            <div class="d-flex align-items-start">
                                                <div class="article-icon bg-primary bg-opacity-10 rounded-circle p-2 me-3 flex-shrink-0">
                                                    <i class="bi bi-file-earmark-text text-primary fs-4"></i>
                                                </div>
                                                <div class="article-content">
                                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                                        <h5 class="h6 fw-medium mb-0"><?php echo htmlspecialchars($article['title']); ?></h5>
                                                        <span class="badge bg-<?php 
                                                            echo $article['status'] === 'pending' ? 'warning' : 
                                                                ($article['status'] === 'accepted' ? 'success' : 
                                                                ($article['status'] === 'rejected' ? 'danger' : 'secondary')); 
                                                        ?> rounded-pill px-2 py-1">
                                                            <?php 
                                                            echo $article['status'] === 'pending' ? 'En attente' : 
                                                                ($article['status'] === 'accepted' ? 'Accepté' : 
                                                                ($article['status'] === 'rejected' ? 'Rejeté' : 'Inconnu')); 
                                                            ?>
                                                        </span>
                                                    </div>
                                                    <p class="text-muted mb-2 article-excerpt">
                                                        <?php echo htmlspecialchars(substr($article['content'] ?? $article['abstract'] ?? '', 0, 120)) . '...'; ?>
                                                    </p>
                                                    <div class="d-flex justify-content-between align-items-center">
                                                        <div class="text-muted small">
                                                            <i class="bi bi-calendar-date me-1"></i>
                                                            <?php echo date('d/m/Y', strtotime($article['created_at'])); ?>
                                                        </div>
                                                        <a href="/article/<?php echo $article['id']; ?>" class="btn btn-sm btn-outline-primary rounded-pill">
                                                            <i class="bi bi-eye me-1"></i> Voir
                                                        </a>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                            </div>
                            <?php else: ?>
                                <div class="text-center py-5" data-aos="fade-up">
                                    <i class="bi bi-file-earmark-text text-primary opacity-25" style="font-size: 3rem;"></i>
                                    <p class="text-muted mt-3 mb-4">Aucun article publié pour le moment</p>
                                    <a href="/soumettre-article" class="btn btn-primary rounded-pill px-4">
                                        <i class="bi bi-plus-circle me-1"></i> Soumettre un article
                                    </a>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Activité récente -->
                    <div class="card shadow-sm border-0 rounded-4" data-aos="fade-up">
                        <div class="card-header bg-white py-3 border-0">
                            <h3 class="h5 mb-0 d-flex align-items-center">
                                <i class="bi bi-activity text-primary me-2"></i>
                                Activité récente
                            </h3>
                        </div>
                        <div class="card-body">
                            <div class="timeline position-relative">
                                <!-- Ligne verticale -->
                                <div class="timeline-line position-absolute top-0 start-0 bottom-0 ms-4 border-start border-2 border-primary border-opacity-25"></div>
                                
                                <!-- Événements de la timeline -->
                                <div class="timeline-item d-flex mb-4" data-aos="fade-up" data-aos-delay="100">
                                    <div class="timeline-icon bg-primary text-white rounded-circle d-flex align-items-center justify-content-center" style="width: 40px; height: 40px; z-index: 1;">
                                        <i class="bi bi-person-check"></i>
                                    </div>
                                    <div class="timeline-content bg-light rounded-3 p-3 ms-3">
                                        <h6 class="fw-medium mb-1">Connexion réussie</h6>
                                        <p class="text-muted small mb-0">Connexion à votre compte</p>
                                        <div class="text-muted small mt-2">
                                            <i class="bi bi-clock me-1"></i> Il y a quelques minutes
                                        </div>
                                    </div>
                                </div>
                                
                                <?php if (!empty($recent_articles)): ?>
                                    <div class="timeline-item d-flex mb-4" data-aos="fade-up" data-aos-delay="200">
                                        <div class="timeline-icon bg-success text-white rounded-circle d-flex align-items-center justify-content-center" style="width: 40px; height: 40px; z-index: 1;">
                                            <i class="bi bi-file-earmark-text"></i>
                                        </div>
                                        <div class="timeline-content bg-light rounded-3 p-3 ms-3">
                                            <h6 class="fw-medium mb-1">Article soumis</h6>
                                            <p class="text-muted small mb-0">
                                                Vous avez soumis l'article "<?php echo htmlspecialchars($recent_articles[0]['title']); ?>"
                                            </p>
                                            <div class="text-muted small mt-2">
                                                <i class="bi bi-calendar-date me-1"></i> 
                                                <?php echo date('d/m/Y', strtotime($recent_articles[0]['created_at'])); ?>
                                            </div>
                                        </div>
                                        </div>
                                    <?php endif; ?>
                                
                                <div class="timeline-item d-flex" data-aos="fade-up" data-aos-delay="300">
                                    <div class="timeline-icon bg-info text-white rounded-circle d-flex align-items-center justify-content-center" style="width: 40px; height: 40px; z-index: 1;">
                                        <i class="bi bi-person-plus"></i>
                                    </div>
                                    <div class="timeline-content bg-light rounded-3 p-3 ms-3">
                                        <h6 class="fw-medium mb-1">Inscription</h6>
                                        <p class="text-muted small mb-0">Bienvenue sur Congo-Afrique</p>
                                        <div class="text-muted small mt-2">
                                            <i class="bi bi-calendar-date me-1"></i> 
                                            <?php echo date('d/m/Y', strtotime($user['created_at'])); ?>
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

<?php if (isset($_GET['success'])): ?>
    <?php
    $message = '';
    switch ($_GET['success']) {
        case '1':
            $message = 'Votre profil a été mis à jour avec succès.';
            break;
        case '2':
            $message = 'Votre photo de profil a été mise à jour avec succès.';
            break;
        case '3':
            $message = 'Votre photo de profil a été supprimée avec succès.';
            break;
    }
    if ($message): ?>
        <div class="position-fixed bottom-0 end-0 p-3" style="z-index: 11">
            <div class="toast show shadow-sm" role="alert" aria-live="assertive" aria-atomic="true">
                <div class="toast-header bg-success text-white">
                    <i class="bi bi-check-circle me-2"></i>
                    <strong class="me-auto">Succès</strong>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="toast" aria-label="Close"></button>
                </div>
                <div class="toast-body">
            <?php echo htmlspecialchars($message); ?>
                </div>
            </div>
        </div>
    <?php endif; ?>
<?php endif; ?>

<?php if (isset($_GET['error'])): ?>
    <?php
    $message = '';
    switch ($_GET['error']) {
        case '1':
            $message = 'Une erreur est survenue lors de la mise à jour du profil.';
            break;
        case '2':
            $message = 'Une erreur est survenue lors de la mise à jour de la photo de profil.';
            break;
        case '3':
            $message = 'Aucune photo de profil à supprimer.';
            break;
        case '4':
            $message = 'Une erreur est survenue lors de la suppression de la photo de profil.';
            break;
    }
    if ($message): ?>
        <div class="position-fixed bottom-0 end-0 p-3" style="z-index: 11">
            <div class="toast show shadow-sm" role="alert" aria-live="assertive" aria-atomic="true">
                <div class="toast-header bg-danger text-white">
                    <i class="bi bi-exclamation-circle me-2"></i>
                    <strong class="me-auto">Erreur</strong>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="toast" aria-label="Close"></button>
                </div>
                <div class="toast-body">
            <?php echo htmlspecialchars($message); ?>
                </div>
            </div>
        </div>
    <?php endif; ?>
<?php endif; ?>

<style>
/* Hero section */
.hero-bg-pattern {
    background-size: cover;
    z-index: 0;
}

.hero-section {
    min-height: 60vh;
    display: flex;
    align-items: center;
}

/* Backdrop blur */
.backdrop-blur {
    backdrop-filter: blur(5px);
    -webkit-backdrop-filter: blur(5px);
}

/* Animations */
.animate-pulse {
    animation: pulse 3s infinite ease-in-out;
}

@keyframes pulse {
    0% { transform: scale(1); opacity: 0.5; }
    50% { transform: scale(1.05); opacity: 0.7; }
    100% { transform: scale(1); opacity: 0.5; }
}

.animate-float {
    animation: float 6s infinite ease-in-out;
}

@keyframes float {
    0% { transform: translateY(0); }
    50% { transform: translateY(-20px); }
    100% { transform: translateY(0); }
}

.animate-pulse-badge {
    animation: pulse-badge 1.5s infinite;
}

@keyframes pulse-badge {
    0% { transform: scale(1); }
    50% { transform: scale(1.1); }
    100% { transform: scale(1); }
}

/* Transitions */
.card, .btn, .info-icon, .action-icon, .notification-icon, .article-icon {
    transition: all 0.3s ease;
}

.action-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 10px 20px rgba(0,0,0,0.1) !important;
}

.action-card:hover .action-icon,
.info-item:hover .info-icon, 
.notification-item:hover .notification-icon,
.article-item:hover .article-icon {
    transform: scale(1.1);
}

/* Profile image */
.profile-image-container {
    transition: all 0.3s ease;
}

.profile-image-container:hover {
    transform: scale(1.03);
    box-shadow: 0 10px 25px rgba(0,0,0,0.15) !important;
}

.object-fit-cover {
    object-fit: cover;
}

.profile-header {
    position: relative;
    background-color: #f8f9fa;
    padding: 2rem 0;
    margin-bottom: 2rem;
    border-radius: 0.5rem;
    overflow: hidden;
}

.profile-header::before {
    content: "";
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background-color: rgba(0, 157, 61, 0.08);
    z-index: 1;
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Initialisation de AOS pour les animations
    if (typeof AOS !== 'undefined') {
        AOS.init({
            duration: 800,
            easing: 'ease-out',
            once: true
        });
    }
    
    // Animation des compteurs
    const counterElements = document.querySelectorAll('.counter-value');
    if (counterElements.length > 0) {
        counterElements.forEach(function(counter) {
            const finalValue = parseInt(counter.textContent);
            let startValue = 0;
            const duration = 2000;
            const step = Math.ceil(finalValue / (duration / 20));
            
            function updateCounter() {
                startValue += step;
                if (startValue > finalValue) {
                    counter.textContent = finalValue;
                    return;
                }
                counter.textContent = startValue;
                setTimeout(updateCounter, 20);
            }
            
            updateCounter();
        });
    }
    
    // Auto-dismiss pour les toasts de succès/erreur
    const toasts = document.querySelectorAll('.toast');
    if (toasts.length > 0) {
        toasts.forEach(function(toast) {
            setTimeout(function() {
                toast.classList.remove('show');
            }, 5000);
        });
    }
});
</script>

<?php include '../includes/footer.php'; ?> 