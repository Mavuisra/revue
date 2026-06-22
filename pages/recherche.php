<?php 
$pageTitle = "Recherche";
require_once '../config/database.php';
require_once '../includes/ai_search.php';
include '../includes/header.php';

// Fonction pour calculer le score de pertinence (comme Google)
function calculateRelevanceScore($article, $searchTerms) {
    $score = 0;
    $searchLower = mb_strtolower($searchTerms);
    $titleLower = mb_strtolower($article['title'] ?? '');
    $abstractLower = mb_strtolower($article['abstract'] ?? '');
    $authorLower = mb_strtolower($article['author_name'] ?? '');
    
    // Score pour correspondance exacte dans le titre (poids élevé)
    if (stripos($titleLower, $searchLower) !== false) {
        $score += 100;
        // Bonus si le terme commence le titre
        if (stripos($titleLower, $searchLower) === 0) {
            $score += 50;
        }
    }
    
    // Score pour correspondance dans citation_title
    if (!empty($article['citation_title'])) {
        $citationTitleLower = mb_strtolower($article['citation_title']);
        if (stripos($citationTitleLower, $searchLower) !== false) {
            $score += 80;
        }
    }
    
    // Score pour correspondance dans l'auteur
    if (stripos($authorLower, $searchLower) !== false) {
        $score += 30;
    }
    
    // Score pour correspondance dans le résumé (poids moyen)
    if (stripos($abstractLower, $searchLower) !== false) {
        $score += 20;
        // Compter le nombre d'occurrences
        $occurrences = substr_count($abstractLower, $searchLower);
        $score += min($occurrences * 5, 30); // Maximum 30 points supplémentaires
    }
    
    // Score pour correspondance dans les mots-clés
    if (!empty($article['citation_keywords'])) {
        $keywordsLower = mb_strtolower($article['citation_keywords']);
        if (stripos($keywordsLower, $searchLower) !== false) {
            $score += 40;
        }
    }
    
    // Bonus pour les articles récents (moins de 2 ans)
    if (!empty($article['citation_publication_date'])) {
        $pubDate = strtotime($article['citation_publication_date']);
        $twoYearsAgo = strtotime('-2 years');
        if ($pubDate > $twoYearsAgo) {
            $score += 10;
        }
    }
    
    // Bonus pour les articles avec beaucoup de vues (si disponible)
    if (isset($article['views']) && $article['views'] > 100) {
        $score += min(($article['views'] / 100), 20); // Maximum 20 points
    }

    // Score intelligent par mots-cles (requete multi-termes)
    $terms = extractSearchTerms($searchTerms);
    if (!empty($terms)) {
        foreach ($terms as $term) {
            if (stripos($titleLower, $term) !== false) {
                $score += 25;
            }
            if (stripos($authorLower, $term) !== false) {
                $score += 20;
            }
            if (stripos($abstractLower, $term) !== false) {
                $score += 8;
            }
            if (!empty($article['citation_keywords']) && stripos(mb_strtolower($article['citation_keywords']), $term) !== false) {
                $score += 12;
            }
        }
    }
    
    return $score;
}

// Fonction pour mettre en évidence les termes recherchés
function highlightSearchTerms($text, $searchTerms) {
    if (empty($searchTerms) || empty($text)) {
        return htmlspecialchars($text);
    }
    
    $words = preg_split('/\s+/', trim($searchTerms));
    $highlighted = htmlspecialchars($text);
    
    foreach ($words as $word) {
        if (strlen($word) >= 2) {
            $pattern = '/\b(' . preg_quote($word, '/') . ')\b/iu';
            $highlighted = preg_replace($pattern, '<mark class="search-highlight">$1</mark>', $highlighted);
        }
    }
    
    return $highlighted;
}

// Normalisation pour recherche accent-insensible (ex: "Alain" == "Aläin")
function normalizeSearchText($text) {
    $text = mb_strtolower((string)$text, 'UTF-8');
    if (class_exists('Normalizer')) {
        $text = Normalizer::normalize($text, Normalizer::FORM_D);
    }
    $text = preg_replace('/\p{Mn}+/u', '', $text);
    return $text;
}

