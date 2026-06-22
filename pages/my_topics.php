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

// Pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 10;
$offset = ($page - 1) * $limit;

// Récupérer les sujets de l'utilisateur
try {
    $stmt = $pdo->prepare("
        SELECT ft.*, 
               fc.name as category_name,
               u.username as author_name,
               (SELECT COUNT(*) FROM forum_replies WHERE topic_id = ft.id) as reply_count,
               (SELECT username FROM users WHERE id = ft.last_reply_by) as last_reply_author
        FROM forum_topics ft
        JOIN forum_categories fc ON ft.category_id = fc.id
        JOIN users u ON ft.user_id = u.id
        WHERE ft.user_id = ?
        ORDER BY ft.created_at DESC
        LIMIT ? OFFSET ?
    ");
    $stmt->execute([$_SESSION['user_id'], $limit, $offset]);
    $topics = $stmt->fetchAll();

    // Compter le nombre total de sujets
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM forum_topics WHERE user_id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $total_topics = $stmt->fetchColumn();
    $total_pages = ceil($total_topics / $limit);
} catch (PDOException $e) {
    error_log("Erreur lors de la récupération des sujets : " . $e->getMessage());
    $topics = [];
    $total_pages = 0;
}

$pageTitle = "Mes sujets - Forum Scientifique";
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
                        <i class="bi bi-person-lines-fill me-1"></i> Mes contributions
                    </span>
                    <h1 class="display-5 fw-bold mb-4">
                        <span class="text-dark">Mes </span>
                        <span class="text-success">sujets</span>
                    </h1>
                </div>
            </div>
        </div>
    </section>

    <div class="row justify-content-center">
        <div class="col-12 col-xl-10">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h2 class="h5 mb-0">Total : <?php echo $total_topics; ?> sujet(s)</h2>
                </div>
                <a href="/forum/nouveau-sujet" class="btn btn-primary rounded-pill">
                    <i class="bi bi-plus-circle me-2"></i>Nouveau sujet
                </a>
            </div>

            <?php if (!empty($topics)): ?>
                <div class="card shadow-sm border-0 rounded-4">
                    <div class="card-body p-0">
                        <div class="list-group list-group-flush">
                            <?php foreach ($topics as $index => $topic): ?>
                                <div class="list-group-item border-0 p-4" data-aos="fade-up" data-aos-delay="<?php echo $index * 50; ?>">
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
                                                <h3 class="h6 mb-1">
                                                    <a href="/forum/sujet/<?php echo $topic['id']; ?>" class="text-dark text-decoration-none">
                                                        <?php echo htmlspecialchars($topic['title']); ?>
                                                    </a>
                                                </h3>
                                                <div class="d-flex align-items-center mb-2">
                                                    <span class="badge bg-light text-dark me-2">
                                                        <?php echo htmlspecialchars($topic['category_name']); ?>
                                                    </span>
                                                    <small class="text-muted">
                                                        Créé le <?php echo date('d/m/Y H:i', strtotime($topic['created_at'])); ?>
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
                    </div>
                </div>

                <?php if ($total_pages > 1): ?>
                    <nav class="mt-4" aria-label="Navigation des pages">
                        <ul class="pagination justify-content-center">
                            <?php if ($page > 1): ?>
                                <li class="page-item">
                                    <a class="page-link rounded-pill" href="/forum/mes-sujets?page=<?php echo $page - 1; ?>">
                                        <i class="bi bi-chevron-left"></i>
                                    </a>
                                </li>
                            <?php endif; ?>

                            <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                                <li class="page-item <?php echo $i === $page ? 'active' : ''; ?>">
                                    <a class="page-link rounded-pill" href="/forum/mes-sujets?page=<?php echo $i; ?>"><?php echo $i; ?></a>
                                </li>
                            <?php endfor; ?>

                            <?php if ($page < $total_pages): ?>
                                <li class="page-item">
                                    <a class="page-link rounded-pill" href="/forum/mes-sujets?page=<?php echo $page + 1; ?>">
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
                        <i class="bi bi-chat-dots text-muted" style="font-size: 4rem;"></i>
                    </div>
                    <h3 class="h4 mb-3">Aucun sujet créé</h3>
                    <p class="text-muted mb-4">Vous n'avez pas encore créé de sujet dans le forum.</p>
                    <a href="/forum/nouveau-sujet" class="btn btn-primary rounded-pill px-4">
                        <i class="bi bi-plus-circle me-2"></i>Créer mon premier sujet
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</main>

<?php require_once '../includes/footer.php'; ?> 