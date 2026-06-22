<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';
require_once '../includes/auth.php';

// Vérifier si l'utilisateur est connecté
if (!isset($_SESSION['user_id'])) {
    header('Location: /membre/connexion');
    exit();
}

// Récupérer les informations de l'utilisateur
try {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch();
} catch (PDOException $e) {
    error_log("Erreur lors de la récupération des informations utilisateur : " . $e->getMessage());
    header('Location: /membre/connexion');
    exit();
}

// Récupérer les catégories du forum
try {
    $stmt = $pdo->query("
        SELECT fc.*, 
               COUNT(ft.id) as topic_count,
               (SELECT COUNT(fr.id) 
                FROM forum_replies fr 
                JOIN forum_topics ft2 ON fr.topic_id = ft2.id 
                WHERE ft2.category_id = fc.id) as reply_count,
               (SELECT ft3.title 
                FROM forum_topics ft3 
                WHERE ft3.category_id = fc.id 
                ORDER BY ft3.last_reply_at DESC 
                LIMIT 1) as last_topic_title,
               (SELECT ft3.id 
                FROM forum_topics ft3 
                WHERE ft3.category_id = fc.id 
                ORDER BY ft3.last_reply_at DESC 
                LIMIT 1) as last_topic_id,
               (SELECT ft3.last_reply_at 
                FROM forum_topics ft3 
                WHERE ft3.category_id = fc.id 
                ORDER BY ft3.last_reply_at DESC 
                LIMIT 1) as last_reply_date
        FROM forum_categories fc
        LEFT JOIN forum_topics ft ON fc.id = ft.category_id
        WHERE fc.is_active = 1
        GROUP BY fc.id
        ORDER BY fc.order ASC, fc.name ASC
    ");
    $categories = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log("Erreur lors de la récupération des catégories : " . $e->getMessage());
    $categories = [];
}

// Récupérer les sujets récents
try {
    $stmt = $pdo->query("
        SELECT ft.*, 
               u.username as author_name,
               fc.name as category_name,
               (SELECT COUNT(*) FROM forum_replies WHERE topic_id = ft.id) as reply_count,
               (SELECT username FROM users WHERE id = ft.last_reply_by) as last_reply_author
        FROM forum_topics ft
        JOIN users u ON ft.user_id = u.id
        JOIN forum_categories fc ON ft.category_id = fc.id
        WHERE ft.status = 'open'
        ORDER BY ft.last_reply_at DESC
        LIMIT 10
    ");
    $recent_topics = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log("Erreur lors de la récupération des sujets récents : " . $e->getMessage());
    $recent_topics = [];
}

// Récupérer les statistiques du forum
try {
    $stats = [
        'total_topics' => $pdo->query("SELECT COUNT(*) FROM forum_topics")->fetchColumn(),
        'total_replies' => $pdo->query("SELECT COUNT(*) FROM forum_replies")->fetchColumn(),
        'total_users' => $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn(),
        'newest_user' => $pdo->query("SELECT username FROM users ORDER BY created_at DESC LIMIT 1")->fetchColumn()
    ];
} catch (PDOException $e) {
    error_log("Erreur lors de la récupération des statistiques : " . $e->getMessage());
    $stats = [
        'total_topics' => 0,
        'total_replies' => 0,
        'total_users' => 0,
        'newest_user' => 'Inconnu'
    ];
}

// Définir le titre de la page
$pageTitle = "Forum Scientifique";

// Inclure le header
require_once '../includes/header.php';
?>

<main class="container-fluid px-4">
    <!-- Section Héro -->
    <section class="hero-section py-5 position-relative overflow-hidden">
        <div class="hero-bg-pattern position-absolute top-0 start-0 w-100 h-100 opacity-10"></div>
        
        <div class="container">
            <div class="row align-items-center">
                <div class="col-lg-6" data-aos="fade-right">
                    <h1 class="display-4 fw-bold mb-4">
                        <span class="text-gradient">Forum</span> Scientifique
                    </h1>
                    <p class="lead mb-4">
                        Rejoignez la communauté scientifique et participez aux discussions sur les dernières avancées de la recherche.
                    </p>
                    <div class="d-flex gap-3">
                        <a href="#categories" class="btn btn-primary btn-lg rounded-pill px-4">
                            <i class="bi bi-grid-3x3 me-2"></i>Explorer
                        </a>
                        <a href="/forum/nouveau-sujet" class="btn btn-outline-primary btn-lg rounded-pill px-4">
                            <i class="bi bi-plus-circle me-2"></i>Créer un sujet
                        </a>
                    </div>
                </div>
                <div class="col-lg-6" data-aos="fade-left">
                    <div class="hero-image-container position-relative">
                        <img src="../assets/images/forum.png" alt="Forum Scientifique" class="img-fluid rounded-4 shadow-lg">
                        <div class="position-absolute top-0 start-0 translate-middle badge bg-primary p-3 rounded-pill animate-float">
                            <i class="bi bi-chat-dots fs-4"></i>
                        </div>
                        <div class="position-absolute bottom-0 end-0 translate-middle badge bg-success p-2 rounded-pill animate-float" style="animation-delay: 0.5s">
                            <i class="bi bi-people fs-5"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <div class="row justify-content-center">
        <div class="col-12 col-xl-10">
            <div class="row g-4">
                <!-- Colonne principale -->
                <div class="col-lg-8">
                    <!-- Catégories -->
                    <div class="card shadow-sm border-0 rounded-4 mb-4" data-aos="fade-up">
                        <div class="card-header bg-white py-3 border-0">
                            <h2 class="h5 mb-0 d-flex align-items-center">
                                <i class="bi bi-grid-3x3-gap text-primary me-2"></i>
                                Catégories
                            </h2>
                        </div>
                        <div class="card-body p-0">
                            <?php if (!empty($categories)): ?>
                                <div class="list-group list-group-flush">
                                    <?php foreach ($categories as $category): ?>
                                        <div class="list-group-item border-0 p-4 hover-effect" data-aos="fade-up">
                                            <div class="d-flex justify-content-between align-items-center">
                                                <div class="d-flex align-items-center">
                                                    <div class="category-icon me-3">
                                                        <div class="bg-primary bg-opacity-10 rounded-circle p-3">
                                                            <i class="bi bi-folder text-primary fs-4"></i>
                                                        </div>
                                                    </div>
                                                    <div>
                                                        <h3 class="h6 mb-1">
                                                            <a href="/forum/categorie/<?php echo urlencode(strtolower(str_replace(' ', '-', $category['name']))); ?>" class="text-dark text-decoration-none hover-link">
                                                                <?php echo htmlspecialchars($category['name']); ?>
                                                            </a>
                                                        </h3>
                                                        <p class="text-muted small mb-0">
                                                            <?php echo htmlspecialchars($category['description']); ?>
                                                        </p>
                                                    </div>
                                                </div>
                                                <div class="text-end">
                                                    <div class="d-flex align-items-center">
                                                        <div class="me-4">
                                                            <span class="badge bg-primary rounded-pill">
                                                                <?php echo $category['topic_count']; ?> sujets
                                                            </span>
                                                        </div>
                                                        <div>
                                                            <span class="badge bg-success rounded-pill">
                                                                <?php echo $category['reply_count']; ?> réponses
                                                            </span>
                                                        </div>
                                                    </div>
                                                    <?php if ($category['last_topic_title']): ?>
                                                        <small class="text-muted d-block mt-2">
                                                            Dernier sujet : 
                                                            <a href="/forum/sujet/<?php echo $category['last_topic_id'] ?? $category['id']; ?>" class="text-decoration-none hover-link">
                                                                <?php echo htmlspecialchars($category['last_topic_title']); ?>
                                                            </a>
                                                            <br>
                                                            <small>
                                                                <?php echo date('d/m/Y H:i', strtotime($category['last_reply_date'])); ?>
                                                            </small>
                                                        </small>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php else: ?>
                                <div class="text-center py-5">
                                    <i class="bi bi-folder-x text-muted opacity-25" style="font-size: 3rem;"></i>
                                    <p class="text-muted mt-3 mb-0">Aucune catégorie disponible</p>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Sujets récents -->
                    <div class="card shadow-sm border-0 rounded-4 mb-4" data-aos="fade-up">
                        <div class="card-header bg-white py-3 border-0 d-flex justify-content-between align-items-center">
                            <h2 class="h5 mb-0 d-flex align-items-center">
                                <i class="bi bi-clock-history text-primary me-2"></i>
                                Sujets récents
                            </h2>
                            <a href="/forum" class="btn btn-sm btn-primary rounded-pill px-3">
                                <i class="bi bi-arrow-right"></i> Voir tous
                            </a>
                        </div>
                        <div class="card-body p-0">
                            <?php if (!empty($recent_topics)): ?>
                                <div class="list-group list-group-flush">
                                    <?php foreach ($recent_topics as $topic): ?>
                                        <div class="list-group-item border-0 p-4 hover-effect" data-aos="fade-up">
                                            <div class="d-flex justify-content-between align-items-start">
                                                <div class="d-flex align-items-start">
                                                    <div class="topic-icon me-3">
                                                        <?php if ($topic['is_sticky']): ?>
                                                            <div class="bg-warning bg-opacity-10 rounded-circle p-2">
                                                                <i class="bi bi-pin-angle-fill text-warning"></i>
                                                            </div>
                                                        <?php elseif ($topic['is_announcement']): ?>
                                                            <div class="bg-danger bg-opacity-10 rounded-circle p-2">
                                                                <i class="bi bi-megaphone-fill text-danger"></i>
                                                            </div>
                                                        <?php else: ?>
                                                            <div class="bg-primary bg-opacity-10 rounded-circle p-2">
                                                                <i class="bi bi-chat-dots-fill text-primary"></i>
                                                            </div>
                                                        <?php endif; ?>
                                                    </div>
                                                    <div>
                                                        <h4 class="h6 mb-1">
                                                            <a href="/forum/sujet/<?php echo $topic['id']; ?>" class="text-dark text-decoration-none hover-link">
                                                                <?php echo htmlspecialchars($topic['title']); ?>
                                                            </a>
                                                        </h4>
                                                        <div class="d-flex align-items-center mb-2">
                                                            <span class="badge bg-light text-dark me-2">
                                                                <?php echo htmlspecialchars($topic['category_name']); ?>
                                                            </span>
                                                            <small class="text-muted">
                                                                Par <?php echo htmlspecialchars($topic['author_name']); ?>
                                                                le <?php echo date('d/m/Y H:i', strtotime($topic['created_at'])); ?>
                                                            </small>
                                                        </div>
                                                        <?php if ($topic['tags']): ?>
                                                            <div class="mb-2">
                                                                <?php foreach (explode(',', $topic['tags']) as $tag): ?>
                                                                    <span class="badge bg-info bg-opacity-10 text-info me-1">
                                                                        <?php echo htmlspecialchars(trim($tag)); ?>
                                                                    </span>
                                                                <?php endforeach; ?>
                                                            </div>
                                                        <?php endif; ?>
                                                    </div>
                                                </div>
                                                <div class="text-end">
                                                    <div class="d-flex align-items-center">
                                                        <div class="me-3">
                                                            <span class="badge bg-primary rounded-pill">
                                                                <?php echo $topic['reply_count']; ?> réponses
                                                            </span>
                                                        </div>
                                                        <?php if ($topic['last_reply_author']): ?>
                                                            <small class="text-muted">
                                                                Dernière réponse par <?php echo htmlspecialchars($topic['last_reply_author']); ?>
                                                            </small>
                                                        <?php endif; ?>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php else: ?>
                                <div class="text-center py-5">
                                    <i class="bi bi-chat-dots text-muted opacity-25" style="font-size: 3rem;"></i>
                                    <p class="text-muted mt-3 mb-0">Aucun sujet récent</p>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Sidebar -->
                <div class="col-lg-4">
                    <!-- Statistiques -->
                    <div class="card shadow-sm border-0 rounded-4 mb-4" data-aos="fade-up">
                        <div class="card-header bg-white py-3 border-0">
                            <h2 class="h5 mb-0 d-flex align-items-center">
                                <i class="bi bi-graph-up text-primary me-2"></i>
                                Statistiques
                            </h2>
                        </div>
                        <div class="card-body">
                            <div class="row g-3">
                                <div class="col-6">
                                    <div class="stats-card p-3 rounded-4 bg-light bg-opacity-50">
                                        <div class="d-flex justify-content-between align-items-center mb-2">
                                            <div class="stats-icon-container rounded-circle bg-primary bg-opacity-10 p-2">
                                                <i class="bi bi-chat-dots text-primary"></i>
                                            </div>
                                            <span class="fs-4 fw-bold text-primary"><?php echo $stats['total_topics']; ?></span>
                                        </div>
                                        <h6 class="stats-title fw-medium mb-0">Sujets</h6>
                                    </div>
                                </div>
                                <div class="col-6">
                                    <div class="stats-card p-3 rounded-4 bg-light bg-opacity-50">
                                        <div class="d-flex justify-content-between align-items-center mb-2">
                                            <div class="stats-icon-container rounded-circle bg-success bg-opacity-10 p-2">
                                                <i class="bi bi-reply text-success"></i>
                                            </div>
                                            <span class="fs-4 fw-bold text-success"><?php echo $stats['total_replies']; ?></span>
                                        </div>
                                        <h6 class="stats-title fw-medium mb-0">Réponses</h6>
                                    </div>
                                </div>
                                <div class="col-6">
                                    <div class="stats-card p-3 rounded-4 bg-light bg-opacity-50">
                                        <div class="d-flex justify-content-between align-items-center mb-2">
                                            <div class="stats-icon-container rounded-circle bg-info bg-opacity-10 p-2">
                                                <i class="bi bi-people text-info"></i>
                                            </div>
                                            <span class="fs-4 fw-bold text-info"><?php echo $stats['total_users']; ?></span>
                                        </div>
                                        <h6 class="stats-title fw-medium mb-0">Membres</h6>
                                    </div>
                                </div>
                                <div class="col-6">
                                    <div class="stats-card p-3 rounded-4 bg-light bg-opacity-50">
                                        <div class="d-flex justify-content-between align-items-center mb-2">
                                            <div class="stats-icon-container rounded-circle bg-warning bg-opacity-10 p-2">
                                                <i class="bi bi-person-plus text-warning"></i>
                                            </div>
                                            <span class="fs-4 fw-bold text-warning"><?php echo htmlspecialchars($stats['newest_user']); ?></span>
                                        </div>
                                        <h6 class="stats-title fw-medium mb-0">Dernier membre</h6>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Actions rapides -->
                    <div class="card shadow-sm border-0 rounded-4 mb-4" data-aos="fade-up">
                        <div class="card-header bg-white py-3 border-0">
                            <h2 class="h5 mb-0 d-flex align-items-center">
                                <i class="bi bi-lightning-charge text-primary me-2"></i>
                                Actions rapides
                            </h2>
                        </div>
                        <div class="card-body">
                            <div class="d-grid gap-2">
                                <a href="/forum/nouveau-sujet" class="btn btn-primary rounded-pill">
                                    <i class="bi bi-plus-circle me-2"></i>Nouveau sujet
                                </a>
                                <a href="/forum/mes-sujets" class="btn btn-outline-primary rounded-pill">
                                    <i class="bi bi-person-lines-fill me-2"></i>Mes sujets
                                </a>
                                <a href="/forum/mes-reponses" class="btn btn-outline-primary rounded-pill">
                                    <i class="bi bi-reply-all me-2"></i>Mes réponses
                                </a>
                                <a href="/recherche?section=forum" class="btn btn-outline-primary rounded-pill">
                                    <i class="bi bi-search me-2"></i>Rechercher
                                </a>
                            </div>
                        </div>
                    </div>

                    <!-- Membres en ligne -->
                    <div class="card shadow-sm border-0 rounded-4" data-aos="fade-up">
                        <div class="card-header bg-white py-3 border-0">
                            <h2 class="h5 mb-0 d-flex align-items-center">
                                <i class="bi bi-circle-fill text-success me-2"></i>
                                Membres en ligne
                            </h2>
                        </div>
                        <div class="card-body">
                            <?php
                            try {
                                $stmt = $pdo->query("
                                    SELECT u.username, u.role, u.last_login
                                    FROM users u
                                    WHERE u.last_login >= DATE_SUB(NOW(), INTERVAL 15 MINUTE)
                                    ORDER BY u.last_login DESC
                                    LIMIT 10
                                ");
                                $online_users = $stmt->fetchAll();
                            } catch (PDOException $e) {
                                error_log("Erreur lors de la récupération des utilisateurs en ligne : " . $e->getMessage());
                                $online_users = [];
                            }
                            ?>
                            <?php if (!empty($online_users)): ?>
                                <div class="list-group list-group-flush">
                                    <?php foreach ($online_users as $online_user): ?>
                                        <div class="list-group-item border-0 px-0 py-2">
                                            <div class="d-flex align-items-center">
                                                <div class="flex-shrink-0">
                                                    <div class="avatar-circle bg-primary text-white d-flex align-items-center justify-content-center rounded-circle" style="width: 32px; height: 32px;">
                                                        <i class="bi bi-person"></i>
                                                    </div>
                                                </div>
                                                <div class="flex-grow-1 ms-2">
                                                    <span class="fw-medium"><?php echo htmlspecialchars($online_user['username']); ?></span>
                                                    <?php if ($online_user['role'] === 'admin'): ?>
                                                        <span class="badge bg-danger ms-1">Admin</span>
                                                    <?php endif; ?>
                                                </div>
                                                <small class="text-muted">
                                                    <?php echo date('H:i', strtotime($online_user['last_login'])); ?>
                                                </small>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php else: ?>
                                <p class="text-muted mb-0">Aucun membre en ligne</p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

<style>
/* Styles généraux */
:root {
    --primary-gradient: linear-gradient(135deg, #0d6efd 0%, #0dcaf0 100%);
    --success-gradient: linear-gradient(135deg, #198754 0%, #20c997 100%);
    --info-gradient: linear-gradient(135deg, #0dcaf0 0%, #0d6efd 100%);
    --warning-gradient: linear-gradient(135deg, #ffc107 0%, #fd7e14 100%);
}

.text-gradient {
    background: var(--primary-gradient);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
}

/* Animations */
@keyframes float {
    0% { transform: translateY(0px); }
    50% { transform: translateY(-10px); }
    100% { transform: translateY(0px); }
}

.animate-float {
    animation: float 3s ease-in-out infinite;
}

/* Effets de survol */
.hover-effect {
    transition: all 0.3s ease;
}

.hover-effect:hover {
    transform: translateY(-2px);
    background-color: rgba(var(--bs-primary-rgb), 0.05);
}

.hover-link {
    transition: all 0.3s ease;
}

.hover-link:hover {
    color: var(--bs-primary) !important;
}

/* Cartes de statistiques */
.stats-card {
    transition: all 0.3s ease;
    border: 1px solid rgba(0,0,0,0.1);
}

.stats-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 10px 20px rgba(0,0,0,0.1);
}

.stats-icon-container {
    transition: all 0.3s ease;
}

.stats-card:hover .stats-icon-container {
    transform: scale(1.1);
}

/* Section héro */
.hero-section {
    background: linear-gradient(135deg, rgba(13, 110, 253, 0.1) 0%, rgba(13, 202, 240, 0.1) 100%);
    margin: -1rem -1.5rem 2rem;
    padding: 4rem 0;
}

.hero-image-container {
    position: relative;
    overflow: hidden;
    border-radius: 1rem;
}

.hero-image-container img {
    transition: all 0.3s ease;
}

.hero-image-container:hover img {
    transform: scale(1.02);
}

/* Badges */
.badge {
    transition: all 0.3s ease;
}

.badge:hover {
    transform: scale(1.05);
}

/* Icônes */
.category-icon, .topic-icon {
    transition: all 0.3s ease;
}

.list-group-item:hover .category-icon,
.list-group-item:hover .topic-icon {
    transform: scale(1.1);
}

/* Responsive */
@media (max-width: 768px) {
    .hero-section {
        padding: 2rem 0;
    }
    
    .hero-section h1 {
        font-size: 2.5rem;
    }
    
    .stats-card {
        margin-bottom: 1rem;
    }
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
});
</script>

<?php require_once '../includes/footer.php'; ?>