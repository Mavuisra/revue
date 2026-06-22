<?php
// Définir le titre de la page
$pageTitle = "Numéros de la revue";

// Inclure les fichiers nécessaires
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
require_once '../includes/functions.php';
include '../includes/header.php';

// Configuration de la locale française
setlocale(LC_TIME, 'fr_FR.UTF8', 'fr.UTF8', 'fr_FR.UTF-8', 'fr.UTF-8');

// Pagination
$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
$limit = 8; // Nombre de numéros par page
$offset = ($page - 1) * $limit;

// Récupérer les années disponibles pour le filtre
try {
    $yearStmt = $pdo->query("
        SELECT DISTINCT YEAR(citation_publication_date) as year 
        FROM article_submissions 
        WHERE status = 'published'
          AND citation_publication_date IS NOT NULL
          AND citation_publication_date != '0000-00-00'
          AND citation_publication_date != '0000-00-00 00:00:00'
          AND YEAR(citation_publication_date) >= 1960
        ORDER BY year DESC
    ");
    $years = array_values(array_filter(
        $yearStmt->fetchAll(PDO::FETCH_COLUMN),
        static fn($y) => (int)$y >= 1960
    ));
} catch (PDOException $e) {
    error_log("Erreur lors de la récupération des années : " . $e->getMessage());
    $years = [];
}

// Filtre par année
$selectedYear = isset($_GET['year']) ? intval($_GET['year']) : 0;
$yearFilter = $selectedYear > 0 ? "AND YEAR(citation_publication_date) = $selectedYear" : "";

// Récupérer les numéros (regroupés par mois et année)
try {
    $sql = "
        SELECT 
            DATE_FORMAT(citation_publication_date, '%Y-%m') as issue_date,
            MIN(citation_publication_date) as publication_date,
            COUNT(*) as article_count,
            GROUP_CONCAT(id) as article_ids,
            MAX(citation_volume) as volume,
            MAX(citation_issue) as issue_number
        FROM article_submissions 
        WHERE status = 'published'
          AND citation_publication_date IS NOT NULL
          AND citation_publication_date != '0000-00-00'
          AND citation_publication_date != '0000-00-00 00:00:00'
          AND YEAR(citation_publication_date) >= 1960
          $yearFilter
        GROUP BY DATE_FORMAT(citation_publication_date, '%Y-%m')
        ORDER BY issue_date DESC
        LIMIT :offset, :limit
    ";
    
    $stmt = $pdo->prepare($sql);
    $stmt->bindParam(':offset', $offset, PDO::PARAM_INT);
    $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
    $stmt->execute();
    $issues = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Comptage total pour pagination
    $countStmt = $pdo->query("
        SELECT COUNT(DISTINCT DATE_FORMAT(citation_publication_date, '%Y-%m')) as total
        FROM article_submissions 
        WHERE status = 'published'
          AND citation_publication_date IS NOT NULL
          AND citation_publication_date != '0000-00-00'
          AND citation_publication_date != '0000-00-00 00:00:00'
          AND YEAR(citation_publication_date) >= 1960
          $yearFilter
    ");
    $totalIssues = $countStmt->fetch(PDO::FETCH_ASSOC)['total'];
    $totalPages = ceil($totalIssues / $limit);
    
} catch (PDOException $e) {
    error_log("Erreur lors de la récupération des numéros : " . $e->getMessage());
    $issues = [];
    $totalIssues = 0;
    $totalPages = 0;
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
                        <i class="bi bi-journal-richtext me-2"></i>Collection complète
                    </div>
                    <h1 class="display-4 mb-4 fw-bold" style="color: #bfe5bb;">Numéros de la Revue Congo-Afrique</h1>
                    <p class="lead mb-4" style="color: #bfe5bb;">Explorez notre collection de numéros publiés depuis 1961, une référence académique incontournable pour la recherche en Afrique.</p>
                    
                    <!-- Statistiques intégrées dans des badges -->
                    <div class="d-flex flex-wrap gap-3 mt-4">
                        <div class="px-3 py-2 rounded-3" style="background-color: rgba(191, 229, 187, 0.15);">
                            <div class="d-flex align-items-center">
                                <i class="bi bi-calendar-range me-2" style="color: #bfe5bb;"></i>
                                <div>
                                    <div class="fw-bold fs-5" style="color: #bfe5bb;"><?php echo count($years); ?></div>
                                    <div class="small" style="color: #bfe5bb;">Années d'archives</div>
                                </div>
                            </div>
                        </div>
                        <div class="px-3 py-2 rounded-3" style="background-color: rgba(191, 229, 187, 0.15);">
                            <div class="d-flex align-items-center">
                                <i class="bi bi-journals me-2" style="color: #bfe5bb;"></i>
                                <div>
                                    <div class="fw-bold fs-5" style="color: #bfe5bb;"><?php echo $totalIssues; ?></div>
                                    <div class="small" style="color: #bfe5bb;">Numéros publiés</div>
                                </div>
                            </div>
                        </div>
                        <div class="px-3 py-2 rounded-3" style="background-color: rgba(191, 229, 187, 0.15);">
                            <div class="d-flex align-items-center">
                                <i class="bi bi-file-text me-2" style="color: #bfe5bb;"></i>
                                <div>
                                    <div class="fw-bold fs-5" style="color: #bfe5bb;">10+</div>
                                    <div class="small" style="color: #bfe5bb;">Articles par numéro</div>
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
                        <img src="../assets/images/CA.jpg" alt="Collection de magazines" class="img-fluid" style="max-width: 400px; border-radius: 18px; transform-style: preserve-3d;" id="hero-image">
                    </div>
                    
                    <!-- Badges flottants -->
                    <div class="position-absolute animate-float" style="top: 20%; right: 5%; background-color: white; padding: 10px; border-radius: 10px; box-shadow: 0 5px 15px rgba(0,0,0,0.1);">
                        <i class="bi bi-book text-success"></i>
                    </div>
                    <div class="position-absolute animate-float delay-1" style="bottom: 20%; left: 5%; background-color: white; padding: 10px; border-radius: 10px; box-shadow: 0 5px 15px rgba(0,0,0,0.1);">
                        <i class="bi bi-journal-bookmark text-primary"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="py-5">
    <div class="container">
        <!-- Filtres améliorés -->
        <div class="row mb-5">
            <div class="col-md-8 mx-auto">
                <div class="card shadow-sm border-0 rounded-4 overflow-hidden">
                    <div class="card-header bg-light py-3 border-0">
                        <h5 class="card-title mb-0"><i class="bi bi-funnel me-2 text-primary"></i>Filtrer les numéros par année</h5>
                    </div>
                    <div class="card-body py-4">
                        <form action="" method="GET" class="d-flex align-items-center">
                            <label for="year" class="form-label me-3 mb-0 fw-medium">Sélectionner une année :</label>
                            <select name="year" id="year" class="form-select me-3">
                                <option value="0">Toutes les années</option>
                                <?php foreach ($years as $year): ?>
                                    <option value="<?php echo $year; ?>" <?php echo $selectedYear == $year ? 'selected' : ''; ?>>
                                        <?php echo $year; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <button type="submit" class="btn btn-primary px-4">
                                <i class="bi bi-search me-2"></i>Filtrer
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <!-- Titre de section avec séparateur -->
        <div class="row mb-4">
            <div class="col-12 text-center">
                <?php if ($selectedYear > 0): ?>
                    <h2 class="h3 mb-0">Numéros publiés en <?php echo $selectedYear; ?></h2>
                <?php else: ?>
                    <h2 class="h3 mb-0">Tous les numéros de la revue</h2>
                <?php endif; ?>
                <div class="d-flex justify-content-center mt-3">
                    <div style="height: 4px; width: 50px; background-color: #009d3d;" class="rounded-pill"></div>
                </div>
            </div>
        </div>

        <!-- Liste des numéros améliorée -->
        <div class="row g-4">
            <?php if (empty($issues)): ?>
                <div class="col-12 text-center">
                    <div class="alert alert-info">
                        <i class="bi bi-info-circle me-2"></i>
                        Aucun numéro trouvé pour cette période.
                    </div>
                </div>
            <?php else: ?>
                <?php foreach ($issues as $issue): 
                    if (empty($issue['publication_date']) || $issue['publication_date'] === '0000-00-00' || $issue['publication_date'] === '0000-00-00 00:00:00') {
                        continue;
                    }
                    $date = new DateTime($issue['publication_date']);
                    $month = strftime('%B', $date->getTimestamp());
                    $year = $date->format('Y');
                    $monthYear = ucfirst($month) . ' ' . $year;
                    
                    // Construire le titre complet avec volume et numéro
                    $volume = !empty($issue['volume']) ? $issue['volume'] : '';
                    $issueNumber = !empty($issue['issue_number']) ? $issue['issue_number'] : '';
                    
                    $fullTitle = $monthYear;
                    if (!empty($volume) && !empty($issueNumber)) {
                        $fullTitle .= ', Vol. [' . $volume . '] No [' . $issueNumber . ']';
                    } elseif (!empty($volume)) {
                        $fullTitle .= ', Vol. [' . $volume . ']';
                    } elseif (!empty($issueNumber)) {
                        $fullTitle .= ', No [' . $issueNumber . ']';
                    }
                    
                    // Récupérer un aperçu des articles de ce numéro
                    $articleIds = explode(',', $issue['article_ids']);
                    $previewIds = array_slice($articleIds, 0, 4); // Prendre max 4 articles pour l'aperçu
                    
                    $previewSql = "
                        SELECT id, title, author_name, abstract 
                        FROM article_submissions 
                        WHERE id IN (" . implode(',', $previewIds) . ")
                        LIMIT 4
                    ";
                    $previewStmt = $pdo->query($previewSql);
                    $previewArticles = $previewStmt->fetchAll(PDO::FETCH_ASSOC);
                ?>
                    <div class="col-md-6 col-lg-6 mb-4" data-aos="fade-up">
                        <div class="card h-100 shadow-sm hover-card border-0 rounded-4 overflow-hidden">
                            <!-- Bandeau supérieur avec date -->
                            <div class="card-header border-0 py-3 bg-light">
                                <div class="d-flex justify-content-between align-items-center">
                                    <h3 class="h4 card-title mb-0">
                                        <i class="bi bi-journal-bookmark me-2 text-primary"></i>
                                        <?php echo $fullTitle; ?>
                                    </h3>
                                    <div class="badge bg-primary rounded-pill px-3 py-2">
                                        <?php echo $issue['article_count']; ?> articles
                                    </div>
                                </div>
                            </div>
                            
                            <div class="card-body p-4">
                                <ul class="list-group list-group-flush">
                                    <?php foreach ($previewArticles as $index => $article): ?>
                                        <li class="list-group-item px-0 <?php echo $index == 0 ? 'pb-3 pt-0 border-top-0' : 'py-3'; ?> <?php echo $index == count($previewArticles) - 1 ? 'border-bottom-0' : ''; ?>">
                                            <a href="/article/<?php echo $article['id']; ?>" class="text-decoration-none d-block">
                                                <h5 class="mb-2 text-primary"><?php echo htmlspecialchars($article['title']); ?></h5>
                                                <div class="d-flex align-items-center mb-2">
                                                    <i class="bi bi-person-circle text-muted me-2"></i>
                                                    <span class="text-muted"><?php echo htmlspecialchars($article['author_name']); ?></span>
                                                </div>
                                                <?php if (!empty($article['abstract'])): ?>
                                                    <p class="text-muted small mb-0"><?php echo htmlspecialchars(substr($article['abstract'], 0, 120)) . '...'; ?></p>
                                                <?php endif; ?>
                                            </a>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                                
                                <?php if ($issue['article_count'] > count($previewArticles)): ?>
                                    <div class="alert alert-light border mt-3 mb-0 d-flex align-items-center">
                                        <i class="bi bi-plus-circle-fill text-primary me-2 fs-5"></i>
                                        <span><?php echo $issue['article_count'] - count($previewArticles); ?> autres articles dans ce numéro</span>
                                    </div>
                                <?php endif; ?>
                            </div>
                            
                            <div class="card-footer bg-white p-3 border-top-0">
                                <a href="/archives?date=<?php echo $issue['issue_date']; ?>" class="btn btn-outline-primary w-100">
                                    <i class="bi bi-journal-text me-2"></i>Consulter ce numéro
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
                    <nav aria-label="Pagination des numéros">
                        <ul class="pagination pagination-lg justify-content-center">
                            <?php if ($page > 1): ?>
                                <li class="page-item">
                                    <a class="page-link" href="?page=<?php echo $page - 1; ?><?php echo $selectedYear ? '&year=' . $selectedYear : ''; ?>">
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
                                echo '<li class="page-item"><a class="page-link" href="?page=1' . ($selectedYear ? '&year=' . $selectedYear : '') . '">1</a></li>';
                                if ($startPage > 2) {
                                    echo '<li class="page-item disabled"><span class="page-link">...</span></li>';
                                }
                            }
                            
                            for ($i = $startPage; $i <= $endPage; $i++) {
                                if ($i == $page) {
                                    echo '<li class="page-item active"><span class="page-link">' . $i . '</span></li>';
                                } else {
                                    echo '<li class="page-item"><a class="page-link" href="?page=' . $i . ($selectedYear ? '&year=' . $selectedYear : '') . '">' . $i . '</a></li>';
                                }
                            }
                            
                            if ($endPage < $totalPages) {
                                if ($endPage < $totalPages - 1) {
                                    echo '<li class="page-item disabled"><span class="page-link">...</span></li>';
                                }
                                echo '<li class="page-item"><a class="page-link" href="?page=' . $totalPages . ($selectedYear ? '&year=' . $selectedYear : '') . '">' . $totalPages . '</a></li>';
                            }
                            ?>
                            
                            <?php if ($page < $totalPages): ?>
                                <li class="page-item">
                                    <a class="page-link" href="?page=<?php echo $page + 1; ?><?php echo $selectedYear ? '&year=' . $selectedYear : ''; ?>">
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

<!-- Lien vers les archives -->
<div class="row mb-5">
    <div class="col-md-8 mx-auto">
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

<!-- Lien vers les catégories -->
<div class="row mb-5">
    <div class="col-md-8 mx-auto">
        <div class="card shadow-sm border-0 rounded-4 overflow-hidden">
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
    </div>
</div>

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
    
    /* Style pour le champ select */
    .form-select {
        border-radius: 8px;
        border: 1px solid #e9ecef;
        padding: 10px 15px;
        font-size: 1rem;
    }
    
    .form-select:focus {
        box-shadow: none;
        border-color: #009d3d;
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
    
    /* Style pour les statistiques */
    .border-opacity-25 {
        border-color: rgba(255,255,255,0.25) !important;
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