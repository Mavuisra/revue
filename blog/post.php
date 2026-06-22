<?php
require_once __DIR__ . '/../config/database.php';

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

// Récupérer le slug de l'article
$slug = filter_input(INPUT_GET, 'slug', FILTER_SANITIZE_STRING);

if (!$slug) {
    header('Location: ../pages/blog.php');
    exit();
}

// Récupérer l'article
$stmt = $pdo->prepare("
    SELECT p.*, a.name as author_name 
    FROM blog_posts p 
    JOIN admins a ON p.author_id = a.id 
    WHERE p.slug = ? AND p.status = 'published'
");
$stmt->execute([$slug]);
$post = $stmt->fetch();

if (!$post) {
    header('Location: ../pages/blog.php');
    exit();
}

// Générer l'URL canonique
$canonical_url = 'http://' . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI'];
$image_url = 'http://' . $_SERVER['HTTP_HOST'] . '/' . $post['featured_image'];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($post['title']); ?> - Congo-Afrique</title>
    
    <!-- Métadonnées Open Graph -->
    <meta property="og:title" content="<?php echo htmlspecialchars($post['title']); ?>">
    <meta property="og:description" content="<?php echo htmlspecialchars($post['excerpt']); ?>">
    <meta property="og:image" content="<?php echo $image_url; ?>">
    <meta property="og:url" content="<?php echo $canonical_url; ?>">
    <meta property="og:type" content="article">
    <meta property="og:site_name" content="Congo-Afrique">
    
    <!-- Métadonnées Twitter -->
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="<?php echo htmlspecialchars($post['title']); ?>">
    <meta name="twitter:description" content="<?php echo htmlspecialchars($post['excerpt']); ?>">
    <meta name="twitter:image" content="<?php echo $image_url; ?>">
    
    <!-- URL canonique -->
    <link rel="canonical" href="<?php echo $canonical_url; ?>">
    
    <!-- Styles -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <?php require_once '../includes/header.php'; ?>
    
    <main class="container py-5">
        <article class="blog-post">
            <header class="mb-4">
                <h1 class="display-4"><?php echo htmlspecialchars($post['title']); ?></h1>
                <div class="meta text-muted mb-3">
                    <span class="author">
                        <i class="bi bi-person me-1"></i>
                        <?php echo htmlspecialchars($post['author_name']); ?>
                    </span>
                    <span class="date ms-3">
                        <i class="bi bi-calendar me-1"></i>
                        <?php echo date('d F Y', strtotime($post['created_at'])); ?>
                    </span>
                    <?php if ($post['category']): ?>
                        <span class="category ms-3">
                            <i class="bi bi-folder me-1"></i>
                            <?php echo htmlspecialchars($post['category']); ?>
                        </span>
                    <?php endif; ?>
                </div>
                
                <?php if ($post['featured_image']): ?>
                    <img src="<?php echo htmlspecialchars($post['featured_image']); ?>" 
                         alt="<?php echo htmlspecialchars($post['title']); ?>"
                         class="img-fluid rounded mb-4">
                <?php endif; ?>
                
                <?php if ($post['excerpt']): ?>
                    <div class="lead">
                        <?php echo nl2br(htmlspecialchars($post['excerpt'])); ?>
                    </div>
                <?php endif; ?>
            </header>
            
            <div class="content">
                <?php echo $post['content']; ?>
            </div>
            
            <?php if ($post['tags']): ?>
                <footer class="mt-4">
                    <div class="tags">
                        <?php foreach (explode(',', $post['tags']) as $tag): ?>
                            <span class="badge bg-secondary me-1">
                                <?php echo htmlspecialchars(trim($tag)); ?>
                            </span>
                        <?php endforeach; ?>
                    </div>
                </footer>
            <?php endif; ?>
        </article>
        
        <!-- Boutons de partage -->
        <div class="share-buttons mt-4">
            <h3>Partager cet article</h3>
            <a href="https://www.facebook.com/sharer/sharer.php?u=<?php echo urlencode($canonical_url); ?>" 
               class="btn btn-primary me-2" target="_blank">
                <i class="bi bi-facebook me-2"></i>Facebook
            </a>
            <a href="https://twitter.com/intent/tweet?url=<?php echo urlencode($canonical_url); ?>&text=<?php echo urlencode($post['title']); ?>" 
               class="btn btn-info me-2" target="_blank">
                <i class="bi bi-twitter me-2"></i>Twitter
            </a>
            <a href="https://www.linkedin.com/shareArticle?mini=true&url=<?php echo urlencode($canonical_url); ?>&title=<?php echo urlencode($post['title']); ?>" 
               class="btn btn-primary" target="_blank">
                <i class="bi bi-linkedin me-2"></i>LinkedIn
            </a>
        </div>
    </main>
    
    <?php require_once '../includes/footer.php'; ?>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html> 