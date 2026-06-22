<?php
// Démarrer la session et faire les vérifications au tout début
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$pageTitle = "Archives";
require_once '../config/database.php';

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

// Vérifier que $pdo est défini
if (!isset($pdo)) {
    die("Erreur : La connexion à la base de données n'a pas pu être établie.");
}

include '../includes/header.php';

// Configuration de la locale française
setlocale(LC_TIME, 'fr_FR.UTF8', 'fr.UTF8', 'fr_FR.UTF-8', 'fr.UTF-8');

// Récupération des paramètres de filtrage
$year = isset($_GET['year']) ? (int)$_GET['year'] : null;
$category = isset($_GET['category']) ? $_GET['category'] : null;
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$per_page = 12;
$month = isset($_GET['month']) ? $_GET['month'] : null;

// Construction de la requête SQL
$sql = "SELECT a.id, a.title, a.author_name, a.citation_authors, a.abstract, a.citation_publication_date, 
               a.citation_journal_title, a.citation_volume, a.citation_issue, a.citation_firstpage, 
               a.citation_lastpage, a.category, a.views,
               (SELECT COUNT(*) FROM article_submissions WHERE author_name = a.author_name AND status = 'published') as publication_count
        FROM article_submissions a
        WHERE a.status = 'published'";

$params = [];

if ($year) {
    $sql .= " AND YEAR(citation_publication_date) = :year";
    $params[':year'] = $year;
}

if ($category) {
    $sql .= " AND category = :category";
    $params[':category'] = $category;
}

if ($month) {
    $sql .= " AND MONTH(citation_publication_date) = :month";
    $params[':month'] = $month;
}

// Récupération du nombre total d'articles pour la pagination
try {
    $count_sql = "SELECT COUNT(*) FROM article_submissions WHERE status = 'published'";
    $count_params = [];
    
    if ($year) {
        $count_sql .= " AND YEAR(citation_publication_date) = :year";
        $count_params[':year'] = $year;
    }
    
    if ($category) {
        $count_sql .= " AND category = :category";
        $count_params[':category'] = $category;
    }
    
    if ($month) {
        $count_sql .= " AND MONTH(citation_publication_date) = :month";
        $count_params[':month'] = $month;
    }
    
    $stmt = $pdo->prepare($count_sql);
    foreach ($count_params as $key => $value) {
        $stmt->bindValue($key, $value, PDO::PARAM_STR);
    }
    $stmt->execute();
    $total_articles = $stmt->fetchColumn();
    $total_pages = ceil($total_articles / $per_page);
} catch (PDOException $e) {
    error_log("Erreur de comptage des articles : " . $e->getMessage());
    $total_articles = 0;
    $total_pages = 1;
}

// Ajout de la pagination à la requête principale
$sql .= " ORDER BY citation_publication_date DESC LIMIT :offset, :per_page";
$params[':offset'] = ($page - 1) * $per_page;
$params[':per_page'] = $per_page;

// Récupération des articles
try {
    $stmt = $pdo->prepare($sql);
    foreach ($params as $key => $value) {
        // Utiliser le bon type pour les paramètres
        if ($key === ':offset' || $key === ':per_page') {
            $stmt->bindValue($key, $value, PDO::PARAM_INT);
        } else {
            $stmt->bindValue($key, $value, PDO::PARAM_STR);
        }
    }
    $stmt->execute();
    $articles = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Erreur de récupération des articles : " . $e->getMessage());
    $articles = [];
}

// Compter le nombre total d'articles publiés (sans filtres)
try {
    $total_count_stmt = $pdo->query("SELECT COUNT(*) FROM article_submissions WHERE status = 'published'");
    $total_published_count = $total_count_stmt->fetchColumn();
} catch (PDOException $e) {
    error_log("Erreur de comptage du total des articles publiés : " . $e->getMessage());
    $total_published_count = 0;
}

// Récupération des catégories pour le filtre
try {
    $stmt = $pdo->query("SELECT DISTINCT category FROM article_submissions WHERE status = 'published' ORDER BY category");
    $categories = $stmt->fetchAll(PDO::FETCH_COLUMN);
} catch (PDOException $e) {
    error_log("Erreur de récupération des catégories : " . $e->getMessage());
    $categories = [];
}

