<?php 
session_start();
require_once '../config/database.php';

// Vérifier si l'utilisateur est connecté
if (!isset($_SESSION['user_id'])) {
    error_log("Utilisateur non connecté, redirection vers la page de connexion");
    header('Location: /membre/connexion');
    exit;
}

error_log("ID de l'utilisateur connecté : " . $_SESSION['user_id']);

// Récupérer les informations de l'utilisateur
try {
    $stmt = $pdo->prepare("SELECT u.* 
                          FROM users u 
                          WHERE u.id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch();
    
    error_log("Données utilisateur récupérées : " . print_r($user, true));

    if (!$user) {
        error_log("Aucun utilisateur trouvé avec l'ID : " . $_SESSION['user_id']);
        $_SESSION['error'] = "Utilisateur non trouvé";
        header('Location: /membre/deconnexion');
        exit;
    }

    // Récupérer les statistiques de l'utilisateur
    $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM articles WHERE user_id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $total_articles = $stmt->fetch()['total'];
    error_log("Total articles : " . $total_articles);

    $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM articles WHERE user_id = ? AND status = 'pending'");
    $stmt->execute([$_SESSION['user_id']]);
    $pending_articles = $stmt->fetch()['total'];
    error_log("Articles en attente : " . $pending_articles);

    $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM favorites WHERE user_id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $total_favorites = $stmt->fetch()['total'];
    error_log("Total favoris : " . $total_favorites);

    // Récupérer les derniers articles de l'utilisateur
    $stmt = $pdo->prepare("SELECT * FROM articles WHERE user_id = ? ORDER BY created_at DESC LIMIT 5");
    $stmt->execute([$_SESSION['user_id']]);
    $recent_articles = $stmt->fetchAll();
    error_log("Articles récents : " . print_r($recent_articles, true));

} catch (PDOException $e) {
    error_log("Erreur PDO : " . $e->getMessage());
    $_SESSION['error'] = "Une erreur est survenue lors de la récupération des informations.";
    header('Location: /');
    exit;
}

$pageTitle = "Espace Membre";
include '../includes/header.php';
?>

<main>
    <section class="hero py-5">
        <div class="container">
            <div class="row justify-content-center text-center">
                <div class="col-md-8">
                    <h1 class="display-4">Espace Membre</h1>
                    <p class="lead">Bienvenue dans votre espace personnel</p>
                </div>
            </div>
        </div>
    </section>

    <section class="py-5">
        <div class="container">
            <div class="row">
                <!-- Sidebar -->
                <div class="col-lg-3 mb-4">
                    <div class="card shadow-sm">
                        <div class="card-body text-center">
                            <?php if (!empty($user['profile_image'])): ?>
                                <img src="<?php echo '../uploads/profiles/' . htmlspecialchars($user['profile_image']); ?>" 
                                     alt="Photo de profil" 
                                     class="rounded-circle mb-3" 
                                     style="width: 100px; height: 100px; object-fit: cover;">
                            <?php else: ?>
                                <i class="bi bi-person-circle display-1 text-primary mb-3"></i>
                            <?php endif; ?>
                            <h5 class="card-title"><?php echo htmlspecialchars($user['name']); ?></h5>
                            <p class="text-muted"><?php echo htmlspecialchars($user['email']); ?></p>
                        </div>
                        <div class="list-group list-group-flush">
                            <a href="/membre/tableau-de-bord" class="list-group-item list-group-item-action active">
                                <i class="bi bi-speedometer2 me-2"></i>Tableau de bord
                            </a>
                            <a href="/membre/profil" class="list-group-item list-group-item-action">
                                <i class="bi bi-person me-2"></i>Mon Profil
                            </a>
                            <a href="/membre/articles-blog" class="list-group-item list-group-item-action">
                                <i class="bi bi-file-text me-2"></i>Mes Articles
                            </a>
                            <a href="/membre/mes-achats" class="list-group-item list-group-item-action">
                                <i class="bi bi-heart me-2"></i>Mes Favoris
                            </a>
                            <a href="/membre/deconnexion" class="list-group-item list-group-item-action text-danger">
                                <i class="bi bi-box-arrow-right me-2"></i>Déconnexion
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Main Content -->
                <div class="col-lg-9">
                    <!-- Statistiques -->
                    <div class="row mb-4">
                        <div class="col-md-4">
                            <div class="card shadow-sm">
                                <div class="card-body">
                                    <h5 class="card-title">Articles publiés</h5>
                                    <p class="display-4 mb-0"><?php echo $total_articles; ?></p>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="card shadow-sm">
                                <div class="card-body">
                                    <h5 class="card-title">Articles en attente</h5>
                                    <p class="display-4 mb-0"><?php echo $pending_articles; ?></p>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="card shadow-sm">
                                <div class="card-body">
                                    <h5 class="card-title">Articles favoris</h5>
                                    <p class="display-4 mb-0"><?php echo $total_favorites; ?></p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Derniers articles -->
                    <div class="card shadow-sm">
                        <div class="card-header bg-white">
                            <h5 class="card-title mb-0">Derniers articles</h5>
                        </div>
                        <div class="card-body">
                            <?php if (empty($recent_articles)): ?>
                                <div class="alert alert-info">
                                    <i class="bi bi-info-circle me-2"></i>Vous n'avez pas encore publié d'articles.
                                </div>
                            <?php else: ?>
                                <div class="list-group list-group-flush">
                                    <?php foreach ($recent_articles as $article): ?>
                                        <div class="list-group-item">
                                            <div class="d-flex justify-content-between align-items-center">
                                                <div>
                                                    <h6 class="mb-1"><?php echo htmlspecialchars($article['title']); ?></h6>
                                                    <small class="text-muted">
                                                        Publié le <?php echo date('d/m/Y', strtotime($article['created_at'])); ?>
                                                    </small>
                                                </div>
                                                <span class="badge bg-<?php echo $article['status'] === 'published' ? 'success' : 'warning'; ?>">
                                                    <?php echo $article['status'] === 'published' ? 'Publié' : 'En attente'; ?>
                                                </span>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
</main>

<?php include '../includes/footer.php'; ?> 