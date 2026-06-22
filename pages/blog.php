<?php
$pageTitle = "Blog Congo Afrique";
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
include __DIR__ . '/../includes/header.php';

// Activer l'affichage des erreurs pour le débogage
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Récupérer les articles récents
try {
    // Requête simplifiée pour afficher tous les articles
    $query = "SELECT * FROM blog_posts ORDER BY created_at DESC LIMIT 9";
    error_log("Requête SQL : " . $query);
    
    $stmt = $pdo->query($query);
    $recent_posts = $stmt->fetchAll(PDO::FETCH_ASSOC);
    error_log("Nombre d'articles trouvés : " . count($recent_posts));

    // Afficher les détails des articles trouvés
    foreach ($recent_posts as $post) {
        error_log("Article : ID=" . $post['id'] . ", Titre=" . $post['title'] . ", Status=" . $post['status']);
    }

    // Récupérer les catégories populaires
    $stmt = $pdo->query("
        SELECT category, COUNT(*) as post_count
        FROM blog_posts 
        WHERE category IS NOT NULL AND category != ''
        GROUP BY category
        ORDER BY post_count DESC
        LIMIT 5
    ");
    $popular_categories = $stmt->fetchAll(PDO::FETCH_ASSOC);
    error_log("Nombre de catégories trouvées : " . count($popular_categories));

} catch (PDOException $e) {
    error_log("Erreur lors de la récupération des articles : " . $e->getMessage());
    $recent_posts = [];
    $popular_categories = [];
} catch (Exception $e) {
    error_log("Erreur générale : " . $e->getMessage());
    $recent_posts = [];
    $popular_categories = [];
}
?>

<main>
    <!-- Section Hero -->
    <section class="hero py-5 bg-light">
        <div class="container">
            <div class="row justify-content-center text-center">
                <div class="col-md-8">
                    <h1 class="display-4 mb-4">Blog Congo Afrique</h1>
                    <p class="lead mb-5">Découvrez nos derniers articles sur l'actualité, les événements et les initiatives en Afrique</p>
                    <div class="row justify-content-center">
                        <div class="col-md-8">
                            <form class="search-form d-flex gap-2">
                                <input type="search" class="form-control form-control-lg" placeholder="Rechercher un article...">
                                <button class="btn btn-primary btn-lg" type="submit">
                                    <i class="bi bi-search"></i>
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <div class="container py-5">
        <div class="row">
            <!-- Articles récents -->
            <div class="col-lg-8">
                <div class="row g-4">
                    <?php if (empty($recent_posts)): ?>
                        <div class="col-12 text-center">
                            <p class="text-muted">Aucun article disponible pour le moment.</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($recent_posts as $post): ?>
                            <div class="col-md-6">
                                <div class="card h-100">
                                    <?php if ($post['featured_image']): ?>
                                        <img src="<?php echo htmlspecialchars($post['featured_image']); ?>" 
                                             class="card-img-top" 
                                             alt="<?php echo htmlspecialchars($post['title']); ?>"
                                             style="height: 200px; object-fit: cover;">
                                    <?php endif; ?>
                                    <div class="card-body">
                                        <div class="d-flex align-items-center mb-3">
                                            <?php if ($post['profile_image']): ?>
                                                <img src="<?php echo htmlspecialchars($post['profile_image']); ?>" 
                                                     class="rounded-circle me-2" 
                                                     width="32" 
                                                     height="32" 
                                                     alt="<?php echo htmlspecialchars($post['author_name']); ?>">
                                            <?php endif; ?>
                                            <div>
                                                <small class="text-muted">Par <?php echo htmlspecialchars($post['author_name']); ?></small>
                                            </div>
                                        </div>
                                        <h3 class="card-title h5">
                                            <a href="/post/<?php echo htmlspecialchars($post['slug']); ?>" class="text-decoration-none">
                                                <?php echo htmlspecialchars($post['title']); ?>
                                            </a>
                                        </h3>
                                        <p class="card-text"><?php echo htmlspecialchars(substr($post['content'], 0, 150)) . '...'; ?></p>
                                        <div class="d-flex justify-content-between align-items-center">
                                            <div>
                                                <i class="bi bi-calendar me-1"></i>
                                                <?php echo date('d/m/Y', strtotime($post['created_at'])); ?>
                                            </div>
                                            <a href="/post/<?php echo htmlspecialchars($post['slug']); ?>" class="btn btn-primary">
                                                Lire la suite
                                                <i class="bi bi-arrow-right ms-1"></i>
                                            </a>
                                        </div>
                                        <?php if ($post['category']): ?>
                                            <div class="mt-3">
                                                <a href="/blog/categorie/<?php echo urlencode($post['category']); ?>" 
                                                   class="btn btn-outline-primary btn-sm">
                                                    <?php echo htmlspecialchars($post['category']); ?>
                                                </a>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Sidebar -->
            <div class="col-lg-4">
                <!-- Catégories populaires -->
                <div class="card mb-4">
                    <div class="card-body">
                        <h5 class="card-title">Catégories populaires</h5>
                        <div class="list-group list-group-flush">
                            <?php foreach ($popular_categories as $category): ?>
                                <a href="/blog/categorie/<?php echo urlencode($category['category']); ?>" 
                                   class="list-group-item list-group-item-action d-flex justify-content-between align-items-center">
                                    <?php echo htmlspecialchars($category['category']); ?>
                                    <span class="badge bg-primary rounded-pill"><?php echo $category['post_count']; ?></span>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>

                <!-- Newsletter -->
                <div class="card">
                    <div class="card-body">
                        <h5 class="card-title">Newsletter</h5>
                        <p class="card-text">Inscrivez-vous pour recevoir nos derniers articles.</p>
                        <form action="/subscribe" method="POST">
                            <div class="mb-3">
                                <input type="email" class="form-control" name="email" placeholder="Votre email" required>
                            </div>
                            <button type="submit" class="btn btn-primary w-100">S'inscrire</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

<?php include __DIR__ . '/../includes/footer.php'; ?> 