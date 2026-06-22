<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once 'includes/header.php';

// Vérifier si l'utilisateur est un administrateur
if (!isAdmin()) {
    header('Location: /admin/connexion');
    exit();
}

// Récupérer les paramètres de recherche
$author = isset($_GET['author']) ? trim($_GET['author']) : '';
$category = isset($_GET['category']) ? trim($_GET['category']) : '';
$keywords = isset($_GET['keywords']) ? trim($_GET['keywords']) : '';
$from_date = isset($_GET['from_date']) ? trim($_GET['from_date']) : '';
$to_date = isset($_GET['to_date']) ? trim($_GET['to_date']) : '';

// Construire la requête SQL avec les filtres
$sql = "SELECT * FROM article_submissions WHERE 1=1";
$params = [];

if (!empty($author)) {
    $sql .= " AND author_name LIKE ?";
    $params[] = "%$author%";
}

if (!empty($category)) {
    $sql .= " AND category = ?";
    $params[] = $category;
}

if (!empty($keywords)) {
    $sql .= " AND (title LIKE ? OR abstract LIKE ? OR citation_keywords LIKE ?)";
    $keywords_param = "%$keywords%";
    $params[] = $keywords_param;
    $params[] = $keywords_param;
    $params[] = $keywords_param;
}

if (!empty($from_date)) {
    $sql .= " AND citation_publication_date >= ?";
    $params[] = $from_date;
}

if (!empty($to_date)) {
    $sql .= " AND citation_publication_date <= ?";
    $params[] = $to_date;
}

// Ajouter l'ordre par date de publication
$sql .= " ORDER BY citation_publication_date DESC";

// Exécuter la requête
$articles = [];
try {
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $articles = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $_SESSION['error_message'] = "Erreur lors de la recherche des articles: " . $e->getMessage();
    error_log("Erreur de recherche: " . $e->getMessage());
}

// Récupérer les catégories pour le filtre
$categories = [];
try {
    $stmt = $pdo->query("SELECT DISTINCT category FROM article_submissions WHERE category IS NOT NULL AND category != '' ORDER BY category");
    $categories = $stmt->fetchAll(PDO::FETCH_COLUMN);
} catch (PDOException $e) {
    error_log("Erreur de récupération des catégories: " . $e->getMessage());
}
?>