// Extrait les mots utiles de la requete (approche "intelligente")
function extractSearchTerms($searchText) {
    $normalized = normalizeSearchText($searchText);
    $parts = preg_split("/[\\s,;:.!?()\\[\\]{}\"'\\/\\\\-]+/u", $normalized);
    $parts = array_filter($parts, function ($term) {
        return mb_strlen($term, 'UTF-8') >= 2;
    });

    // Mots vides frequents FR (peu utiles pour la pertinence)
    $stopWords = [
        'de', 'du', 'des', 'la', 'le', 'les', 'un', 'une', 'et', 'ou', 'en', 'au', 'aux',
        'dans', 'par', 'pour', 'sur', 'avec', 'sans', 'que', 'qui', 'est', 'sont', 'd'
    ];
    $parts = array_values(array_filter($parts, function ($term) use ($stopWords) {
        return !in_array($term, $stopWords, true);
    }));

    return array_values(array_unique($parts));
}

function buildSearchSqlCondition(array $terms, array &$params, array $fields, string $prefix = 's'): string
{
    if (empty($terms)) {
        return '';
    }

    $termConditions = [];
    foreach ($terms as $index => $term) {
        $fieldConds = [];
        foreach ($fields as $field) {
            $paramKey = ':' . $prefix . '_' . $index . '_' . str_replace('.', '_', $field);
            $fieldConds[] = "$field LIKE $paramKey";
            $params[$paramKey] = '%' . $term . '%';
        }
        $termConditions[] = '(' . implode(' OR ', $fieldConds) . ')';
    }

    // OR entre les mots pour tolérer les requêtes naturelles
    return '(' . implode(' OR ', $termConditions) . ')';
}

// Récupérer les paramètres de recherche
$search = isset($_GET['q']) ? trim($_GET['q']) : '';
$category = isset($_GET['category']) ? trim($_GET['category']) : '';
$year = isset($_GET['year']) ? trim($_GET['year']) : '';
$author = isset($_GET['author']) ? trim($_GET['author']) : '';
$sort = isset($_GET['sort']) ? $_GET['sort'] : 'relevance'; // relevance ou date
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$perPage = 12;
$offset = ($page - 1) * $perPage;

// Construire la requête SQL avec scoring de pertinence
$sql = "SELECT *, 
        (SELECT views FROM article_submissions WHERE id = a.id) as views
        FROM article_submissions a 
        WHERE status = 'published'";
$params = [];
$searchTerms = !empty($search) ? extractSearchTerms($search) : [];
if (!empty($search)) {
    // IA optionnelle: enrichit la requete si la clé API existe
    $aiTerms = getAiExpandedTerms($search);
    if (!empty($aiTerms)) {
        $searchTerms = array_values(array_unique(array_merge($searchTerms, array_map('normalizeSearchText', $aiTerms))));
    }
}

if (!empty($search)) {
    $fields = ['title', 'citation_title', 'abstract', 'author_name', 'citation_keywords'];
    $searchCondition = buildSearchSqlCondition($searchTerms, $params, $fields, 'main');
    if ($searchCondition === '') {
        $searchCondition = "(title LIKE :main_phrase OR citation_title LIKE :main_phrase OR abstract LIKE :main_phrase OR author_name LIKE :main_phrase OR citation_keywords LIKE :main_phrase)";
        $params[':main_phrase'] = "%$search%";
    }
    $sql .= " AND " . $searchCondition;
}

if (!empty($category)) {
    $sql .= " AND category = ?";
    $params[] = $category;
}

if (!empty($author)) {
    $sql .= " AND author_name LIKE ?";
    $params[] = "%$author%";
}

if (!empty($year)) {
    $sql .= " AND YEAR(citation_publication_date) = ?";
    $params[] = $year;
}

// Compter le total de résultats
$countSql = "SELECT COUNT(*) FROM article_submissions a WHERE status = 'published'";
$countParams = [];
if (!empty($search)) {
    $fields = ['title', 'citation_title', 'abstract', 'author_name', 'citation_keywords'];
    $countCondition = buildSearchSqlCondition($searchTerms, $countParams, $fields, 'count');
    if ($countCondition === '') {
        $countCondition = "(title LIKE :count_phrase OR citation_title LIKE :count_phrase OR abstract LIKE :count_phrase OR author_name LIKE :count_phrase OR citation_keywords LIKE :count_phrase)";
        $countParams[':count_phrase'] = "%$search%";
    }
    $countSql .= " AND " . $countCondition;
}
if (!empty($category)) {
    $countSql .= " AND category = ?";
    $countParams[] = $category;
}
if (!empty($author)) {
    $countSql .= " AND author_name LIKE ?";
    $countParams[] = "%$author%";
}
if (!empty($year)) {
    $countSql .= " AND YEAR(citation_publication_date) = ?";
    $countParams[] = $year;
}

