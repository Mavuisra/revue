<?php
/**
 * API d'autocomplétion pour la recherche Google-like
 * Retourne des suggestions en temps réel basées sur les articles, auteurs et catégories
 */

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET');

require_once __DIR__ . '/../config/database.php';

// Récupérer le terme de recherche
$query = isset($_GET['q']) ? trim($_GET['q']) : '';
$limit = isset($_GET['limit']) ? min((int)$_GET['limit'], 10) : 8; // Maximum 10 suggestions

if (empty($query) || strlen($query) < 2) {
    echo json_encode(['suggestions' => []]);
    exit;
}

try {
    $suggestions = [];
    
    // 1. Rechercher dans les titres d'articles (priorité haute)
    $sql = "SELECT DISTINCT title, id, 'article' as type
            FROM article_submissions 
            WHERE status = 'published' 
            AND (title LIKE ? OR citation_title LIKE ?)
            ORDER BY citation_publication_date DESC
            LIMIT ?";
    $stmt = $pdo->prepare($sql);
    $searchTerm = "%$query%";
    $stmt->execute([$searchTerm, $searchTerm, $limit]);
    $articles = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($articles as $article) {
        $suggestions[] = [
            'text' => $article['title'],
            'type' => 'article',
            'id' => $article['id'],
            'url' => '/article/' . $article['id'],
            'icon' => 'bi-journal-text'
        ];
    }
    
    // 2. Rechercher dans les noms d'auteurs (priorité moyenne)
    $remainingLimit = $limit - count($suggestions);
    if ($remainingLimit > 0) {
        $sql = "SELECT DISTINCT author_name, COUNT(*) as article_count
                FROM article_submissions 
                WHERE status = 'published' 
                AND author_name LIKE ?
                GROUP BY author_name
                ORDER BY article_count DESC, author_name ASC
                LIMIT ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$searchTerm, $remainingLimit]);
        $authors = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        foreach ($authors as $author) {
            $suggestions[] = [
                'text' => $author['author_name'],
                'type' => 'author',
                'count' => $author['article_count'],
                'url' => '/recherche?q=' . urlencode($author['author_name']),
                'icon' => 'bi-person'
            ];
        }
    }
    
    // 3. Rechercher dans les catégories (priorité basse)
    $remainingLimit = $limit - count($suggestions);
    if ($remainingLimit > 0) {
        $sql = "SELECT DISTINCT category, COUNT(*) as article_count
                FROM article_submissions 
                WHERE status = 'published' 
                AND category IS NOT NULL 
                AND category != ''
                AND category LIKE ?
                GROUP BY category
                ORDER BY article_count DESC, category ASC
                LIMIT ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$searchTerm, $remainingLimit]);
        $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        foreach ($categories as $category) {
            $suggestions[] = [
                'text' => $category['category'],
                'type' => 'category',
                'count' => $category['article_count'],
                'url' => '/recherche?category=' . urlencode($category['category']),
                'icon' => 'bi-tag'
            ];
        }
    }
    
    // 4. Rechercher dans les mots-clés (si disponibles)
    $remainingLimit = $limit - count($suggestions);
    if ($remainingLimit > 0) {
        $sql = "SELECT DISTINCT citation_keywords
                FROM article_submissions 
                WHERE status = 'published' 
                AND citation_keywords IS NOT NULL 
                AND citation_keywords != ''
                AND citation_keywords LIKE ?
                LIMIT ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$searchTerm, $remainingLimit]);
        $keywords = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        foreach ($keywords as $keywordRow) {
            if (!empty($keywordRow['citation_keywords'])) {
                $keywordsArray = explode(',', $keywordRow['citation_keywords']);
                foreach ($keywordsArray as $keyword) {
                    $keyword = trim($keyword);
                    if (stripos($keyword, $query) !== false && strlen($keyword) >= strlen($query)) {
                        $suggestions[] = [
                            'text' => $keyword,
                            'type' => 'keyword',
                            'url' => '/recherche?q=' . urlencode($keyword),
                            'icon' => 'bi-hash'
                        ];
                        if (count($suggestions) >= $limit) break 2;
                    }
                }
            }
        }
    }
    
    // Limiter le nombre total de suggestions
    $suggestions = array_slice($suggestions, 0, $limit);
    
    echo json_encode([
        'suggestions' => $suggestions,
        'query' => $query,
        'count' => count($suggestions)
    ], JSON_UNESCAPED_UNICODE);
    
} catch (PDOException $e) {
    error_log("Erreur autocomplétion recherche : " . $e->getMessage());
    echo json_encode(['suggestions' => [], 'error' => 'Erreur lors de la recherche']);
}
