<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';

// Vérifier si l'utilisateur est connecté
if (!isset($_SESSION['user_id'])) {
    header('Location: /membre/connexion');
    exit();
}

$pageTitle = "Mes Articles";
include '../includes/header.php';
?>

<!-- Section Héro -->
<section class="hero-section bg-success text-white py-5 mb-5" style="margin-top: 80px;">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-md-8">
                <h1 class="display-4 fw-bold mb-3">Mes Articles</h1>
                <p class="lead mb-4">Gérez tous vos articles de blog en un seul endroit</p>
                <a href="/membre/creer-article" class="btn btn-light btn-lg">
                    <i class="bi bi-plus-circle me-2"></i>Créer un nouvel article
                </a>
            </div>
            <div class="col-md-4 text-center">
                <i class="bi bi-pencil-square display-1"></i>
            </div>
        </div>
    </div>
</section>

<main class="container py-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1>Mes Articles</h1>
        <a href="/membre/creer-article" class="btn btn-primary">
            <i class="bi bi-plus-circle me-2"></i>Créer un article
        </a>
    </div>

    <?php if (empty($my_posts)): ?>
        <div class="alert alert-info">
            <i class="bi bi-info-circle me-2"></i>Vous n'avez pas encore publié d'articles.
        </div>
    <?php else: ?>
        <div class="row g-4">
            <?php foreach ($my_posts as $post): ?>
                <div class="col-md-6 col-lg-4">
                    <div class="card h-100">
                        <?php if ($post['featured_image']): ?>
                            <img src="<?php echo htmlspecialchars($post['featured_image']); ?>" 
                                 class="card-img-top" 
                                 alt="<?php echo htmlspecialchars($post['title']); ?>"
                                 style="height: 200px; object-fit: cover;">
                        <?php endif; ?>
                        <div class="card-body">
                            <h5 class="card-title"><?php echo htmlspecialchars($post['title']); ?></h5>
                            <div class="mb-3">
                                <small class="text-muted">
                                    <i class="bi bi-calendar me-1"></i>
                                    <?php echo date('d/m/Y', strtotime($post['created_at'])); ?>
                                </small>
                            </div>
                            <p class="card-text"><?php echo htmlspecialchars(substr($post['content'], 0, 150)) . '...'; ?></p>
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <span class="badge bg-primary me-2">
                                        <i class="bi bi-chat me-1"></i><?php echo $post['comment_count']; ?> commentaires
                                    </span>
                                    <span class="badge bg-info">
                                        <i class="bi bi-eye me-1"></i><?php echo $post['view_count']; ?> vues
                                    </span>
                                </div>
                                <div class="btn-group">
                                    <a href="/membre/modifier-article?id=<?php echo $post['id']; ?>" 
                                       class="btn btn-outline-primary btn-sm">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                    <a href="/article/<?php echo htmlspecialchars($post['slug']); ?>" 
                                       class="btn btn-outline-info btn-sm">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                    <button type="button" 
                                            class="btn btn-outline-danger btn-sm"
                                            data-bs-toggle="modal" 
                                            data-bs-target="#deletePostModal<?php echo $post['id']; ?>">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </div>
                            </div>
                            <?php if ($post['category']): ?>
                                <div class="mt-3">
                                    <span class="badge bg-secondary">
                                        <?php echo htmlspecialchars($post['category']); ?>
                                    </span>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Modal de confirmation de suppression -->
                <div class="modal fade" id="deletePostModal<?php echo $post['id']; ?>" tabindex="-1">
                    <div class="modal-dialog">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h5 class="modal-title">Confirmer la suppression</h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                            </div>
                            <div class="modal-body">
                                Êtes-vous sûr de vouloir supprimer l'article "<?php echo htmlspecialchars($post['title']); ?>" ?
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                                <form action="/membre/supprimer-article" method="POST" class="d-inline">
                                    <input type="hidden" name="post_id" value="<?php echo $post['id']; ?>">
                                    <button type="submit" class="btn btn-danger">Supprimer</button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</main>

<?php include '../includes/footer.php'; ?> 