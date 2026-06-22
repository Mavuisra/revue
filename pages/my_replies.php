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

// Récupérer les réponses de l'utilisateur
try {
    $stmt = $pdo->prepare("
        SELECT fr.*, 
               ft.title as topic_title,
               fc.name as category_name,
               u.username as author_name
        FROM forum_replies fr
        JOIN forum_topics ft ON fr.topic_id = ft.id
        JOIN forum_categories fc ON ft.category_id = fc.id
        JOIN users u ON fr.user_id = u.id
        WHERE fr.user_id = ?
        ORDER BY fr.created_at DESC
        LIMIT ? OFFSET ?
    ");
    $stmt->execute([$_SESSION['user_id'], $limit, $offset]);
    $replies = $stmt->fetchAll();

    // Compter le nombre total de réponses
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM forum_replies WHERE user_id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $total_replies = $stmt->fetchColumn();
    $total_pages = ceil($total_replies / $limit);
} catch (PDOException $e) {
    error_log("Erreur lors de la récupération des réponses : " . $e->getMessage());
    $replies = [];
    $total_pages = 0;
}

$pageTitle = "Mes réponses - Forum Scientifique";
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
                        <i class="bi bi-reply-all me-1"></i> Mes contributions
                    </span>
                    <h1 class="display-5 fw-bold mb-4">
                        <span class="text-dark">Mes </span>
                        <span class="text-success">réponses</span>
                    </h1>
                </div>
            </div>
        </div>
    </section>

    <div class="row justify-content-center">
        <div class="col-12 col-xl-10">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h2 class="h5 mb-0">Total : <?php echo $total_replies; ?> réponse(s)</h2>
                </div>
                <a href="/forum" class="btn btn-primary rounded-pill">
                    <i class="bi bi-chat-dots me-2"></i>Voir le forum
                </a>
            </div>

            <?php if (!empty($replies)): ?>
                <div class="card shadow-sm border-0 rounded-4">
                    <div class="card-body p-0">
                        <div class="list-group list-group-flush">
                            <?php foreach ($replies as $index => $reply): ?>
                                <div class="list-group-item border-0 p-4" data-aos="fade-up" data-aos-delay="<?php echo $index * 50; ?>">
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
                                                        <a href="/forum/sujet/<?php echo $reply['topic_id']; ?>" class="text-dark text-decoration-none">
                                                            <?php echo htmlspecialchars($reply['topic_title']); ?>
                                                        </a>
                                                    </h3>
                                                    <div class="d-flex align-items-center">
                                                        <span class="badge bg-light text-dark me-2">
                                                            <?php echo htmlspecialchars($reply['category_name']); ?>
                                                        </span>
                                                        <small class="text-muted">
                                                            Répondu le <?php echo date('d/m/Y H:i', strtotime($reply['created_at'])); ?>
                                                        </small>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="reply-content bg-light p-3 rounded-3">
                                                <?php echo nl2br(htmlspecialchars($reply['content'])); ?>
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
                                    <a class="page-link rounded-pill" href="/forum/mes-reponses?page=<?php echo $page - 1; ?>">
                                        <i class="bi bi-chevron-left"></i>
                                    </a>
                                </li>
                            <?php endif; ?>

                            <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                                <li class="page-item <?php echo $i === $page ? 'active' : ''; ?>">
                                    <a class="page-link rounded-pill" href="/forum/mes-reponses?page=<?php echo $i; ?>"><?php echo $i; ?></a>
                                </li>
                            <?php endfor; ?>

                            <?php if ($page < $total_pages): ?>
                                <li class="page-item">
                                    <a class="page-link rounded-pill" href="/forum/mes-reponses?page=<?php echo $page + 1; ?>">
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
                        <i class="bi bi-reply-all text-muted" style="font-size: 4rem;"></i>
                    </div>
                    <h3 class="h4 mb-3">Aucune réponse</h3>
                    <p class="text-muted mb-4">Vous n'avez pas encore répondu à des sujets dans le forum.</p>
                    <a href="/forum" class="btn btn-primary rounded-pill px-4">
                        <i class="bi bi-chat-dots me-2"></i>Parcourir le forum
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</main>

<?php require_once '../includes/footer.php'; ?> 