try {
    $countStmt = $pdo->prepare($countSql);
    $countStmt->execute($countParams);
    $totalResults = $countStmt->fetchColumn();
    $totalPages = ceil($totalResults / $perPage);
    
    // Exécuter la requête principale
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $allResults = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Fallback: si aucun resultat avec SQL LIKE, refaire un filtrage accent-insensible en PHP
    // pour mieux couvrir les recherches d'auteurs (ex: "alain").
    if (!empty($search) && empty($allResults)) {
        $fallbackSql = "SELECT *, (SELECT views FROM article_submissions WHERE id = a.id) as views
                        FROM article_submissions a
                        WHERE status = 'published'";
        $fallbackParams = [];

        if (!empty($category)) {
            $fallbackSql .= " AND category = ?";
            $fallbackParams[] = $category;
        }
        if (!empty($author)) {
            $fallbackSql .= " AND author_name LIKE ?";
            $fallbackParams[] = "%$author%";
        }
        if (!empty($year)) {
            $fallbackSql .= " AND YEAR(citation_publication_date) = ?";
            $fallbackParams[] = $year;
        }

        $fallbackStmt = $pdo->prepare($fallbackSql);
        $fallbackStmt->execute($fallbackParams);
        $fallbackRows = $fallbackStmt->fetchAll(PDO::FETCH_ASSOC);

        $searchNormalized = normalizeSearchText($search);
        $minimumMatches = max(1, (int)ceil(count($searchTerms) / 2));
        $allResults = array_values(array_filter($fallbackRows, function ($row) use ($searchNormalized) {
            $haystack = implode(' ', [
                $row['title'] ?? '',
                $row['citation_title'] ?? '',
                $row['abstract'] ?? '',
                $row['author_name'] ?? '',
                $row['citation_keywords'] ?? '',
            ]);
            return str_contains(normalizeSearchText($haystack), $searchNormalized);
        }));

        // Si toujours vide, tentative intelligente par recouvrement partiel des mots-cles
        if (empty($allResults) && !empty($searchTerms)) {
            $allResults = array_values(array_filter($fallbackRows, function ($row) use ($searchTerms, $minimumMatches) {
                $haystack = normalizeSearchText(implode(' ', [
                    $row['title'] ?? '',
                    $row['citation_title'] ?? '',
                    $row['abstract'] ?? '',
                    $row['author_name'] ?? '',
                    $row['citation_keywords'] ?? '',
                ]));

                $matches = 0;
                foreach ($searchTerms as $term) {
                    if (str_contains($haystack, $term)) {
                        $matches++;
                    }
                }
                return $matches >= $minimumMatches;
            }));
        }

        $totalResults = count($allResults);
        $totalPages = (int) ceil($totalResults / $perPage);
    }
    
    // Calculer les scores de pertinence et trier
    if (!empty($search)) {
        foreach ($allResults as &$result) {
            $result['relevance_score'] = calculateRelevanceScore($result, $search);
        }
        unset($result);
        
        if ($sort === 'relevance') {
            usort($allResults, function($a, $b) {
                return $b['relevance_score'] - $a['relevance_score'];
            });
        }
    }
    
    // Pagination
    $results = array_slice($allResults, $offset, $perPage);
    
} catch (PDOException $e) {
    error_log("Erreur de recherche : " . $e->getMessage());
    $results = [];
    $totalResults = 0;
    $totalPages = 0;
}

// Récupérer les catégories uniques pour le filtre
try {
    $stmt = $pdo->query("SELECT DISTINCT category FROM article_submissions WHERE status = 'published' ORDER BY category");
    $categories = $stmt->fetchAll(PDO::FETCH_COLUMN);
} catch (PDOException $e) {
    error_log("Erreur de récupération des catégories : " . $e->getMessage());
    $categories = [];
}

