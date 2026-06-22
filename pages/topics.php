<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';
require_once '../includes/auth.php';

// Vérifier si l'utilisateur est connecté
if (!isset($_SESSION['user_id'])) {
    $_SESSION['error_message'] = "Vous devez être connecté pour accéder au forum.";
    header('Location: /membre/connexion');
    exit();
}

// Filtres et tri
$category_id = isset($_GET['category']) ? (int)$_GET['category'] : null;
$tag = isset($_GET['tag']) ? trim($_GET['tag']) : null;
$sort = isset($_GET['sort']) ? $_GET['sort'] : 'recent';
$status = isset($_GET['status']) ? $_GET['status'] : 'all';
$search = isset($_GET['search']) ? trim($_GET['search']) : null;

// Pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 10; // Nombre de sujets par page
$offset = ($page - 1) * $limit;

// Construction de la requête
$where_clauses = [];
$params = [];

if ($category_id) {
    $where_clauses[] = "ft.category_id = ?";
    $params[] = $category_id;
}

if ($tag) {
    $where_clauses[] = "ft.tags LIKE ?";
    $params[] = "%$tag%";
}

if ($search) {
    $where_clauses[] = "(ft.title LIKE ? OR ft.content LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if ($status === 'open') {
    $where_clauses[] = "ft.status = 'open'";
} elseif ($status === 'closed') {
    $where_clauses[] = "ft.status = 'closed'";
}

$where_sql = !empty($where_clauses) ? "WHERE " . implode(" AND ", $where_clauses) : "";

$order_sql = match($sort) {
    'replies' => "ORDER BY reply_count DESC, ft.last_reply_at DESC",
    'views' => "ORDER BY ft.views DESC, ft.last_reply_at DESC",
    'oldest' => "ORDER BY ft.created_at ASC",
    default => "ORDER BY ft.is_sticky DESC, ft.last_reply_at DESC"
};