<main class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1>Recherche d'articles</h1>
        <a href="dashboard.php" class="btn btn-secondary">
            <i class="bi bi-arrow-left"></i> Retour au tableau de bord
        </a>
    </div>

    <?php if (isset($_SESSION['error_message'])): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <?php 
            echo $_SESSION['error_message'];
            unset($_SESSION['error_message']);
            ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <!-- Formulaire de recherche -->
    <div class="card mb-4">
        <div class="card-body">
            <h5 class="card-title">Filtres de recherche</h5>
            <form method="GET" action="/admin/search_articles.php" class="row g-3">
                <div class="col-md-4">
                    <label for="author" class="form-label">Auteur</label>
                    <input type="text" class="form-control" id="author" name="author" value="<?php echo htmlspecialchars($author); ?>">
                </div>
                <div class="col-md-4">
                    <label for="category" class="form-label">Catégorie</label>
                    <select class="form-select" id="category" name="category">
                        <option value="">Toutes les catégories</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?php echo htmlspecialchars($cat); ?>" <?php echo $category === $cat ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars(ucfirst($cat)); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <label for="keywords" class="form-label">Mots-clés</label>
                    <input type="text" class="form-control" id="keywords" name="keywords" value="<?php echo htmlspecialchars($keywords); ?>">
                </div>
                <div class="col-md-4">
                    <label for="from_date" class="form-label">Date de publication (début)</label>
                    <input type="date" class="form-control" id="from_date" name="from_date" value="<?php echo htmlspecialchars($from_date); ?>">
                </div>
                <div class="col-md-4">
                    <label for="to_date" class="form-label">Date de publication (fin)</label>
                    <input type="date" class="form-control" id="to_date" name="to_date" value="<?php echo htmlspecialchars($to_date); ?>">
                </div>
                <div class="col-md-4 d-flex align-items-end">
                    <button type="submit" class="btn btn-primary me-2">
                        <i class="bi bi-search"></i> Rechercher
                    </button>
                    <a href="/admin/search_articles.php" class="btn btn-outline-secondary">
                        <i class="bi bi-x-circle"></i> Réinitialiser
                    </a>
                </div>
            </form>
        </div>
    </div>

    <!-- Résultats de recherche -->
    <div class="card">
        <div class="card-body">
            <h5 class="card-title">Résultats (<?php echo count($articles); ?> articles)</h5>
            
            <?php if (empty($articles)): ?>
                <div class="alert alert-info">
                    <i class="bi bi-info-circle me-2"></i>
                    Aucun article trouvé correspondant à vos critères.
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-striped table-hover">
                        <thead>
                            <tr>
                                <th>Titre</th>
                                <th>Auteur</th>
                                <th>Institution</th>
                                <th>Catégorie</th>
                                <th>Date de publication</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($articles as $article): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($article['title']); ?></td>
                                    <td>
                                        <?php if (!empty($article['author_photo'])): ?>
                                            <img src="<?php echo htmlspecialchars($article['author_photo']); ?>" alt="Photo de l'auteur" class="me-2" style="width:30px;height:30px;object-fit:cover;border-radius:50%;">
                                        <?php endif; ?>
                                        <?php echo htmlspecialchars($article['author_name']); ?>
                                    </td>
                                    <td><?php echo htmlspecialchars($article['institution'] ?? ''); ?></td>
                                    <td>
                                        <?php if (!empty($article['category'])): ?>
                                            <span class="badge bg-secondary"><?php echo htmlspecialchars(ucfirst($article['category'])); ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo !empty($article['citation_publication_date']) ? date('d/m/Y', strtotime($article['citation_publication_date'])) : ''; ?></td>
                                    <td>
                                        <div class="btn-group btn-group-sm">
                                            <a href="/article/<?php echo $article['id']; ?>" class="btn btn-outline-primary" target="_blank" title="Voir l'article">
                                                <i class="bi bi-eye"></i>
                                            </a>
                                            <a href="/admin/edit_article.php?id=<?php echo $article['id']; ?>" class="btn btn-outline-secondary" title="Modifier l'article">
                                                <i class="bi bi-pencil"></i>
                                            </a>
                                            <button type="button" class="btn btn-outline-success use-author-info" 
                                                    data-author="<?php echo htmlspecialchars($article['author_name']); ?>"
                                                    data-institution="<?php echo htmlspecialchars($article['institution'] ?? ''); ?>"
                                                    data-photo="<?php echo htmlspecialchars($article['author_photo'] ?? ''); ?>"
                                                    title="Utiliser ces informations">
                                                <i class="bi bi-check2-circle"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</main>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Fonctionnalité pour copier les informations d'auteur dans le presse-papiers
    const useAuthorInfoButtons = document.querySelectorAll('.use-author-info');
    
    useAuthorInfoButtons.forEach(button => {
        button.addEventListener('click', function() {
            const author = this.getAttribute('data-author');
            const institution = this.getAttribute('data-institution');
            const photo = this.getAttribute('data-photo');
            
            // Stocker les informations dans sessionStorage
            sessionStorage.setItem('author_name', author);
            sessionStorage.setItem('author_institution', institution);
            sessionStorage.setItem('author_photo', photo);
            
            // Afficher une notification
            alert(`Les informations de ${author} ont été mémorisées. Vous pouvez maintenant les utiliser dans le formulaire de publication.`);
            
            // Optionnel: rediriger vers la page de publication
            if (confirm('Voulez-vous aller à la page de publication d\'article?')) {
                window.location.href = '/admin/publish_articles.php';
            }
        });
    });
});
</script>

<?php require_once 'includes/footer.php'; ?> 