// Récupérer les années uniques pour le filtre
try {
    $stmt = $pdo->query("SELECT DISTINCT YEAR(citation_publication_date) as year FROM article_submissions WHERE status = 'published' ORDER BY year DESC");
    $years = $stmt->fetchAll(PDO::FETCH_COLUMN);
} catch (PDOException $e) {
    error_log("Erreur de récupération des années : " . $e->getMessage());
    $years = [];
}
?>

<main>
    <!-- Section Héro -->
    <section class="hero py-5 mt-5">
        <div class="container position-relative">
            <div class="row justify-content-center text-center">
                <div class="col-md-8">
                    <div class="hero-content">
                        <h1 class="display-4 fw-bold">Recherche d'articles</h1>
                        <p class="lead">Explorez notre collection d'articles scientifiques et trouvez les publications qui vous intéressent</p>
                        <div class="mt-4">
                            <form action="" method="GET" class="search-form" id="searchForm">
                                <div class="input-group input-group-lg shadow-sm position-relative" id="search-container">
                                    <input 
                                        type="search" 
                                        name="q" 
                                        id="search-input-main"
                                        class="form-control" 
                                        placeholder="Rechercher un article, un auteur, une catégorie..." 
                                        value="<?php echo htmlspecialchars($search); ?>"
                                        aria-label="Rechercher"
                                        autocomplete="off">
                                    <button class="btn btn-primary px-4" type="submit">
                                        <i class="bi bi-search me-2"></i>
                                        Rechercher
                                    </button>
                                    <!-- Dropdown d'autocomplétion -->
                                    <div id="autocomplete-dropdown" class="autocomplete-dropdown" style="display: none;"></div>
                                </div>
                                <?php if (!empty($category)): ?>
                                    <input type="hidden" name="category" value="<?php echo htmlspecialchars($category); ?>">
                                <?php endif; ?>
                                <?php if (!empty($author)): ?>
                                    <input type="hidden" name="author" value="<?php echo htmlspecialchars($author); ?>">
                                <?php endif; ?>
                                <?php if (!empty($year)): ?>
                                    <input type="hidden" name="year" value="<?php echo htmlspecialchars($year); ?>">
                                <?php endif; ?>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Section Filtres et Résultats -->
    <section class="py-5">
        <div class="container">
            <!-- Filtres avancés -->
            <div class="row justify-content-center mb-5">
                <div class="col-lg-8">
                    <form action="" method="GET" class="card shadow-sm">
                        <div class="card-body">
                            <div class="row g-3">
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label for="category" class="form-label">Catégorie</label>
                                        <select class="form-select" id="category" name="category">
                                            <option value="">Toutes les catégories</option>
                                            <?php foreach ($categories as $cat): ?>
                                                <option value="<?php echo htmlspecialchars($cat); ?>" <?php echo $category === $cat ? 'selected' : ''; ?>>
                                                    <?php echo htmlspecialchars($cat); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label for="author" class="form-label">Auteur</label>
                                        <input type="text" class="form-control" id="author" name="author" value="<?php echo htmlspecialchars($author); ?>" placeholder="Nom de l'auteur">
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label for="year" class="form-label">Année</label>
                                        <select class="form-select" id="year" name="year">
                                            <option value="">Toutes les années</option>
                                            <?php foreach ($years as $y): ?>
                                                <option value="<?php echo $y; ?>" <?php echo $year == $y ? 'selected' : ''; ?>>
                                                    <?php echo $y; ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Résultats de recherche -->
            <div class="row">
                <div class="col-12">
                    <?php if (!empty($search) || !empty($category) || !empty($author) || !empty($year)): ?>
                        <div class="d-flex justify-content-between align-items-center mb-4">
                            <h2 class="mb-0">
                                <?php if (!empty($results)): ?>
                                    Environ <?php echo number_format($totalResults, 0, ',', ' '); ?> résultat<?php echo $totalResults > 1 ? 's' : ''; ?> 
                                    (<?php echo count($results); ?> affiché<?php echo count($results) > 1 ? 's' : ''; ?>)
                                <?php else: ?>
                                    Aucun article ne correspond à votre recherche
                                <?php endif; ?>
                            </h2>
                            
                            <?php if (!empty($results)): ?>
                                <div class="d-flex align-items-center gap-3">
                                    <label for="sort-select" class="mb-0 small text-muted">Trier par:</label>
                                    <select id="sort-select" class="form-select form-select-sm" style="width: auto;" onchange="updateSort(this.value)">
                                        <option value="relevance" <?php echo $sort === 'relevance' ? 'selected' : ''; ?>>Pertinence</option>
                                        <option value="date" <?php echo $sort === 'date' ? 'selected' : ''; ?>>Date (plus récent)</option>
                                    </select>
                                </div>
                            <?php endif; ?>
                        </div>

                        <?php if (!empty($results)): ?>
                            <div class="search-results">
                                <?php foreach ($results as $article): ?>
                                    <div class="search-result-item mb-4 p-3 border rounded shadow-sm"
                                         data-article-url="/article/<?php echo $article['id']; ?>"
                                         role="button"
                                         tabindex="0"
                                         aria-label="Voir l'article <?php echo htmlspecialchars($article['title'] ?? $article['citation_title']); ?>">
                                        <div class="d-flex justify-content-between align-items-start mb-2">
                                            <h3 class="h5 mb-1">
                                                <a href="/article/<?php echo $article['id']; ?>" class="text-decoration-none">
                                                    <?php echo highlightSearchTerms($article['title'] ?? $article['citation_title'], $search); ?>
                                                </a>
                                            </h3>
                                            <?php if (isset($article['relevance_score']) && $sort === 'relevance'): ?>
                                                <small class="text-muted" title="Score de pertinence">
                                                    <i class="bi bi-star-fill text-warning"></i> <?php echo $article['relevance_score']; ?>
                                                </small>
                                            <?php endif; ?>
                                        </div>
                                        <p class="text-success mb-2 small">
                                            <i class="bi bi-link-45deg"></i> 
                                            https://congoafrique.cd/article/<?php echo $article['id']; ?>
                                        </p>
                                        <p class="text-muted mb-2">
                                            Par <strong><?php echo highlightSearchTerms($article['author_name'], $search); ?></strong>
                                            <?php if (!empty($article['category'])): ?>
                                                • <span class="badge bg-secondary"><?php echo htmlspecialchars($article['category']); ?></span>
                                            <?php endif; ?>
                                            <?php if (!empty($article['citation_publication_date'])): ?>
                                                • <small><?php echo formatDate($article['citation_publication_date']); ?></small>
                                            <?php endif; ?>
                                        </p>
                                        <p class="mb-2">
                                            <?php 
                                            $abstract = displayAbstract($article['abstract'], 300, false);
                                            echo highlightSearchTerms($abstract, $search);
                                            ?>
                                        </p>
                                        <?php if (!empty($article['views'])): ?>
                                            <small class="text-muted">
                                                <i class="bi bi-eye"></i> <?php echo number_format($article['views'], 0, ',', ' '); ?> vue<?php echo $article['views'] > 1 ? 's' : ''; ?>
                                            </small>
                                        <?php endif; ?>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                            
                            <!-- Pagination -->
                            <?php if ($totalPages > 1): ?>
                                <nav aria-label="Pagination des résultats">
                                    <ul class="pagination justify-content-center">
                                        <?php if ($page > 1): ?>
                                            <li class="page-item">
                                                <a class="page-link" href="?q=<?php echo urlencode($search); ?>&category=<?php echo urlencode($category); ?>&author=<?php echo urlencode($author); ?>&year=<?php echo urlencode($year); ?>&sort=<?php echo $sort; ?>&page=<?php echo $page - 1; ?>">
                                                    <i class="bi bi-chevron-left"></i> Précédent
                                                </a>
                                            </li>
                                        <?php endif; ?>
                                        
                                        <?php
                                        $startPage = max(1, $page - 2);
                                        $endPage = min($totalPages, $page + 2);
                                        
                                        for ($i = $startPage; $i <= $endPage; $i++):
                                        ?>
                                            <li class="page-item <?php echo $i === $page ? 'active' : ''; ?>">
                                                <a class="page-link" href="?q=<?php echo urlencode($search); ?>&category=<?php echo urlencode($category); ?>&author=<?php echo urlencode($author); ?>&year=<?php echo urlencode($year); ?>&sort=<?php echo $sort; ?>&page=<?php echo $i; ?>">
                                                    <?php echo $i; ?>
                                                </a>
                                            </li>
                                        <?php endfor; ?>
                                        
                                        <?php if ($page < $totalPages): ?>
                                            <li class="page-item">
                                                <a class="page-link" href="?q=<?php echo urlencode($search); ?>&category=<?php echo urlencode($category); ?>&author=<?php echo urlencode($author); ?>&year=<?php echo urlencode($year); ?>&sort=<?php echo $sort; ?>&page=<?php echo $page + 1; ?>">
                                                    Suivant <i class="bi bi-chevron-right"></i>
                                                </a>
                                            </li>
                                        <?php endif; ?>
                                    </ul>
                                </nav>
                            <?php endif; ?>
                        <?php else: ?>
                            <div class="alert alert-info">
                                <i class="bi bi-info-circle me-2"></i>
                                Essayez de modifier vos critères de recherche ou d'utiliser des termes différents.
                            </div>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </section>
