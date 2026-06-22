<?php
// Définir le titre de la page
$pageTitle = "Catégories d'articles";

// Inclure les fichiers nécessaires
require_once '../config/database.php';
require_once '../includes/functions.php';
include '../includes/header.php';

// Configuration de la locale française
setlocale(LC_TIME, 'fr_FR.UTF8', 'fr.UTF8', 'fr_FR.UTF-8', 'fr.UTF-8');

// Pagination
$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
$limit = 8; // Nombre de catégories par page
$offset = ($page - 1) * $limit;

// Récupérer toutes les catégories avec le nombre d'articles
try {
    $sql = "
        SELECT 
            category, 
            COUNT(*) as article_count
        FROM article_submissions 
        WHERE status = 'published' AND category IS NOT NULL AND category != ''
        GROUP BY category
        ORDER BY article_count DESC
        LIMIT :offset, :limit
    ";
    
    $stmt = $pdo->prepare($sql);
    $stmt->bindParam(':offset', $offset, PDO::PARAM_INT);
    $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
    $stmt->execute();
    $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Comptage total des catégories pour pagination
    $countStmt = $pdo->query("
        SELECT COUNT(DISTINCT category) as total
        FROM article_submissions 
        WHERE status = 'published' AND category IS NOT NULL AND category != ''
    ");
    $totalCategories = $countStmt->fetch(PDO::FETCH_ASSOC)['total'];
    $totalPages = ceil($totalCategories / $limit);
    
} catch (PDOException $e) {
    error_log("Erreur lors de la récupération des catégories : " . $e->getMessage());
    $categories = [];
    $totalCategories = 0;
    $totalPages = 0;
}

// Récupération des derniers articles publiés
try {
    $recentArticlesSql = "
        SELECT id, title, category, citation_publication_date, author_name, abstract
        FROM article_submissions
        WHERE status = 'published'
        ORDER BY citation_publication_date DESC
        LIMIT 5
    ";
    $recentArticlesStmt = $pdo->query($recentArticlesSql);
    $recentArticles = $recentArticlesStmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Erreur lors de la récupération des articles récents : " . $e->getMessage());
    $recentArticles = [];
}
?>

<!-- Section Hero améliorée -->
<section class="hero position-relative overflow-hidden" style="background-color: #009c3d; min-height: 40vh; margin-top: -1px;">
    <!-- Patron d'arrière-plan -->
    <div class="position-absolute top-0 start-0 w-100 h-100" style="background-image: url('../assets/images/pattern-dot.png'); opacity: 0.1;"></div>
    
    <!-- Cercles décoratifs -->
    <div class="position-absolute top-0 start-0 translate-middle-y" data-aos="fade-right">
        <div class="rounded-circle animate-pulse" style="width: 300px; height: 300px; background: linear-gradient(45deg, rgba(191, 229, 187, 0.1), rgba(191, 229, 187, 0.05)); filter: blur(4px);"></div>
    </div>
    <div class="position-absolute bottom-0 end-0 translate-middle-y" data-aos="fade-left">
        <div class="rounded-circle animate-float" style="width: 250px; height: 250px; background: linear-gradient(45deg, rgba(191, 229, 187, 0.1), rgba(191, 229, 187, 0.05)); filter: blur(3px);"></div>
    </div>

    <div class="container position-relative py-5">
        <div class="row align-items-center">
            <div class="col-lg-6" data-aos="fade-right">
                <div class="hero-content p-4">
                    <div class="mb-3 d-inline-block px-3 py-1 rounded-pill" style="background-color: rgba(191, 229, 187, 0.1); color: #bfe5bb;">
                        <i class="bi bi-tags me-2"></i>Explorer par thème
                    </div>
                    <h1 class="display-4 mb-4 fw-bold" style="color: #bfe5bb;">Catégories d'articles</h1>
                    <p class="lead mb-4" style="color: #bfe5bb;">Découvrez notre collection d'articles organisée par thématiques pour faciliter vos recherches sur l'Afrique et ses enjeux.</p>
                    
                    <!-- Statistiques intégrées dans des badges -->
                    <div class="d-flex flex-wrap gap-3 mt-4">
                        <div class="px-3 py-2 rounded-3" style="background-color: rgba(191, 229, 187, 0.15);">
                            <div class="d-flex align-items-center">
                                <i class="bi bi-tag me-2" style="color: #bfe5bb;"></i>
                                <div>
                                    <div class="fw-bold fs-5" style="color: #bfe5bb;"><?php echo $totalCategories; ?></div>
                                    <div class="small" style="color: #bfe5bb;">Catégories</div>
                                </div>
                            </div>
                        </div>
                        <div class="px-3 py-2 rounded-3" style="background-color: rgba(191, 229, 187, 0.15);">
                            <div class="d-flex align-items-center">
                                <i class="bi bi-journal-text me-2" style="color: #bfe5bb;"></i>
                                <div>
                                    <div class="fw-bold fs-5" style="color: #bfe5bb;">5000+</div>
                                    <div class="small" style="color: #bfe5bb;">Articles publiés</div>
                                </div>
                            </div>
                        </div>
                        <div class="px-3 py-2 rounded-3" style="background-color: rgba(191, 229, 187, 0.15);">
                            <div class="d-flex align-items-center">
                                <i class="bi bi-search me-2" style="color: #bfe5bb;"></i>
                                <div>
                                    <div class="fw-bold fs-5" style="color: #bfe5bb;">Facile</div>
                                    <div class="small" style="color: #bfe5bb;">Recherche thématique</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-lg-6" data-aos="fade-left">
                <div class="hero-image text-center position-relative p-4">
                    <!-- Fond radial -->
                    <div class="position-absolute top-50 start-50 translate-middle" style="width: 85%; height: 85%; background: radial-gradient(circle, rgba(191, 229, 187, 0.1) 0%, rgba(255,255,255,0) 70%); z-index: -1;"></div>
                    
                    <!-- Image avec bordure en pointillés -->
                    <div class="position-relative img-container overflow-hidden" style="border-radius: 20px; box-shadow: 0 10px 30px rgba(0,0,0,0.1);">
                        <div class="position-absolute top-0 start-0 w-100 h-100" style="border: 2px dashed rgba(191, 229, 187, 0.3); border-radius: 20px; transform: translate(10px, 10px);"></div>
                        <img src="../assets/images/CA.jpg" alt="Catégories d'articles" class="img-fluid" style="max-width: 400px; border-radius: 18px; transform-style: preserve-3d;" id="hero-image">
                    </div>
                    
                    <!-- Badges flottants -->
                    <div class="position-absolute animate-float" style="top: 20%; right: 5%; background-color: white; padding: 10px; border-radius: 10px; box-shadow: 0 5px 15px rgba(0,0,0,0.1);">
                        <i class="bi bi-tag-fill text-success"></i>
                    </div>
                    <div class="position-absolute animate-float delay-1" style="bottom: 20%; left: 5%; background-color: white; padding: 10px; border-radius: 10px; box-shadow: 0 5px 15px rgba(0,0,0,0.1);">
                        <i class="bi bi-diagram-3 text-primary"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="py-5">
    <div class="container">
        <!-- Liens rapides vers les autres pages -->
        <div class="row mb-5">
            <div class="col-md-6 mx-auto">
                <div class="card shadow-sm border-0 rounded-4 overflow-hidden mb-4">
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
            </div>
            <div class="col-md-6 mx-auto">
                <div class="card shadow-sm border-0 rounded-4 overflow-hidden">
                    <div class="card-body">
                        <div class="d-flex align-items-center mb-3">
                            <div class="icon-circle bg-primary bg-opacity-10 me-3">
                                <i class="bi bi-archive text-primary"></i>
                            </div>
                            <h3 class="card-title h5 mb-0">Archives des articles</h3>
                        </div>
                        <p class="text-muted small mb-3">Parcourez l'ensemble des articles publiés dans la revue Congo-Afrique avec des options de filtrage avancées.</p>
                        <a href="/archives" class="btn btn-outline-primary w-100">
                            <i class="bi bi-journal-text me-2"></i>Consulter les archives
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Titre de section avec séparateur -->
        <div class="row mb-4">
            <div class="col-12 text-center">
                <h2 class="h3 mb-0">Toutes les catégories</h2>
                <div class="d-flex justify-content-center mt-3">
                    <div style="height: 4px; width: 50px; background-color: #009d3d;" class="rounded-pill"></div>
                </div>
            </div>
        </div>

        <!-- Liste des catégories -->
        <div class="row g-4">
            <?php if (empty($categories)): ?>
                <div class="col-12 text-center">
                    <div class="alert alert-info">
                        <i class="bi bi-info-circle me-2"></i>
                        Aucune catégorie trouvée.
                    </div>
                </div>
            <?php else: ?>
                <?php foreach ($categories as $category): ?>
                    <div class="col-md-6 col-lg-6 mb-4" data-aos="fade-up">
                        <div class="card h-100 shadow-sm hover-card border-0 rounded-4 overflow-hidden">
                            <!-- Bandeau supérieur avec le nom de la catégorie -->
                            <div class="card-header border-0 py-3 bg-light">
                                <div class="d-flex justify-content-between align-items-center">
                                    <h3 class="h4 card-title mb-0">
                                        <i class="bi bi-tag me-2 text-primary"></i>
                                        <?php echo htmlspecialchars($category['category']); ?>
                                    </h3>
                                    <div class="badge bg-primary rounded-pill px-3 py-2">
                                        <?php echo $category['article_count']; ?> articles
                                    </div>
                                </div>
                            </div>
                            
                            <div class="card-body p-4">
                                <?php
                                // Récupérer un aperçu des articles récents dans cette catégorie
                                $previewSql = "
                                    SELECT id, title, author_name, abstract, citation_publication_date  
                                    FROM article_submissions 
                                    WHERE status = 'published' AND category = :category
                                    ORDER BY citation_publication_date DESC
                                    LIMIT 3
                                ";
                                $previewStmt = $pdo->prepare($previewSql);
                                $previewStmt->bindParam(':category', $category['category'], PDO::PARAM_STR);
                                $previewStmt->execute();
                                $previewArticles = $previewStmt->fetchAll(PDO::FETCH_ASSOC);
                                ?>
                                
                                <ul class="list-group list-group-flush">
                                    <?php foreach ($previewArticles as $index => $article): ?>
                                        <li class="list-group-item px-0 <?php echo $index == 0 ? 'pb-3 pt-0 border-top-0' : 'py-3'; ?> <?php echo $index == count($previewArticles) - 1 ? 'border-bottom-0' : ''; ?>">
                                            <a href="/article/<?php echo $article['id']; ?>" class="text-decoration-none d-block">
                                                <h5 class="mb-2 text-primary"><?php echo htmlspecialchars($article['title']); ?></h5>
                                                <div class="d-flex align-items-center mb-2">
                                                    <i class="bi bi-person-circle text-muted me-2"></i>
                                                    <span class="text-muted"><?php echo htmlspecialchars($article['author_name']); ?></span>
                                                    <span class="text-muted ms-3"><i class="bi bi-calendar-date me-1"></i><?php echo date('d/m/Y', strtotime($article['citation_publication_date'])); ?></span>
                                                </div>
                                                <?php if (!empty($article['abstract'])): ?>
                                                    <p class="text-muted small mb-0"><?php echo htmlspecialchars(substr($article['abstract'], 0, 120)) . '...'; ?></p>
                                                <?php endif; ?>
                                            </a>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                                
                                <?php if ($category['article_count'] > count($previewArticles)): ?>
                                    <div class="alert alert-light border mt-3 mb-0 d-flex align-items-center">
                                        <i class="bi bi-plus-circle-fill text-primary me-2 fs-5"></i>
                                        <span><?php echo $category['article_count'] - count($previewArticles); ?> autres articles dans cette catégorie</span>
                                    </div>
                                <?php endif; ?>
                            </div>
                            
                            <div class="card-footer bg-white p-3 border-top-0">
                                <a href="/archives/categorie/<?php echo urlencode($category['category']); ?>" class="btn btn-outline-primary w-100">
                                    <i class="bi bi-journal-text me-2"></i>Voir tous les articles
                                </a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <!-- Pagination améliorée -->
        <?php if ($totalPages > 1): ?>
            <div class="row mt-5">
                <div class="col-12">
                    <nav aria-label="Pagination des catégories">
                        <ul class="pagination pagination-lg justify-content-center">
                            <?php if ($page > 1): ?>
                                <li class="page-item">
                                    <a class="page-link" href="/categories?page=<?php echo $page - 1; ?>">
                                        <i class="bi bi-chevron-left"></i> 
                                    </a>
                                </li>
                            <?php else: ?>
                                <li class="page-item disabled">
                                    <span class="page-link"><i class="bi bi-chevron-left"></i></span>
                                </li>
                            <?php endif; ?>
                            
                            <?php
                            $startPage = max(1, $page - 2);
                            $endPage = min($totalPages, $page + 2);
                            
                            if ($startPage > 1) {
                                echo '<li class="page-item"><a class="page-link" href="/categories?page=1">1</a></li>';
                                if ($startPage > 2) {
                                    echo '<li class="page-item disabled"><span class="page-link">...</span></li>';
                                }
                            }
                            
                            for ($i = $startPage; $i <= $endPage; $i++) {
                                if ($i == $page) {
                                    echo '<li class="page-item active"><span class="page-link">' . $i . '</span></li>';
                                } else {
                                    echo '<li class="page-item"><a class="page-link" href="/categories?page=' . $i . '">' . $i . '</a></li>';
                                }
                            }
                            
                            if ($endPage < $totalPages) {
                                if ($endPage < $totalPages - 1) {
                                    echo '<li class="page-item disabled"><span class="page-link">...</span></li>';
                                }
                                echo '<li class="page-item"><a class="page-link" href="/categories?page=' . $totalPages . '">' . $totalPages . '</a></li>';
                            }
                            ?>
                            
                            <?php if ($page < $totalPages): ?>
                                <li class="page-item">
                                    <a class="page-link" href="/categories?page=<?php echo $page + 1; ?>">
                                        <i class="bi bi-chevron-right"></i>
                                    </a>
                                </li>
                            <?php else: ?>
                                <li class="page-item disabled">
                                    <span class="page-link"><i class="bi bi-chevron-right"></i></span>
                                </li>
                            <?php endif; ?>
                        </ul>
                    </nav>
                </div>
            </div>
        <?php endif; ?>
    </div>
</section>

<!-- Style spécifique à la page -->
<style>
    .hover-card {
        transition: transform 0.3s ease, box-shadow 0.3s ease;
    }
    
    .hover-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 15px 30px rgba(0, 0, 0, 0.1) !important;
    }
    
    .pagination .page-link {
        border-radius: 50%;
        margin: 0 5px;
        width: 40px;
        height: 40px;
        display: flex;
        align-items: center;
        justify-content: center;
        color: #495057;
        border: none;
        background-color: #f8f9fa;
    }
    
    .pagination .page-item.active .page-link {
        background-color: #009d3d;
        color: white;
    }
    
    .pagination .page-link:hover {
        background-color: #e9ecef;
        color: #009d3d;
    }
    
    .pagination .page-item.disabled .page-link {
        color: #adb5bd;
        background-color: #f8f9fa;
    }
    
    /* Style pour les badges */
    .badge.bg-primary {
        background-color: #009d3d !important;
    }
    
    /* Style pour les liens dans les articles */
    .list-group-item a:hover h5 {
        color: #007a2f !important;
    }
    
    .list-group-item a {
        transition: all 0.2s ease;
    }
    
    .list-group-item a:hover {
        padding-left: 5px;
    }
    
    /* Style pour les icônes circulaires */
    .icon-circle {
        width: 40px;
        height: 40px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.2rem;
    }

    @keyframes float {
        0% { transform: translateY(0px); }
        50% { transform: translateY(-10px); }
        100% { transform: translateY(0px); }
    }

    @keyframes pulse {
        0% { transform: scale(1); opacity: 0.8; }
        50% { transform: scale(1.05); opacity: 0.6; }
        100% { transform: scale(1); opacity: 0.8; }
    }

    .animate-float {
        animation: float 3s ease-in-out infinite;
    }

    .animate-pulse {
        animation: pulse 2s ease-in-out infinite;
    }

    .delay-1 {
        animation-delay: 0.5s;
    }
</style>

<!-- Script pour animation AOS -->
<script>
    document.addEventListener('DOMContentLoaded', function() {
        // Initialiser AOS
        if (typeof AOS !== 'undefined') {
            AOS.init({
                duration: 800,
                once: true,
                offset: 100
            });
        }
    });
</script>

<?php include '../includes/footer.php'; ?> 