// Récupérer les sujets
try {
    $sql = "
        SELECT ft.*, 
               fc.name as category_name,
               u.username as author_name,
               u.profile_image as author_image,
               (SELECT COUNT(*) FROM forum_replies WHERE topic_id = ft.id) as reply_count,
               (SELECT username FROM users WHERE id = ft.last_reply_by) as last_reply_author
        FROM forum_topics ft
        JOIN forum_categories fc ON ft.category_id = fc.id
        JOIN users u ON ft.user_id = u.id
        $where_sql
        $order_sql
        LIMIT ? OFFSET ?
    ";
    
    $stmt = $pdo->prepare($sql);
    $params[] = $limit;
    $params[] = $offset;
    $stmt->execute($params);
    $topics = $stmt->fetchAll();

    // Compter le nombre total de sujets
    $count_sql = "
        SELECT COUNT(*) 
        FROM forum_topics ft 
        JOIN forum_categories fc ON ft.category_id = fc.id
        $where_sql
    ";
    $stmt = $pdo->prepare($count_sql);
    array_pop($params); // Enlever offset
    array_pop($params); // Enlever limit
    $stmt->execute($params);
    $total_topics = $stmt->fetchColumn();
    $total_pages = ceil($total_topics / $limit);

    // Récupérer les catégories pour le filtre
    $categories = $pdo->query("SELECT * FROM forum_categories WHERE is_active = 1 ORDER BY name")->fetchAll();
    
    // Récupérer les tags populaires
    $popular_tags = $pdo->query("
        SELECT DISTINCT SUBSTRING_INDEX(SUBSTRING_INDEX(ft.tags, ',', n.n), ',', -1) as tag,
        COUNT(*) as count
        FROM forum_topics ft
        JOIN (
            SELECT 1 as n UNION SELECT 2 UNION SELECT 3 UNION SELECT 4 UNION SELECT 5
        ) n ON CHAR_LENGTH(ft.tags) - CHAR_LENGTH(REPLACE(ft.tags, ',', '')) >= n.n - 1
        WHERE ft.tags != ''
        GROUP BY tag
        ORDER BY count DESC
        LIMIT 15
    ")->fetchAll();
    
} catch (PDOException $e) {
    error_log("Erreur lors de la récupération des sujets : " . $e->getMessage());
    $topics = [];
    $total_pages = 0;
    $categories = [];
    $popular_tags = [];
}

$pageTitle = "Forum Scientifique - Discussions";
require_once '../includes/header.php';
?>

<main class="container-fluid px-4">
    <!-- En-tête du forum -->
    <div class="text-center mb-5">
        <h1 class="display-5 fw-bold mb-3">Forum Scientifique</h1>
        <p class="lead text-muted mx-auto" style="max-width: 700px;">
            Échangez avec la communauté scientifique, posez vos questions et partagez vos connaissances dans un espace de discussion ouvert.
        </p>
        <div class="mt-4">
            <a href="/forum/nouveau-sujet" class="btn btn-primary rounded-pill px-4 py-2 shadow-sm">
                <i class="bi bi-plus-circle me-2"></i>Nouveau Sujet
            </a>
        </div>
    </div>

    <!-- Messages de succès/erreur -->
    <?php if (isset($_SESSION['success_message'])): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <?php 
            echo $_SESSION['success_message'];
            unset($_SESSION['success_message']);
            ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <div class="row g-4">
        <!-- Sidebar gauche (filtres) -->
        <div class="col-lg-3">
            <div class="card shadow-sm border-0 rounded-4 mb-4">
                <div class="card-header bg-white border-0 pt-4 pb-0">
                    <h2 class="h5 fw-bold mb-0">Filtres</h2>
                </div>
                <div class="card-body pt-3">
                    <form method="GET" action="/forum/sujets" class="forum-filters">
                        <!-- Recherche -->
                        <div class="mb-3">
                            <label for="search" class="form-label fw-medium">Rechercher</label>
                            <div class="input-group">
                                <input type="text" class="form-control rounded-pill rounded-end" id="search" name="search" 
                                       value="<?php echo htmlspecialchars($search ?? ''); ?>" placeholder="Mots-clés...">
                                <button class="btn btn-primary rounded-pill rounded-start" type="submit">
                                    <i class="bi bi-search"></i>
                                </button>
                            </div>
                        </div>
                        
                        <!-- Catégorie -->
                        <div class="mb-3">
                            <label for="category" class="form-label fw-medium">Catégorie</label>
                            <select class="form-select rounded-pill" id="category" name="category">
                                <option value="">Toutes les catégories</option>
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?php echo $cat['id']; ?>" <?php echo $category_id == $cat['id'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($cat['name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <!-- Tri -->
                        <div class="mb-3">
                            <label for="sort" class="form-label fw-medium">Trier par</label>
                            <select class="form-select rounded-pill" id="sort" name="sort">
                                <option value="recent" <?php echo $sort === 'recent' ? 'selected' : ''; ?>>Plus récents</option>
                                <option value="replies" <?php echo $sort === 'replies' ? 'selected' : ''; ?>>Plus de réponses</option>
                                <option value="views" <?php echo $sort === 'views' ? 'selected' : ''; ?>>Plus vus</option>
                                <option value="oldest" <?php echo $sort === 'oldest' ? 'selected' : ''; ?>>Plus anciens</option>
                            </select>
                        </div>
                        
                        <!-- Statut -->
                        <div class="mb-3">
                            <label for="status" class="form-label fw-medium">Statut</label>
                            <select class="form-select rounded-pill" id="status" name="status">
                                <option value="all" <?php echo $status === 'all' ? 'selected' : ''; ?>>Tous</option>
                                <option value="open" <?php echo $status === 'open' ? 'selected' : ''; ?>>Ouverts</option>
                                <option value="closed" <?php echo $status === 'closed' ? 'selected' : ''; ?>>Fermés</option>
                            </select>
                        </div>
                        
                        <div class="d-grid gap-2 mt-4">
                            <button type="submit" class="btn btn-primary rounded-pill">
                                <i class="bi bi-funnel me-2"></i>Appliquer les filtres
                            </button>
                            <a href="/forum/sujets" class="btn btn-outline-secondary rounded-pill">
                                <i class="bi bi-arrow-counterclockwise me-2"></i>Réinitialiser
                            </a>
                        </div>
                    </form>
                </div>
            </div>
            
            <!-- Tags populaires -->
            <?php if (!empty($popular_tags)): ?>
            <div class="card shadow-sm border-0 rounded-4">
                <div class="card-header bg-white border-0 pt-4 pb-0">
                    <h3 class="h5 fw-bold mb-0">Tags populaires</h3>
                </div>
                <div class="card-body pt-3">
                    <div class="d-flex flex-wrap gap-2">
                        <?php foreach ($popular_tags as $tag_item): ?>
                            <?php $tag_text = trim($tag_item['tag']); ?>
                            <?php if (!empty($tag_text)): ?>
                                <a href="/forum/sujets?tag=<?php echo urlencode($tag_text); ?>" 
                                   class="badge bg-info bg-opacity-10 text-info text-decoration-none px-3 py-2 rounded-pill">
                                    <?php echo htmlspecialchars($tag_text); ?>
                                    <span class="ms-1 badge bg-info rounded-pill"><?php echo $tag_item['count']; ?></span>
                                </a>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
            <?php endif; ?>
        </div>
        
        <!-- Liste des sujets -->
        <div class="col-lg-9">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2 class="h5 mb-0 fw-bold">
                    <?php if ($category_id): ?>
                        Sujets dans <?php echo htmlspecialchars($categories[array_search($category_id, array_column($categories, 'id'))]['name'] ?? 'cette catégorie'); ?>
                    <?php elseif ($tag): ?>
                        Sujets avec le tag <span class="badge bg-info text-white"><?php echo htmlspecialchars($tag); ?></span>
                    <?php elseif ($search): ?>
                        Résultats pour <span class="text-primary">"<?php echo htmlspecialchars($search); ?>"</span>
                    <?php else: ?>
                        Tous les sujets
                    <?php endif; ?>
                    <span class="badge bg-secondary bg-opacity-10 text-secondary ms-2"><?php echo number_format($total_topics); ?></span>
                </h2>
                
                <a href="/forum/nouveau-sujet" class="btn btn-primary btn-sm rounded-pill px-3">
                    <i class="bi bi-plus-circle me-1"></i> Nouveau
                </a>
            </div>

            <?php if (!empty($topics)): ?>
                <div class="topic-list">
                    <?php foreach ($topics as $index => $topic): ?>
                        <div class="card topic-card shadow-sm border-0 rounded-4 mb-3" id="topic-<?php echo $topic['id']; ?>"
                             data-aos="fade-up" data-aos-delay="<?php echo $index * 50; ?>">
                            <div class="card-body p-0">
                                <div class="row g-0">
                                    <!-- Status indicator (left side) -->
                                    <div class="col-auto px-3 py-4 text-center d-none d-md-flex flex-column justify-content-center align-items-center border-end" style="width: 80px;">
                                        <?php if ($topic['is_sticky']): ?>
                                            <div class="rounded-circle p-2 mb-2" style="background-color: rgba(255, 193, 7, 0.1);">
                                                <i class="bi bi-pin-angle-fill text-warning fs-4"></i>
                                            </div>
                                            <span class="badge bg-warning text-dark">Épinglé</span>
                                        <?php elseif ($topic['status'] === 'closed'): ?>
                                            <div class="rounded-circle p-2 mb-2" style="background-color: rgba(108, 117, 125, 0.1);">
                                                <i class="bi bi-lock-fill text-secondary fs-4"></i>
                                            </div>
                                            <span class="badge bg-secondary">Fermé</span>
                                        <?php else: ?>
                                            <div class="rounded-circle p-2 mb-2" style="background-color: rgba(25, 135, 84, 0.1);">
                                                <i class="bi bi-chat-dots-fill text-success fs-4"></i>
                                            </div>
                                            <span class="badge bg-success">Actif</span>
                                        <?php endif; ?>
                                    </div>
                                    
                                    <!-- Topic content (middle) -->
                                    <div class="col p-4">
                                        <div class="d-flex align-items-center mb-2">
                                            <span class="badge bg-primary rounded-pill me-2">
                                                <?php echo htmlspecialchars($topic['category_name']); ?>
                                            </span>
                                            <?php if ($topic['is_sticky']): ?>
                                                <span class="badge bg-warning text-dark d-inline-block d-md-none me-2">Épinglé</span>
                                            <?php endif; ?>
                                            <?php if ($topic['status'] === 'closed'): ?>
                                                <span class="badge bg-secondary d-inline-block d-md-none">Fermé</span>
                                            <?php endif; ?>
                                        </div>
                                        
                                        <h3 class="h5 fw-bold mb-2">
                                            <a href="/forum/sujet/<?php echo $topic['id']; ?>" class="text-decoration-none text-dark topic-title">
                                                <?php echo htmlspecialchars($topic['title']); ?>
                                            </a>
                                        </h3>
                                        
                                        <p class="text-muted small mb-2">
                                            <img src="<?php echo !empty($topic['author_image']) ? '../uploads/profiles/' . htmlspecialchars($topic['author_image']) : '../assets/images/default-avatar.png'; ?>" 
                                                 class="rounded-circle me-1" width="24" height="24" alt="">
                                            Par <strong><?php echo htmlspecialchars($topic['author_name']); ?></strong>
                                            • <?php echo date('d/m/Y', strtotime($topic['created_at'])); ?>
                                            <?php if ($topic['reply_count'] > 0 && $topic['last_reply_author']): ?>
                                                • Dernière réponse par <strong><?php echo htmlspecialchars($topic['last_reply_author']); ?></strong>
                                                (<?php echo date('d/m/Y', strtotime($topic['last_reply_at'])); ?>)
                                            <?php endif; ?>
                                        </p>
                                        
                                        <?php if ($topic['tags']): ?>
                                            <div class="mt-2 d-flex flex-wrap gap-1 topic-tags">
                                                <?php foreach (explode(',', $topic['tags']) as $tag_text): ?>
                                                    <?php $tag_text = trim($tag_text); ?>
                                                    <?php if (!empty($tag_text)): ?>
                                                        <a href="/forum/sujets?tag=<?php echo urlencode($tag_text); ?>" class="badge bg-info bg-opacity-10 text-info text-decoration-none py-1 px-2 rounded-pill">
                                                            <?php echo htmlspecialchars($tag_text); ?>
                                                        </a>
                                                    <?php endif; ?>
                                                <?php endforeach; ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                    
                                    <!-- Topic stats (right side) -->
                                    <div class="col-auto p-4 text-center border-start d-none d-lg-flex flex-column justify-content-center" style="width: 120px;">
                                        <div class="mb-3">
                                            <div class="h5 mb-0"><?php echo number_format($topic['reply_count']); ?></div>
                                            <div class="small text-muted">Réponses</div>
                                        </div>
                                        <div>
                                            <div class="h5 mb-0"><?php echo number_format($topic['views']); ?></div>
                                            <div class="small text-muted">Vues</div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <!-- Pagination -->
                <?php if ($total_pages > 1): ?>
                    <nav aria-label="Pagination des sujets" class="mt-4">
                        <ul class="pagination justify-content-center">
                            <?php if ($page > 1): ?>
                                <li class="page-item">
                                    <a class="page-link rounded-pill" href="/forum/sujets?page=<?php echo $page - 1; ?><?php echo $category_id ? '&category='.$category_id : ''; ?><?php echo $tag ? '&tag='.urlencode($tag) : ''; ?><?php echo $sort ? '&sort='.$sort : ''; ?><?php echo $status ? '&status='.$status : ''; ?><?php echo $search ? '&search='.urlencode($search) : ''; ?>">
                                        <i class="bi bi-chevron-left"></i>
                                    </a>
                                </li>
                            <?php endif; ?>

                            <?php
                            // Afficher un nombre limité de liens de pages
                            $range = 2; // Combien de pages avant et après la page courante
                            $start_page = max(1, $page - $range);
                            $end_page = min($total_pages, $page + $range);
                            
                            // Toujours afficher la première page
                            if ($start_page > 1) {
                                echo '<li class="page-item"><a class="page-link rounded-pill" href="/forum/sujets?page=1'
                                    . ($category_id ? '&category='.$category_id : '')
                                    . ($tag ? '&tag='.urlencode($tag) : '')
                                    . ($sort ? '&sort='.$sort : '')
                                    . ($status ? '&status='.$status : '')
                                    . ($search ? '&search='.urlencode($search) : '')
                                    . '">1</a></li>';
                                if ($start_page > 2) {
                                    echo '<li class="page-item disabled"><a class="page-link rounded-pill" href="#">...</a></li>';
                                }
                            }
                            
                            // Pages dans la plage
                            for ($i = $start_page; $i <= $end_page; $i++) {
                                echo '<li class="page-item ' . ($i === $page ? 'active' : '') . '">'
                                    . '<a class="page-link rounded-pill" href="/forum/sujets?page=' . $i 
                                    . ($category_id ? '&category='.$category_id : '')
                                    . ($tag ? '&tag='.urlencode($tag) : '')
                                    . ($sort ? '&sort='.$sort : '')
                                    . ($status ? '&status='.$status : '')
                                    . ($search ? '&search='.urlencode($search) : '')
                                    . '">' . $i . '</a></li>';
                            }
                            
                            // Toujours afficher la dernière page
                            if ($end_page < $total_pages) {
                                if ($end_page < $total_pages - 1) {
                                    echo '<li class="page-item disabled"><a class="page-link rounded-pill" href="#">...</a></li>';
                                }
                                echo '<li class="page-item"><a class="page-link rounded-pill" href="/forum/sujets?page=' . $total_pages
                                    . ($category_id ? '&category='.$category_id : '')
                                    . ($tag ? '&tag='.urlencode($tag) : '')
                                    . ($sort ? '&sort='.$sort : '')
                                    . ($status ? '&status='.$status : '')
                                    . ($search ? '&search='.urlencode($search) : '')
                                    . '">' . $total_pages . '</a></li>';
                            }
                            ?>

                            <?php if ($page < $total_pages): ?>
                                <li class="page-item">
                                    <a class="page-link rounded-pill" href="/forum/sujets?page=<?php echo $page + 1; ?><?php echo $category_id ? '&category='.$category_id : ''; ?><?php echo $tag ? '&tag='.urlencode($tag) : ''; ?><?php echo $sort ? '&sort='.$sort : ''; ?><?php echo $status ? '&status='.$status : ''; ?><?php echo $search ? '&search='.urlencode($search) : ''; ?>">
                                        <i class="bi bi-chevron-right"></i>
                                    </a>
                                </li>
                            <?php endif; ?>
                        </ul>
                    </nav>
                <?php endif; ?>
            <?php else: ?>
                <!-- Aucun sujet trouvé -->
                <div class="card shadow-sm border-0 rounded-4">
                    <div class="card-body p-5 text-center">
                        <div class="py-4">
                            <i class="bi bi-search text-muted" style="font-size: 4rem;"></i>
                            <h3 class="mt-4 mb-3 fw-bold">Aucun sujet trouvé</h3>
                            <p class="text-muted mb-4">
                                <?php if ($search): ?>
                                    Aucun sujet ne correspond à votre recherche "<strong><?php echo htmlspecialchars($search); ?></strong>".
                                <?php elseif ($category_id): ?>
                                    Aucun sujet n'existe encore dans cette catégorie.
                                <?php elseif ($tag): ?>
                                    Aucun sujet n'est associé au tag "<strong><?php echo htmlspecialchars($tag); ?></strong>".
                                <?php else: ?>
                                    Aucun sujet n'a encore été créé dans le forum.
                                <?php endif; ?>
                            </p>
                            <div class="d-flex justify-content-center gap-3">
                                <?php if ($search || $category_id || $tag || $status !== 'all' || $sort !== 'recent'): ?>
                                    <a href="/forum/sujets" class="btn btn-outline-secondary rounded-pill px-4">
                                        <i class="bi bi-arrow-counterclockwise me-2"></i>Réinitialiser les filtres
                                    </a>
                                <?php endif; ?>
                                <a href="/forum/nouveau-sujet" class="btn btn-primary rounded-pill px-4">
                                    <i class="bi bi-plus-circle me-2"></i>Créer un nouveau sujet
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</main>

<style>
/* Styles généraux */
.topic-card {
    transition: transform 0.2s ease-in-out, box-shadow 0.2s ease-in-out;
}
.topic-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 .5rem 1rem rgba(0,0,0,.1) !important;
}