</main>

<style>
.hover-shadow {
    transition: all 0.3s ease;
}

.hover-shadow:hover {
    transform: translateY(-5px);
    box-shadow: 0 .5rem 1rem rgba(0,0,0,.15)!important;
}

.search-form .form-control {
    border-right: none;
}

.search-form .form-control:focus {
    box-shadow: none;
    border-color: #dee2e6;
}

.search-form .btn {
    border-left: none;
}

.search-form .btn:hover {
    background-color: #f8f9fa;
}

/* Styles pour l'autocomplétion */
#search-container {
    position: relative;
}

.autocomplete-dropdown {
    position: absolute;
    top: 100%;
    left: 0;
    right: 0;
    background: white;
    border: 1px solid #dee2e6;
    border-top: none;
    border-radius: 0 0 0.375rem 0.375rem;
    box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
    z-index: 1000;
    max-height: 400px;
    overflow-y: auto;
}

.autocomplete-item {
    padding: 12px 16px;
    cursor: pointer;
    border-bottom: 1px solid #f0f0f0;
    display: flex;
    align-items: center;
    gap: 12px;
    transition: background-color 0.2s;
}

.autocomplete-item:hover,
.autocomplete-item.active {
    background-color: #f8f9fa;
}

.autocomplete-item i {
    font-size: 1.2rem;
    color: #6c757d;
    width: 24px;
    text-align: center;
}

