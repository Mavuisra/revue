<?php
/**
 * Endpoint AJAX pour charger les articles à resoumettre
 */

session_start();
require_once '../config/database.php';
require_once '../includes/auth.php';

// Vérifier l'authentification admin
if (!isAdmin()) {
    http_response_code(403);
    echo json_encode(['error' => 'Accès non autorisé']);
    exit();
}

// Récupérer les paramètres
$status = $_GET['status'] ?? 'all';
$dateFrom = $_GET['date_from'] ?? '';
$dateTo = $_GET['date_to'] ?? '';
$year = $_GET['year'] ?? '';
$month = $_GET['month'] ?? '';

try {
    // Construire les conditions de filtrage pour les articles publiés
    $conditions = ["a.status = 'published'"];
    
    // Filtres de date de publication
    if ($year) {
        $conditions[] = "YEAR(a.citation_publication_date) = " . intval($year);
    }
    
    if ($month) {
        $conditions[] = "MONTH(a.citation_publication_date) = " . intval($month);
    }
    
    $whereClause = implode(' AND ', $conditions);
    
    // Requête pour récupérer les articles publiés avec leurs soumissions Crossref
    $stmt = $pdo->prepare("
        SELECT 
            a.id,
            a.title,
            a.author_name,
            a.doi,
            a.citation_publication_date,
            c.status as crossref_status,
            c.created_at as last_submission,
            c.http_code,
            c.response
        FROM article_submissions a
        LEFT JOIN crossref_deposits c ON a.id = c.article_id
        WHERE $whereClause
        ORDER BY a.citation_publication_date DESC
        LIMIT 100
    ");
    $stmt->execute();
    $articles = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Compter le total d'articles publiés
    $countStmt = $pdo->prepare("
        SELECT COUNT(*) as total
        FROM article_submissions a
        WHERE $whereClause
    ");
    $countStmt->execute();
    $total = $countStmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    // Préparer la réponse
    $response = [
        'success' => true,
        'total' => $total,
        'articles' => $articles,
        'filters' => [
            'status' => $status,
            'date_from' => $dateFrom,
            'date_to' => $dateTo,
            'year' => $year,
            'month' => $month
        ]
    ];
    
    header('Content-Type: application/json');
    echo json_encode($response);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'Erreur lors du chargement des articles: ' . $e->getMessage()
    ]);
}
?>
