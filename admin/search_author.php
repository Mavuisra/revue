<?php
session_start();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/admin_auth.php';

// Vérifier si l'administrateur est connecté
if (!isAdminLoggedIn()) {
    http_response_code(403);
    exit('Accès non autorisé');
}

// Vérifier si une requête de recherche est fournie
if (!isset($_GET['q'])) {
    http_response_code(400);
    exit('Requête de recherche manquante');
}

$search = trim($_GET['q']);

// Accepter les recherches avec au moins 1 caractère
if (strlen($search) < 1) {
    header('Content-Type: application/json');
    echo json_encode([]);
    exit();
}

try {
    // Rechercher les auteurs dans la table article_submissions
    $stmt = $pdo->prepare("
        SELECT DISTINCT 
            author_name,
            author_email,
            author_institution,
            author_department,
            author_title,
            author_photo
        FROM article_submissions
        WHERE 
            author_name LIKE ? 
            OR author_email LIKE ?
            OR author_institution LIKE ?
            OR author_department LIKE ?
        ORDER BY 
            CASE 
                WHEN author_name LIKE ? THEN 1
                WHEN author_name LIKE ? THEN 2
                ELSE 3
            END,
            author_name ASC
        LIMIT 10
    ");

    $startPattern = $search . '%';
    $containsPattern = '%' . $search . '%';
    
    $stmt->execute([
        $containsPattern, // Pour la clause WHERE
        $containsPattern,
        $containsPattern,
        $containsPattern,
        $startPattern,    // Pour le ORDER BY (priorité aux correspondances exactes)
        $containsPattern  // Pour le ORDER BY (puis aux correspondances partielles)
    ]);
    
    $authors = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Retourner les résultats en JSON
    header('Content-Type: application/json');
    echo json_encode($authors);
} catch (PDOException $e) {
    error_log("Erreur lors de la recherche des auteurs : " . $e->getMessage());
    http_response_code(500);
    exit('Erreur lors de la recherche des auteurs');
} 