/* Style des titres de sujets */
.topic-title {
    color: #212529 !important;
    transition: color 0.2s ease;
}
.topic-title:hover {
    color: #0d6efd !important;
}

/* Badge tags */
.topic-tags .badge {
    transition: all 0.2s ease;
}
.topic-tags .badge:hover {
    background-color: rgba(13, 202, 240, 0.2) !important;
    transform: translateY(-2px);
}

/* Pagination améliorée */
.pagination .page-link {
    color: #0d6efd;
    background-color: #fff;
    border-color: #dee2e6;
    transition: all 0.2s ease;
}
.pagination .page-link:hover {
    background-color: #f0f0f0;
    border-color: #dee2e6;
}
.pagination .page-item.active .page-link {
    background-color: #0d6efd;
    border-color: #0d6efd;
    color: white;
}

/* Formulaire de filtres */
.forum-filters .form-control:focus,
.forum-filters .form-select:focus {
    box-shadow: 0 0 0 0.25rem rgba(13, 110, 253, 0.15);
    border-color: #86b7fe;
}

/* Animation pour le chargement des sujets */
@keyframes fadeIn {
    from { opacity: 0; transform: translateY(10px); }
    to { opacity: 1; transform: translateY(0); }
}
.topic-list .topic-card {
    animation: fadeIn 0.3s ease-out forwards;
}
</style>

<script>
// Soumission automatique du formulaire lors du changement des filtres (optionnel)
document.addEventListener('DOMContentLoaded', function() {
    // Pour une expérience utilisateur plus fluide, on peut activer ceci:
    /*
    document.querySelectorAll('#category, #sort, #status').forEach(function(element) {
        element.addEventListener('change', function() {
            this.form.submit();
        });
    });
    */
    
    // Animation subtle pour les cartes au chargement
    document.querySelectorAll('.topic-card').forEach((card, index) => {
        card.style.opacity = '0';
        card.style.transform = 'translateY(10px)';
        setTimeout(() => {
            card.style.transition = 'opacity 0.3s ease, transform 0.3s ease';
            card.style.opacity = '1';
            card.style.transform = 'translateY(0)';
        }, 100 + (index * 50));
    });
});
</script>

<?php require_once '../includes/footer.php'; ?>