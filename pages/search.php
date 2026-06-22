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

// Paramètres de recherche
$query = isset($_GET['q']) ? trim($_GET['q']) : '';
$type = isset($_GET['type']) ? $_GET['type'] : 'topics';
$category_id = isset($_GET['category']) ? (int)$_GET['category'] : null;
$author = isset($_GET['author']) ? trim($_GET['author']) : '';
$date_from = isset($_GET['date_from']) ? $_GET['date_from'] : '';
$date_to = isset($_GET['date_to']) ? $_GET['date_to'] : '';

// Pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 15;
$offset = ($page - 1) * $limit;

// Construction de la requête
$where_clauses = [];
$params = [];

if ($query) {
    if ($type === 'topics') {
        $where_clauses[] = "(ft.title LIKE ? OR ft.content LIKE ?)";
        $params[] = "%$query%";
        $params[] = "%$query%";
    } else {
        $where_clauses[] = "fr.content LIKE ?";
        $params[] = "%$query%";
    }
}

if ($category_id) {
    $where_clauses[] = "ft.category_id = ?";
    $params[] = $category_id;
}

if ($author) {
    $where_clauses[] = "u.username LIKE ?";
    $params[] = "%$author%";
}

if ($date_from) {
    $where_clauses[] = "ft.created_at >= ?";
    $params[] = $date_from . " 00:00:00";
}

if ($date_to) {
    $where_clauses[] = "ft.created_at <= ?";
    $params[] = $date_to . " 23:59:59";
}

$where_sql = !empty($where_clauses) ? "WHERE " . implode(" AND ", $where_clauses) : "";

// Récupérer les résultats
try {
    if ($type === 'topics') {
        $sql = "
            SELECT ft.*, 
                   fc.name as category_name,
                   u.username as author_name,
                   (SELECT COUNT(*) FROM forum_replies WHERE topic_id = ft.id) as reply_count,
                   (SELECT username FROM users WHERE id = ft.last_reply_by) as last_reply_author
            FROM forum_topics ft
            JOIN forum_categories fc ON ft.category_id = fc.id
            JOIN users u ON ft.user_id = u.id
            $where_sql
            ORDER BY ft.created_at DESC
            LIMIT ? OFFSET ?
        ";
    } else {
        $sql = "
            SELECT fr.*,
                   ft.title as topic_title,
                   ft.id as topic_id,
                   fc.name as category_name,
                   u.username as author_name
            FROM forum_replies fr
            JOIN forum_topics ft ON fr.topic_id = ft.id
            JOIN forum_categories fc ON ft.category_id = fc.id
            JOIN users u ON fr.user_id = u.id
            $where_sql
            ORDER BY fr.created_at DESC
            LIMIT ? OFFSET ?
        ";
    }
    
    $stmt = $pdo->prepare($sql);
    $params[] = $limit;
    $params[] = $offset;
    $stmt->execute($params);
    $results = $stmt->fetchAll();

    // Compter le nombre total de résultats
    $count_sql = str_replace("SELECT ft.*", "SELECT COUNT(*)", $sql);
    $count_sql = preg_replace("/ORDER BY.*$/", "", $count_sql);
    $count_sql = str_replace("LIMIT ? OFFSET ?", "", $count_sql);
    
    $stmt = $pdo->prepare($count_sql);
    array_pop($params); // Enlever offset
    array_pop($params); // Enlever limit
    $stmt->execute($params);
    $total_results = $stmt->fetchColumn();
    $total_pages = ceil($total_results / $limit);

    // Récupérer les catégories pour le filtre
    $categories = $pdo->query("SELECT * FROM forum_categories WHERE is_active = 1 ORDER BY name")->fetchAll();
} catch (PDOException $e) {
    error_log("Erreur lors de la recherche : " . $e->getMessage());
    $results = [];
    $total_pages = 0;
    $categories = [];
}

$pageTitle = "Recherche - Forum Scientifique";
require_once '../includes/header.php';
?>