// Récupération des articles les plus lus
try {
    $stmt = $pdo->query("
        SELECT id, title, author_name, citation_authors, citation_publication_date 
        FROM article_submissions 
        WHERE status = 'published' 
        ORDER BY views DESC 
        LIMIT 3
    ");
    $popular_articles = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Erreur de récupération des articles populaires : " . $e->getMessage());
    $popular_articles = [];
}
?>

<main>
    <section class="hero py-5 position-relative overflow-hidden mt-5">
        <div class="hero-bg-pattern position-absolute top-0 start-0 w-100 h-100 opacity-10" style="background-size: cover; z-index: 1;"></div>
        
        <div class="position-absolute rounded-circle bg-success opacity-10" style="width: 300px; height: 300px; top: -100px; right: -100px; z-index: 1;"></div>
        <div class="position-absolute rounded-circle bg-primary opacity-10" style="width: 200px; height: 200px; bottom: -50px; left: -50px; z-index: 1;"></div>
        
        <div class="container position-relative" style="z-index: 5;">
            <div class="row align-items-center">
                <div class="col-lg-7" data-aos="fade-right" data-aos-duration="800">
                    <div class="hero-content p-4 p-md-5 bg-white bg-opacity-75 rounded-4 shadow-sm backdrop-blur">
                        <span class="badge bg-ca-primary px-3 py-2 mb-3">Depuis 1961</span>
                        <h1 class="display-4 fw-bold mb-3">
                            <span class="text-dark">Nos </span><span class="text-ca-primary">Archives</span>
                        </h1>
                        <p class="lead text-muted mb-4">Explorez notre collection d'articles scientifiques et découvrez plus de 60 ans de recherche et de réflexion sur l'Afrique</p>
                        
                        <div class="d-flex justify-content-center mt-3 mb-4">
                            <div class="divider-custom">
                                <div class="divider-custom-line"></div>
                                <div class="divider-custom-icon"><i class="bi bi-journals text-ca-primary"></i></div>
                                <div class="divider-custom-line"></div>
                            </div>
                        </div>
                        
                        <div class="archive-stats d-flex justify-content-center gap-4 flex-wrap">
                            <div class="stat-item text-center" data-aos="fade-up" data-aos-delay="200">
                                <div class="stat-icon-container mb-2">
                                    <i class="bi bi-journal-text"></i>
                                </div>
                                <div class="stat-value text-ca-primary fw-bold h4 mb-1"><?php echo $total_published_count; ?></div>
                                <div class="stat-label text-muted small">Articles publiés</div>
                            </div>
                            
                            <div class="stat-item text-center" data-aos="fade-up" data-aos-delay="400">
                                <div class="stat-icon-container mb-2">
                                    <i class="bi bi-people"></i>
                                </div>
                                <div class="stat-value text-ca-primary fw-bold h4 mb-1">1000+</div>
                                <div class="stat-label text-muted small">Auteurs</div>
                            </div>
                            
                            <div class="stat-item text-center" data-aos="fade-up" data-aos-delay="600">
                                <div class="stat-icon-container mb-2">
                                    <i class="bi bi-book"></i>
                                </div>
                                <div class="stat-value text-ca-primary fw-bold h4 mb-1">60+</div>
                                <div class="stat-label text-muted small">Années d'archives</div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-lg-5 d-none d-lg-block" data-aos="fade-left" data-aos-delay="300">
                    <div class="hero-image-container p-3 rounded-4 border border-2 border-ca-primary border-opacity-25 position-relative animate-tilt">
                        <div class="position-absolute top-0 start-0 w-100 h-100 rounded-4" style="background: radial-gradient(circle at 30% 30%, rgba(0, 157, 61, 0.08) 0%, rgba(255, 255, 255, 0) 70%); z-index: -1;"></div>
                        <img src="../assets/images/archive.png" class="img-fluid rounded-4 shadow-sm" alt="Archives Congo-Afrique" style="max-height: 450px;">
                        <div class="position-absolute border border-2 border-dashed border-ca-primary border-opacity-50 rounded-4 top-0 start-0 w-100 h-100" style="transform: translate(8px, 8px); z-index: -1;"></div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="py-5">
        <div class="container">
            <div class="row">
                <!-- Sidebar avec filtres -->
                <div class="col-lg-3">
                    <div class="card shadow-sm mb-4">
                        <div class="card-body">
                            <h3 class="card-title h5 mb-4">Filtres</h3>
                            <form method="GET" action="">
                                <div class="mb-4">
                                    <label class="form-label">Année</label>
                                    <select name="year" class="form-select">
                                        <option value="">Toutes les années</option>
                                        <?php
                                        $currentYear = date('Y');
                                        for($y = $currentYear; $y >= 1961; $y--) {
                                            $selected = ($year == $y) ? 'selected' : '';
                                            echo "<option value='$y' $selected>$y</option>";
                                        }
                                        ?>
                                    </select>
                                </div>

                                <div class="mb-4">
                                    <label class="form-label">Mois</label>
                                    <select name="month" class="form-select">
                                        <option value="">Tous les mois</option>
                                        <?php
                                        $mois_fr = [
                                            '01' => 'Janvier', '02' => 'Février', '03' => 'Mars', '04' => 'Avril',
                                            '05' => 'Mai', '06' => 'Juin', '07' => 'Juillet', '08' => 'Août',
                                            '09' => 'Septembre', '10' => 'Octobre', '11' => 'Novembre', '12' => 'Décembre'
                                        ];
                                        foreach ($mois_fr as $num => $nom) {
                                            $selected = ($month == $num) ? 'selected' : '';
                                            echo "<option value='$num' $selected>$nom</option>";
                                        }
                                        ?>
                                    </select>
                                </div>

                                <div class="mb-4">
                                    <label class="form-label">Catégorie</label>
                                    <?php foreach ($categories as $cat): ?>
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio" name="category" 
                                               id="cat_<?php echo htmlspecialchars($cat); ?>" 
                                               value="<?php echo htmlspecialchars($cat); ?>"
                                               <?php echo ($category == $cat) ? 'checked' : ''; ?>>
                                        <label class="form-check-label" for="cat_<?php echo htmlspecialchars($cat); ?>">
                                            <?php echo htmlspecialchars($cat); ?>
                                        </label>
                                    </div>
                                    <?php endforeach; ?>
                                </div>

                                <button type="submit" class="btn btn-primary w-100">Appliquer les filtres</button>
                            </form>
                        </div>
                    </div>

                    <!-- Lien vers la page des numéros -->
                    <div class="card shadow-sm mb-4">
                        <div class="card-body">
                            <div class="d-flex align-items-center mb-3">
                                <div class="icon-circle bg-primary bg-opacity-10 me-3">
                                    <i class="bi bi-journals text-primary"></i>
                                </div>
                                <h3 class="card-title h5 mb-0">Numéros de la revue</h3>
                            </div>
                            <p class="text-muted small mb-3">Consultez tous les numéros de la revue Congo-Afrique organisés par date de publication.</p>
                            <a href="/numeros" class="btn btn-outline-primary w-100">
                                <i class="bi bi-collection me-2"></i>Voir tous les numéros
                            </a>
                        </div>
                    </div>

                    <!-- Lien vers la page des catégories -->
                    <div class="card shadow-sm mb-4">
                        <div class="card-body">
                            <div class="d-flex align-items-center mb-3">
                                <div class="icon-circle bg-primary bg-opacity-10 me-3">
                                    <i class="bi bi-tags text-primary"></i>
                                </div>
                                <h3 class="card-title h5 mb-0">Catégories d'articles</h3>
                            </div>
                            <p class="text-muted small mb-3">Découvrez notre collection d'articles organisée par thématiques pour faciliter vos recherches.</p>
                            <a href="/categories" class="btn btn-outline-primary w-100">
                                <i class="bi bi-tag me-2"></i>Explorer les catégories
                            </a>
                        </div>
                    </div>

                    <!-- Articles les plus lus -->
                    <div class="card shadow-sm">
                        <div class="card-body">
                            <h3 class="card-title h5 mb-4">Articles les plus lus</h3>
                            <div class="list-group list-group-flush">
                                <?php foreach ($popular_articles as $popular): 
                                    $authors = json_decode($popular['citation_authors'], true) ?? [];
                                    $first_author = !empty($authors) ? trim($authors[0]) : 
                                                 (!empty($popular['author_name']) ? $popular['author_name'] : 'Auteur inconnu');
                                ?>
                                <a href="/article/<?php echo $popular['id']; ?>" class="list-group-item list-group-item-action border-bottom py-3">
                                    <div class="d-flex w-100 justify-content-between">
                                        <h4 class="mb-1 h6 text-dark"><?php echo htmlspecialchars($popular['title']); ?></h4>
                                        <small class="text-muted ms-2"><?php echo date('Y', strtotime($popular['citation_publication_date'])); ?></small>
                                    </div>
                                    <small class="text-muted">Par <?php echo htmlspecialchars($first_author); ?></small>
                                </a>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Liste des articles -->
                <div class="col-lg-9">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <h2 class="h4 mb-0">Articles archivés</h2>
                        <div class="text-muted">
                            <span class="badge bg-primary rounded-pill"><?php echo $total_articles; ?> articles au total</span>
                            <?php if ($total_articles > $per_page): ?>
                                <span class="small ms-2">Page <?php echo $page; ?> sur <?php echo $total_pages; ?></span>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <div class="row g-4">
                        <?php if (empty($articles)): ?>
                            <div class="col-12">
                                <div class="alert alert-info">
                                    Aucun article trouvé pour les critères sélectionnés.
                                </div>
                            </div>
                        <?php else: ?>
                            <?php foreach ($articles as $article): 
                                $authors = json_decode($article['citation_authors'], true) ?? [];
                                $first_author = !empty($authors) ? trim($authors[0]) : 
                                             (!empty($article['author_name']) ? $article['author_name'] : 'Auteur inconnu');
                            ?>
                                <div class="col-md-6">
                                    <div class="card h-100 shadow-sm border-0 article-card">
                                        <div class="card-body">
                                            <div class="d-flex justify-content-between align-items-start mb-3">
                                                <div>
                                                    <span class="badge bg-ca-primary"><?php echo htmlspecialchars($article['category']); ?></span>
                                                    <?php 
                                                    $categoryLower = strtolower($article['category']);
                                                    $isFreeCategory = in_array($categoryLower, ['actualité', 'actualite', 'bnb']);
                                                    if ($isFreeCategory): ?>
                                                        <span class="badge bg-success ms-2 small">
                                                            <i class="bi bi-unlock-fill"></i> GRATUIT
                                                        </span>
                                                    <?php endif; ?>
                                                </div>
                                                <small class="text-muted"><?php echo formatDate($article['citation_publication_date']); ?></small>
                                            </div>
                                            <h3 class="card-title h5 text-dark mb-3"><?php echo htmlspecialchars($article['title']); ?></h3>
                                            <p class="card-text text-muted mb-4"><?php echo displayAbstract($article['abstract'], 150, true); ?></p>
                                            
                                            <!-- Informations de l'auteur -->
                                            <div class="d-flex justify-content-between align-items-center mb-3">
                                                <small class="text-muted">
                                                    <i class="bi bi-person me-1"></i>
                                                    <?php echo htmlspecialchars($first_author); ?>
                                                    <?php if ($article['publication_count'] >= 2): ?>
                                                        <img src="../assets/icons/honor-badge.png" alt="Auteur certifié" class="ms-2 honor-badge" title="Auteur certifié Congo-Afrique">
                                                    <?php endif; ?>
                                                </small>
                                            </div>
                                            
                                            <!-- Statistiques et actions -->
                                            <div class="d-flex justify-content-between align-items-center">
                                                <!-- Nombre de vues -->
                                                <div class="d-flex align-items-center text-muted small">
                                                    <i class="bi bi-eye me-1"></i>
                                                    <span><?php echo number_format($article['views'] ?? 0); ?> vues</span>
                                                </div>
                                                
                                                <!-- Actions -->
                                                <div class="d-flex align-items-center gap-2">
                                                    <!-- Bouton Partager -->
                                                    <button type="button" class="btn btn-sm btn-outline-primary share-btn" 
                                                            data-article-id="<?php echo $article['id']; ?>"
                                                            data-article-title="<?php echo htmlspecialchars($article['title']); ?>"
                                                            data-article-url="<?php echo 'https://congoafrique.cd/article/' . $article['id']; ?>"
                                                            title="Partager cet article">
                                                        <i class="bi bi-share"></i>
                                                    </button>
                                                    
                                                    <!-- Bouton Lire plus -->
                                                    <a href="/article/<?php echo $article['id']; ?>" class="btn btn-sm btn-primary">
                                                        <i class="bi bi-arrow-right me-1"></i>
                                                        Lire plus
                                                    </a>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>

                    <!-- Pagination améliorée -->
                    <?php if ($total_pages > 1): ?>
                        <div class="pagination-container mt-5">
                            <nav aria-label="Pagination des archives">
                                <ul class="pagination pagination-lg justify-content-center flex-wrap">
                                    <?php if ($page > 1): ?>
                                        <li class="page-item">
                                            <a class="page-link" href="?page=<?php echo ($page - 1); ?><?php echo $year ? '&year=' . $year : ''; ?><?php echo $category ? '&category=' . $category : ''; ?><?php echo $month ? '&month=' . $month : ''; ?>" aria-label="Précédent">
                                                <span aria-hidden="true">&laquo;</span>
                                            </a>
                                        </li>
                                    <?php else: ?>
                                        <li class="page-item disabled">
                                            <span class="page-link">&laquo;</span>
                                        </li>
                                    <?php endif; ?>
                                    
                                    <?php
                                    // Déterminer les numéros de page à afficher
                                    $startPage = max(1, $page - 2);
                                    $endPage = min($total_pages, $startPage + 4);
                                    
                                    // Ajuster startPage si nécessaire pour toujours afficher 5 pages
                                    if ($endPage - $startPage < 4) {
                                        $startPage = max(1, $endPage - 4);
                                    }
                                    
                                    // Afficher la première page et "..."
                                    if ($startPage > 1) {
                                        echo '<li class="page-item"><a class="page-link" href="?page=1' . 
                                            ($year ? '&year=' . $year : '') . 
                                            ($category ? '&category=' . $category : '') . 
                                            ($month ? '&month=' . $month : '') . '">1</a></li>';
                                        
                                        if ($startPage > 2) {
                                            echo '<li class="page-item disabled"><span class="page-link">...</span></li>';
                                        }
                                    }
                                    
                                    // Afficher les pages
                                    for ($i = $startPage; $i <= $endPage; $i++) {
                                        $active = $i == $page ? 'active' : '';
                                        echo '<li class="page-item ' . $active . '"><a class="page-link" href="?page=' . $i . 
                                            ($year ? '&year=' . $year : '') . 
                                            ($category ? '&category=' . $category : '') . 
                                            ($month ? '&month=' . $month : '') . '">' . $i . '</a></li>';
                                    }
                                    
                                    // Afficher "..." et la dernière page
                                    if ($endPage < $total_pages) {
                                        if ($endPage < $total_pages - 1) {
                                            echo '<li class="page-item disabled"><span class="page-link">...</span></li>';
                                        }
                                        
                                        echo '<li class="page-item"><a class="page-link" href="?page=' . $total_pages . 
                                            ($year ? '&year=' . $year : '') . 
                                            ($category ? '&category=' . $category : '') . 
                                            ($month ? '&month=' . $month : '') . '">' . $total_pages . '</a></li>';
                                    }
                                    ?>
                                    
                                    <?php if ($page < $total_pages): ?>
                                        <li class="page-item">
                                            <a class="page-link" href="?page=<?php echo ($page + 1); ?><?php echo $year ? '&year=' . $year : ''; ?><?php echo $category ? '&category=' . $category : ''; ?><?php echo $month ? '&month=' . $month : ''; ?>" aria-label="Suivant">
                                                <span aria-hidden="true">&raquo;</span>
                                            </a>
                                        </li>
                                    <?php else: ?>
                                        <li class="page-item disabled">
                                            <span class="page-link">&raquo;</span>
                                        </li>
                                    <?php endif; ?>
                                </ul>
                            </nav>
                            <div class="text-center text-muted mt-2">
                                <small>Page <?php echo $page; ?> sur <?php echo $total_pages; ?> • Affichage de <?php echo count($articles); ?> article(s) sur <?php echo $total_articles; ?></small>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </section>
</main>

<?php include '../includes/footer.php'; ?>

<!-- Ajout des styles personnalisés -->
<style>
/* Couleurs Congo-Afrique */
.bg-ca-primary {
    background-color: #009d3d !important;
}

.text-ca-primary {
    color: #009d3d !important;
}

.border-ca-primary {
    border-color: #009d3d !important;
}

/* Styles des articles */
.article-card {
    transition: transform 0.3s ease, box-shadow 0.3s ease;
    position: relative;
    display: block;
}

.article-card:hover {
    transform: translateY(-5px);
}

.article-card .card {
    border-radius: 8px;
    overflow: hidden;
}

.article-card .card-body {
    padding: 1.5rem;
}

.article-card .badge {
    font-size: 0.75rem;
    padding: 0.35em 0.65em;
    font-weight: 500;
    background-color: #009d3d;
    color: white;
}

.article-card .card-title {
    font-weight: 600;
    line-height: 1.4;
}

.article-card .card-text {
    font-size: 0.9rem;
    line-height: 1.6;
}

/* Style du bouton Lire la suite */
.read-more-btn {
    display: inline-block;
    font-size: 0.9rem;
    font-weight: 500;
    padding: 0.25rem 0.5rem;
    border-radius: 4px;
    transition: background-color 0.3s ease, color 0.3s ease;
}

.article-card:hover .read-more-btn {
    background-color: #009d3d;
    color: white !important;
}

/* Styles de la pagination */
.pagination .page-link {
    color: #009d3d;
    border: 1px solid #dee2e6;
    padding: 0.5rem 1rem;
}

.pagination .page-item.active .page-link {
    background-color: #009d3d;
    border-color: #009d3d;
    color: white;
}

.pagination .page-link:hover {
    background-color: #f8f9fa;
    color: #007a2f;
}

/* Styles pour la section héro */
.hero {
    min-height: 60vh;
    display: flex;
    align-items: center;
    position: relative;
}

.hero-content {
    backdrop-filter: blur(5px);
    transition: transform 0.3s ease, box-shadow 0.3s ease;
    position: relative;
    z-index: 10;
}

.hero-content:hover {
    transform: translateY(-5px);
    box-shadow: 0 15px 30px rgba(0,0,0,0.1) !important;
}

/* Divider custom */
.divider-custom {
    width: 100%;
    max-width: 150px;
    display: flex;
    justify-content: center;
    align-items: center;
    margin: 1rem 0;
}

.divider-custom-line {
    width: 100%;
    max-width: 45px;
    height: 2px;
    background-color: #009d3d;
    border-radius: 2px;
}

.divider-custom-icon {
    font-size: 1.5rem;
    margin: 0 12px;
}

/* Stats styles */
.archive-stats {
    padding: 1rem 0;
}

.stat-item {
    padding: 1rem;
    transition: all 0.3s ease;
}

.stat-item:hover {
    transform: translateY(-5px);
}

.stat-icon-container {
    width: 50px;
    height: 50px;
    background-color: rgba(0, 157, 61, 0.1);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto;
    transition: all 0.3s ease;
}

.stat-icon-container i {
    font-size: 1.5rem;
    color: #009d3d;
}

.stat-item:hover .stat-icon-container {
    background-color: #009d3d;
    transform: scale(1.1);
}

.stat-item:hover .stat-icon-container i {
    color: white;
}

.stat-value {
    font-size: 1.75rem;
    transition: all 0.3s ease;
}

.stat-item:hover .stat-value {
    transform: scale(1.1);
}

.stat-label {
    font-size: 0.875rem;
    opacity: 0.8;
}

/* Animation pour les stats */
@keyframes countUp {
    from {
        opacity: 0;
        transform: translateY(20px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.stat-item {
    animation: countUp 0.5s ease forwards;
}

.stat-item:nth-child(1) { animation-delay: 0.2s; }
.stat-item:nth-child(2) { animation-delay: 0.4s; }
.stat-item:nth-child(3) { animation-delay: 0.6s; }

/* Animation pour l'image des archives */
.animate-tilt {
    transition: transform 0.5s ease;
}

.animate-tilt:hover {
    transform: perspective(1000px) rotateY(2deg) rotateX(1deg);
}

.backdrop-blur {
    backdrop-filter: blur(5px);
    -webkit-backdrop-filter: blur(5px);
}

/* Style pour l'icône en cercle dans la sidebar */
.icon-circle {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
}

.icon-circle i {
    font-size: 1.25rem;
}

.honor-badge {
    width: 22px;
    height: 22px;
    vertical-align: middle;
    margin-left: 6px;
    object-fit: cover;
}

/* Ajouter un style personnalisé pour améliorer l'affichage de la pagination */
.pagination-container {
    margin-bottom: 2rem;
}
.pagination .page-item .page-link {
    color: var(--ca-primary);
    border-color: #dee2e6;
    transition: all 0.2s ease-in-out;
}
.pagination .page-item.active .page-link {
    background-color: var(--ca-primary);
    border-color: var(--ca-primary);
    color: white;
}
.pagination .page-item .page-link:hover {
    background-color: rgba(0, 157, 61, 0.1);
    border-color: var(--ca-primary);
    color: var(--ca-primary);
}
.pagination .page-item.disabled .page-link {
    color: #6c757d;
    pointer-events: none;
    background-color: #fff;
    border-color: #dee2e6;
}

/* Styles pour les cartes d'articles améliorées */
.article-card {
    transition: all 0.3s ease;
    cursor: pointer;
}

.article-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 10px 25px rgba(0, 0, 0, 0.15) !important;
}

.article-card .card-body {
    display: flex;
    flex-direction: column;
    height: 100%;
}

.article-card .card-text {
    flex-grow: 1;
    margin-bottom: 1rem;
}

/* Styles pour les boutons de partage et actions */
.share-btn {
    transition: all 0.2s ease;
}

.share-btn:hover {
    transform: scale(1.1);
}

.share-btn:active {
    transform: scale(0.95);
}

/* Styles pour le modal de partage */
.share-platform-btn {
    transition: all 0.2s ease;
}

.share-platform-btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
}

/* Animation pour le compteur de vues */
.views-count {
    animation: pulse 2s infinite;
}

@keyframes pulse {
    0% { opacity: 1; }
    50% { opacity: 0.7; }
    100% { opacity: 1; }
}

/* Responsive pour les cartes */
@media (max-width: 768px) {
    .article-card .d-flex.justify-content-between {
        flex-direction: column;
        gap: 0.5rem;
    }
    
    .article-card .d-flex.align-items-center.gap-2 {
        justify-content: center;
    }
}
</style>

<!-- Modal de partage -->
<div class="modal fade" id="shareModal" tabindex="-1" aria-labelledby="shareModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header bg-primary text-white border-0">
                <h5 class="modal-title" id="shareModalLabel">
                    <i class="bi bi-share me-2"></i>
                    Partager cet article
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <div class="mb-4">
                    <h6 class="fw-bold mb-2">Article :</h6>
                    <p class="text-muted mb-0" id="shareArticleTitle"></p>
                </div>
                
                <div class="mb-4">
                    <label for="shareUrl" class="form-label">Lien de l'article :</label>
                    <div class="input-group">
                        <input type="text" class="form-control" id="shareUrl" readonly>
                        <button class="btn btn-outline-primary" type="button" id="copyUrlBtn">
                            <i class="bi bi-clipboard"></i>
                        </button>
                    </div>
                </div>
                
                <div class="mb-4">
                    <h6 class="fw-bold mb-3">Partager sur :</h6>
                    <div class="row g-2">
                        <div class="col-6">
                            <button type="button" class="btn btn-outline-primary w-100 share-platform-btn" data-platform="facebook">
                                <i class="bi bi-facebook me-2"></i>
                                Facebook
                            </button>
                        </div>
                        <div class="col-6">
                            <button type="button" class="btn btn-outline-info w-100 share-platform-btn" data-platform="twitter">
                                <i class="bi bi-twitter me-2"></i>
                                Twitter
                            </button>
                        </div>
                        <div class="col-6">
                            <button type="button" class="btn btn-outline-success w-100 share-platform-btn" data-platform="whatsapp">
                                <i class="bi bi-whatsapp me-2"></i>
                                WhatsApp
                            </button>
                        </div>
                        <div class="col-6">
                            <button type="button" class="btn btn-outline-secondary w-100 share-platform-btn" data-platform="linkedin">
                                <i class="bi bi-linkedin me-2"></i>
                                LinkedIn
                            </button>
                        </div>
                        <div class="col-6">
                            <button type="button" class="btn btn-outline-danger w-100 share-platform-btn" data-platform="email">
                                <i class="bi bi-envelope me-2"></i>
                                Email
                            </button>
                        </div>
                        <div class="col-6">
                            <button type="button" class="btn btn-outline-dark w-100 share-platform-btn" data-platform="telegram">
                                <i class="bi bi-telegram me-2"></i>
                                Telegram
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        // Animation pour l'image
        const heroImage = document.querySelector('.hero-image-container');
        if (heroImage) {
            heroImage.addEventListener('mousemove', function(e) {
                const x = (window.innerWidth / 2 - e.pageX) / 50;
                const y = (window.innerHeight / 2 - e.pageY) / 50;
                
                const img = this.querySelector('img');
                if (img) {
                    img.style.transform = `translateX(${x}px) translateY(${y}px)`;
                }
            });
            
            heroImage.addEventListener('mouseleave', function() {
                const img = this.querySelector('img');
                if (img) {
                    img.style.transform = 'translateX(0) translateY(0)';
                }
            });
        }
        
        // Gestion du partage
        const shareModal = new bootstrap.Modal(document.getElementById('shareModal'));
        const shareBtns = document.querySelectorAll('.share-btn');
        const shareArticleTitle = document.getElementById('shareArticleTitle');
        const shareUrl = document.getElementById('shareUrl');
        const copyUrlBtn = document.getElementById('copyUrlBtn');
        const sharePlatformBtns = document.querySelectorAll('.share-platform-btn');
        
        // Ouvrir le modal de partage
        shareBtns.forEach(btn => {
            btn.addEventListener('click', function(e) {
                e.preventDefault();
                e.stopPropagation();
                
                const articleId = this.getAttribute('data-article-id');
                const articleTitle = this.getAttribute('data-article-title');
                const articleUrl = this.getAttribute('data-article-url');
                
                shareArticleTitle.textContent = articleTitle;
                shareUrl.value = articleUrl;
                
                shareModal.show();
            });
        });
        
        // Copier l'URL
        copyUrlBtn.addEventListener('click', function() {
            shareUrl.select();
            shareUrl.setSelectionRange(0, 99999);
            document.execCommand('copy');
            
            // Feedback visuel
            const originalText = this.innerHTML;
            this.innerHTML = '<i class="bi bi-check"></i> Copié !';
            this.classList.remove('btn-outline-primary');
            this.classList.add('btn-success');
            
            setTimeout(() => {
                this.innerHTML = originalText;
                this.classList.remove('btn-success');
                this.classList.add('btn-outline-primary');
            }, 2000);
        });
        
        // Partager sur les plateformes
        sharePlatformBtns.forEach(btn => {
            btn.addEventListener('click', function() {
                const platform = this.getAttribute('data-platform');
                const url = shareUrl.value;
                const title = shareArticleTitle.textContent;
                const text = `Découvrez cet article intéressant : ${title}`;
                
                let shareUrl = '';
                
                switch(platform) {
                    case 'facebook':
                        shareUrl = `https://www.facebook.com/sharer/sharer.php?u=${encodeURIComponent(url)}`;
                        break;
                    case 'twitter':
                        shareUrl = `https://twitter.com/intent/tweet?url=${encodeURIComponent(url)}&text=${encodeURIComponent(text)}`;
                        break;
                    case 'whatsapp':
                        shareUrl = `https://wa.me/?text=${encodeURIComponent(text + ' ' + url)}`;
                        break;
                    case 'linkedin':
                        shareUrl = `https://www.linkedin.com/sharing/share-offsite/?url=${encodeURIComponent(url)}`;
                        break;
                    case 'email':
                        shareUrl = `mailto:?subject=${encodeURIComponent(title)}&body=${encodeURIComponent(text + ' ' + url)}`;
                        break;
                    case 'telegram':
                        shareUrl = `https://t.me/share/url?url=${encodeURIComponent(url)}&text=${encodeURIComponent(text)}`;
                        break;
                }
                
                if (shareUrl) {
                    window.open(shareUrl, '_blank', 'width=600,height=400');
                }
            });
        });
        
        // Empêcher la propagation des clics sur les boutons
        document.querySelectorAll('.btn').forEach(btn => {
            btn.addEventListener('click', function(e) {
                e.stopPropagation();
            });
        });
    });
</script> 