.autocomplete-item-text {
    flex: 1;
}

.autocomplete-item-text strong {
    color: #212529;
}

.autocomplete-item-type {
    font-size: 0.85rem;
    color: #6c757d;
}

.autocomplete-item-count {
    font-size: 0.85rem;
    color: #009d3d;
    font-weight: 600;
}

/* Styles pour les résultats de recherche */
.search-result-item {
    transition: all 0.3s ease;
    cursor: pointer;
}

.search-result-item:hover {
    box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.15) !important;
    transform: translateY(-2px);
}

.search-highlight {
    background-color: #fff3cd;
    padding: 2px 4px;
    border-radius: 3px;
    font-weight: 600;
}

.search-results a {
    color: #1a0dab;
}

.search-results a:hover {
    text-decoration: underline;
}
</style>

<script>
// Fonction pour mettre à jour le tri
function updateSort(sortValue) {
    const url = new URL(window.location);
    url.searchParams.set('sort', sortValue);
    url.searchParams.set('page', '1'); // Réinitialiser à la page 1
    window.location.href = url.toString();
}

// Autocomplétion Google-like
document.addEventListener('DOMContentLoaded', function() {
    const searchInput = document.getElementById('search-input-main');
    const autocompleteDropdown = document.getElementById('autocomplete-dropdown');
    let autocompleteTimeout;
    let selectedIndex = -1;
    
    if (!searchInput || !autocompleteDropdown) return;
    
    // Fonction pour charger les suggestions
    function loadSuggestions(query) {
        if (query.length < 2) {
            autocompleteDropdown.style.display = 'none';
            return;
        }
        
        fetch(`/api/search_autocomplete.php?q=${encodeURIComponent(query)}&limit=8`)
            .then(response => response.json())
            .then(data => {
                if (data.suggestions && data.suggestions.length > 0) {
                    displaySuggestions(data.suggestions);
                } else {
                    autocompleteDropdown.style.display = 'none';
                }
            })
            .catch(error => {
                console.error('Erreur autocomplétion:', error);
                autocompleteDropdown.style.display = 'none';
            });
    }
    
    // Fonction pour afficher les suggestions
    function displaySuggestions(suggestions) {
        autocompleteDropdown.innerHTML = '';
        selectedIndex = -1;
        
        suggestions.forEach((suggestion, index) => {
            const item = document.createElement('div');
            item.className = 'autocomplete-item';
            item.dataset.index = index;
            
            let html = `<i class="bi ${suggestion.icon}"></i>`;
            html += '<div class="autocomplete-item-text">';
            html += `<strong>${escapeHtml(suggestion.text)}</strong>`;
            html += `<div class="autocomplete-item-type">${getTypeLabel(suggestion.type)}</div>`;
            html += '</div>';
            
            if (suggestion.count) {
                html += `<span class="autocomplete-item-count">${suggestion.count} article${suggestion.count > 1 ? 's' : ''}</span>`;
            }
            
            item.innerHTML = html;
            
            item.addEventListener('click', function() {
                if (suggestion.url) {
                    window.location.href = suggestion.url;
                }
            });
            
            item.addEventListener('mouseenter', function() {
                document.querySelectorAll('.autocomplete-item').forEach(el => el.classList.remove('active'));
                this.classList.add('active');
                selectedIndex = index;
            });
            
            autocompleteDropdown.appendChild(item);
        });
        
        autocompleteDropdown.style.display = 'block';
    }
    
    // Fonction pour obtenir le label du type
    function getTypeLabel(type) {
        const labels = {
            'article': 'Article',
            'author': 'Auteur',
            'category': 'Catégorie',
            'keyword': 'Mot-clé'
        };
        return labels[type] || type;
    }
    
    // Fonction pour échapper le HTML
    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }
    
    // Écouter les changements dans le champ de recherche
    searchInput.addEventListener('input', function() {
        clearTimeout(autocompleteTimeout);
        const query = this.value.trim();
        
        autocompleteTimeout = setTimeout(() => {
            loadSuggestions(query);
        }, 300); // Délai de 300ms pour éviter trop de requêtes
    });
    
    // Gérer la navigation au clavier
    searchInput.addEventListener('keydown', function(e) {
        const items = autocompleteDropdown.querySelectorAll('.autocomplete-item');
        
        if (e.key === 'ArrowDown') {
            e.preventDefault();
            selectedIndex = Math.min(selectedIndex + 1, items.length - 1);
            items.forEach((item, index) => {
                item.classList.toggle('active', index === selectedIndex);
            });
        } else if (e.key === 'ArrowUp') {
            e.preventDefault();
            selectedIndex = Math.max(selectedIndex - 1, -1);
            items.forEach((item, index) => {
                item.classList.toggle('active', index === selectedIndex);
            });
        } else if (e.key === 'Enter' && selectedIndex >= 0 && items[selectedIndex]) {
            e.preventDefault();
            items[selectedIndex].click();
        } else if (e.key === 'Escape') {
            autocompleteDropdown.style.display = 'none';
            selectedIndex = -1;
        }
    });
    
    // Fermer l'autocomplétion quand on clique ailleurs
    document.addEventListener('click', function(e) {
        if (!searchInput.contains(e.target) && !autocompleteDropdown.contains(e.target)) {
            autocompleteDropdown.style.display = 'none';
        }
    });

    // Rendre toute la carte de resultat cliquable vers la page detail
    document.querySelectorAll('.search-result-item[data-article-url]').forEach(card => {
        card.addEventListener('click', function(e) {
            if (e.target.closest('a, button, input, select, textarea, label')) {
                return;
            }
            const url = this.getAttribute('data-article-url');
            if (url) {
                window.location.href = url;
            }
        });

        card.addEventListener('keydown', function(e) {
            if (e.key === 'Enter' || e.key === ' ') {
                e.preventDefault();
                const url = this.getAttribute('data-article-url');
                if (url) {
                    window.location.href = url;
                }
            }
        });
    });
});
</script>

<?php include '../includes/footer.php'; ?> 