<main class="container-fluid px-4">
    <section class="hero-section py-4 position-relative overflow-hidden">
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
            <div class="row align-items-center">
                <div class="col-lg-12 text-center">
                    <span class="badge bg-success py-2 px-3 rounded-pill mb-3" data-aos="fade-up">
                        <i class="bi bi-search me-1"></i> Recherche
                    </span>
                    <h1 class="display-5 fw-bold mb-4">
                        <span class="text-dark">Rechercher dans le </span>
                        <span class="text-success">forum</span>
                    </h1>
                </div>
            </div>
        </div>
    </section>

    <div class="row justify-content-center">
        <div class="col-12 col-xl-10">
            <!-- Formulaire de recherche -->
            <div class="card shadow-sm border-0 rounded-4 mb-4">
                <div class="card-body p-4">
                    <form method="GET" action="/forum/recherche" class="row g-3">
                        <div class="col-md-6">
                            <label for="q" class="form-label">Rechercher</label>
                            <div class="input-group">
                                <input type="text" class="form-control" id="q" name="q" 
                                       value="<?php echo htmlspecialchars($query); ?>" 
                                       placeholder="Entrez vos mots-clés...">
                                <button type="submit" class="btn btn-primary">
                                    <i class="bi bi-search"></i>
                                </button>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <label for="type" class="form-label">Type de recherche</label>
                            <select class="form-select" id="type" name="type">
                                <option value="topics" <?php echo $type === 'topics' ? 'selected' : ''; ?>>Sujets</option>
                                <option value="replies" <?php echo $type === 'replies' ? 'selected' : ''; ?>>Réponses</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label for="category" class="form-label">Catégorie</label>
                            <select class="form-select" id="category" name="category">
                                <option value="">Toutes les catégories</option>
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?php echo $cat['id']; ?>" <?php echo $category_id == $cat['id'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($cat['name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label for="author" class="form-label">Auteur</label>
                            <input type="text" class="form-control" id="author" name="author" 
                                   value="<?php echo htmlspecialchars($author); ?>" 
                                   placeholder="Nom d'utilisateur">
                        </div>
                        <div class="col-md-4">
                            <label for="date_from" class="form-label">Date de début</label>
                            <input type="date" class="form-control" id="date_from" name="date_from" 
                                   value="<?php echo $date_from; ?>">
                        </div>
                        <div class="col-md-4">
                            <label for="date_to" class="form-label">Date de fin</label>
                            <input type="date" class="form-control" id="date_to" name="date_to" 
                                   value="<?php echo $date_to; ?>">
                        </div>
                    </form>
                </div>
            </div>

            <!-- Résultats -->
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h2 class="h5 mb-0">Résultats : <?php echo $total_results; ?> <?php echo $type === 'topics' ? 'sujet(s)' : 'réponse(s)'; ?></h2>
                </div>
            </div>

            <?php if (!empty($results)): ?>
                <div class="card shadow-sm border-0 rounded-4">
                    <div class="card-body p-0">
                        <div class="list-group list-group-flush">
                            <?php foreach ($results as $index => $result): ?>
                                <div class="list-group-item border-0 p-4" data-aos="fade-up" data-aos-delay="<?php echo $index * 50; ?>">
                                    <?php if ($type === 'topics'): ?>
                                        <div class="d-flex justify-content-between align-items-start">
                                            <div class="d-flex align-items-start">
                                                <div class="topic-icon me-3">
                                                    <?php if ($result['is_sticky']): ?>
                                                        <div class="bg-warning bg-opacity-10 rounded-circle p-2">
                                                            <i class="bi bi-pin-angle-fill text-warning"></i>
                                                        </div>
                                                    <?php elseif ($result['is_announcement']): ?>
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
                                                    <h3 class="h6 mb-1">
                                                        <a href="/forum/sujet/<?php echo $result['id']; ?>" class="text-dark text-decoration-none">
                                                            <?php echo htmlspecialchars($result['title']); ?>
                                                        </a>
                                                    </h3>
                                                    <div class="d-flex align-items-center mb-2">
                                                        <span class="badge bg-light text-dark me-2">
                                                            <?php echo htmlspecialchars($result['category_name']); ?>
                                                        </span>
                                                        <small class="text-muted">
                                                            Par <?php echo htmlspecialchars($result['author_name']); ?>
                                                            le <?php echo date('d/m/Y H:i', strtotime($result['created_at'])); ?>
                                                        </small>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="text-end">
                                                <div class="d-flex align-items-center">
                                                    <div class="me-3">
                                                        <span class="badge bg-primary rounded-pill">
                                                            <?php echo $result['reply_count']; ?> réponses
                                                        </span>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    <?php else: ?>
                                        <div class="d-flex">
                                            <div class="reply-icon me-3">
                                                <div class="bg-primary bg-opacity-10 rounded-circle p-2">
                                                    <i class="bi bi-reply-fill text-primary"></i>
                                                </div>
                                            </div>
                                            <div class="flex-grow-1">
                                                <div class="d-flex justify-content-between align-items-start mb-2">
                                                    <div>
                                                        <h3 class="h6 mb-1">
                                                            <a href="/forum/sujet/<?php echo $result['topic_id']; ?>" class="text-dark text-decoration-none">
                                                                <?php echo htmlspecialchars($result['topic_title']); ?>
                                                            </a>
                                                        </h3>
                                                        <div class="d-flex align-items-center">
                                                            <span class="badge bg-light text-dark me-2">
                                                                <?php echo htmlspecialchars($result['category_name']); ?>
                                                            </span>
                                                            <small class="text-muted">
                                                                Réponse par <?php echo htmlspecialchars($result['author_name']); ?>
                                                                le <?php echo date('d/m/Y H:i', strtotime($result['created_at'])); ?>
                                                            </small>
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="reply-content bg-light p-3 rounded-3">
                                                    <?php echo nl2br(htmlspecialchars($result['content'])); ?>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>

                <?php if ($total_pages > 1): ?>
                    <nav class="mt-4" aria-label="Navigation des pages">
                        <ul class="pagination justify-content-center">
                            <?php if ($page > 1): ?>
                                <li class="page-item">
                                    <a class="page-link rounded-pill" href="?page=<?php echo $page - 1; ?>&q=<?php echo urlencode($query); ?>&type=<?php echo $type; ?>&category=<?php echo $category_id; ?>&author=<?php echo urlencode($author); ?>&date_from=<?php echo $date_from; ?>&date_to=<?php echo $date_to; ?>">
                                        <i class="bi bi-chevron-left"></i>
                                    </a>
                                </li>
                            <?php endif; ?>

                            <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                                <li class="page-item <?php echo $i === $page ? 'active' : ''; ?>">
                                    <a class="page-link rounded-pill" href="?page=<?php echo $i; ?>&q=<?php echo urlencode($query); ?>&type=<?php echo $type; ?>&category=<?php echo $category_id; ?>&author=<?php echo urlencode($author); ?>&date_from=<?php echo $date_from; ?>&date_to=<?php echo $date_to; ?>"><?php echo $i; ?></a>
                                </li>
                            <?php endfor; ?>

                            <?php if ($page < $total_pages): ?>
                                <li class="page-item">
                                    <a class="page-link rounded-pill" href="?page=<?php echo $page + 1; ?>&q=<?php echo urlencode($query); ?>&type=<?php echo $type; ?>&category=<?php echo $category_id; ?>&author=<?php echo urlencode($author); ?>&date_from=<?php echo $date_from; ?>&date_to=<?php echo $date_to; ?>">
                                        <i class="bi bi-chevron-right"></i>
                                    </a>
                                </li>
                            <?php endif; ?>
                        </ul>
                    </nav>
                <?php endif; ?>
            <?php else: ?>
                <div class="text-center py-5">
                    <div class="mb-4">
                        <i class="bi bi-search text-muted" style="font-size: 4rem;"></i>
                    </div>
                    <h3 class="h4 mb-3">Aucun résultat trouvé</h3>
                    <p class="text-muted mb-4">Aucun résultat ne correspond à vos critères de recherche.</p>
                    <div class="d-flex justify-content-center gap-3">
                        <a href="/forum/recherche" class="btn btn-outline-primary rounded-pill px-4">
                            <i class="bi bi-arrow-counterclockwise me-2"></i>Réinitialiser la recherche
                        </a>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Lien de retour -->
    <div class="text-center mt-5 mb-4">
        <a href="/forum" class="btn btn-outline-primary rounded-pill px-4">
            <i class="bi bi-arrow-left me-2"></i>Retour au forum
        </a>
    </div>
</main>

<script>
// Soumission automatique du formulaire lors du changement des filtres
document.querySelectorAll('#type, #category').forEach(function(element) {
    element.addEventListener('change', function() {
        this.form.submit();
    });
});
</script>

<?php require_once '../includes/footer.php'; ?> 