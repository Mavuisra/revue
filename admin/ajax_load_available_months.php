<?php
/**
 * Endpoint AJAX pour charger les mois disponibles pour une année donnée
 */

session_start();
require_once '../config/database.php';
require_once '../includes/auth.php';

// Vérifier l'authentification admin
if (!isAdmin()) {
    http_response_code(403);
    echo json_encode(['success' => false, 'error' => 'Accès non autorisé']);
    exit();
}

// Récupérer l'année
$year = isset($_GET['year']) ? intval($_GET['year']) : null;

if (!$year) {
    echo json_encode(['success' => false, 'error' => 'Année non spécifiée']);
    exit();
}

try {
    // Récupérer les mois disponibles pour cette année
    $stmt = $pdo->prepare("
        SELECT DISTINCT MONTH(citation_publication_date) as month
        FROM article_submissions 
        WHERE status = 'published' 
        AND YEAR(citation_publication_date) = ?
        AND citation_publication_date IS NOT NULL
        ORDER BY month ASC
    ");
    $stmt->execute([$year]);
    $months = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    // Préparer la réponse
    $response = [
        'success' => true,
        'year' => $year,
        'months' => $months,
        'count' => count($months)
    ];
    
    header('Content-Type: application/json');
    echo json_encode($response);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'Erreur lors du chargement des mois: ' . $e->getMessage()
    ]);
}
?>
